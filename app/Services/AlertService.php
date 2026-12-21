<?php

namespace App\Services;

use App\Models\AlertDispatch;
use App\Models\Installment;
use App\Models\RecurringRule;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\FeloosyAlert;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AlertService
{
    public function __construct(
        private readonly BudgetService $budgets,
        private readonly PushService $push,
    ) {}

    /**
     * Build and send every reminder that is due for this user. Each reminder
     * has a dedupe key, so running the scheduler every five minutes does not
     * send the same bill twice.
     *
     * @return array<int, array{key: string, title: string, body: string, kind: string}>
     */
    public function run(User $user, ?CarbonInterface $now = null): array
    {
        $now = $now ? CarbonImmutable::parse($now) : CarbonImmutable::now();
        $sent = [];

        foreach ($this->candidates($user, $now) as $alert) {
            if (! $this->firstTime($user, $alert['key'], $now)) {
                continue;
            }

            $user->notify(new FeloosyAlert($alert['title'], $alert['body'], $alert['kind'], $alert['data'] ?? []));
            $this->push->send($user, $alert['title'], $alert['body'], ['kind' => $alert['kind']] + ($alert['data'] ?? []));
            $sent[] = $alert;
        }

        return $sent;
    }

    /** @return array<int, array{key: string, title: string, body: string, kind: string, data?: array}> */
    public function candidates(User $user, CarbonInterface $now): array
    {
        $alerts = [];
        $today = CarbonImmutable::parse($now->toDateString());
        $remindDays = max(0, (int) $user->remind_before_days);
        $horizon = $today->addDays($remindDays);

        // Bills that are due, or about to be.
        $rules = RecurringRule::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->whereDate('next_run_on', '<=', $horizon->toDateString())
            ->whereDate('next_run_on', '>=', $today->subDays(30)->toDateString())
            ->orderBy('next_run_on')
            ->get();

        foreach ($rules as $rule) {
            $due = CarbonImmutable::parse($rule->next_run_on);
            $amount = money($rule->amount_minor, $rule->currency_code);
            $late = $due->lessThan($today);
            $when = $due->translatedFormat('j F');

            $alerts[] = [
                'key' => 'bill:'.$rule->id.':'.$due->toDateString(),
                'kind' => $late ? 'bill_late' : 'bill_due',
                'title' => $late ? __('alerts.bill_late_title') : __('alerts.bill_due_title'),
                'body' => __('alerts.bill_body', ['title' => $rule->title, 'amount' => $amount, 'date' => $when]),
                'data' => ['recurring_rule_id' => $rule->id, 'due_on' => $due->toDateString()],
            ];
        }

        // Installments due or already late.
        $installments = Installment::query()
            ->whereHas('debt', fn ($query) => $query->where('user_id', $user->id))
            ->whereNull('paid_at')
            ->whereDate('due_date', '<=', $horizon->toDateString())
            ->with('debt')
            ->orderBy('due_date')
            ->limit(30)
            ->get();

        foreach ($installments as $installment) {
            $due = CarbonImmutable::parse($installment->due_date);
            $late = $due->lessThan($today);
            $amount = money($installment->amount_minor, $installment->debt->currency_code);

            $alerts[] = [
                'key' => 'installment:'.$installment->id.':'.$due->toDateString().($late ? ':late:'.$today->toDateString() : ''),
                'kind' => $late ? 'installment_late' : 'installment_due',
                'title' => $late ? __('alerts.installment_late_title') : __('alerts.installment_due_title'),
                'body' => __('alerts.installment_body', [
                    'name' => $installment->debt->counterparty,
                    'n' => $installment->sequence,
                    'amount' => $amount,
                    'date' => $due->translatedFormat('j F'),
                ]),
                'data' => ['installment_id' => $installment->id, 'debt_id' => $installment->debt_id],
            ];
        }

        // Budgets that reached their alert threshold or blew past it.
        foreach ($this->budgets->rowsForMonth($user, $today) as $row) {
            if ($row['percent'] < $row['budget']->alert_threshold) {
                continue;
            }

            $alerts[] = [
                'key' => 'budget:'.$row['budget']->id.':'.$row['budget']->month->format('Y-m').':'.$row['state'],
                'kind' => 'budget_'.$row['state'],
                'title' => $row['state'] === 'over' ? __('alerts.budget_over_title') : __('alerts.budget_warn_title'),
                'body' => __('alerts.budget_body', [
                    'category' => $row['budget']->category?->label() ?? '',
                    'percent' => rtrim(rtrim(number_format($row['percent'], 1, '.', ''), '0'), '.'),
                    'spent' => money($row['spent_minor'], $user->base_currency),
                    'limit' => money($row['budget']->amount_minor, $user->base_currency),
                ]),
                'data' => ['budget_id' => $row['budget']->id],
            ];
        }

        // The evening nudge, only when nothing has been logged today.
        if ($user->daily_nudge_enabled) {
            $nudgeAt = CarbonImmutable::parse($today->toDateString().' '.$user->daily_nudge_time.':00');
            $loggedToday = Transaction::query()
                ->where('user_id', $user->id)
                ->whereDate('occurred_on', $today->toDateString())
                ->exists();

            if ($now->greaterThanOrEqualTo($nudgeAt) && ! $loggedToday) {
                $alerts[] = [
                    'key' => 'nudge:'.$today->toDateString(),
                    'kind' => 'daily_nudge',
                    'title' => __('alerts.nudge_title'),
                    'body' => __('alerts.nudge_body'),
                    'data' => [],
                ];
            }
        }

        return $alerts;
    }

    private function firstTime(User $user, string $key, CarbonInterface $now): bool
    {
        try {
            // The failed insert runs inside its own savepoint: on Postgres a
            // unique violation aborts the whole transaction, so catching it and
            // carrying on would break every later query in the same run.
            return DB::transaction(function () use ($user, $key, $now) {
                AlertDispatch::create([
                    'user_id' => $user->id,
                    'dedupe_key' => mb_substr($key, 0, 120),
                    'sent_at' => $now,
                ]);

                return true;
            });
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }
}
