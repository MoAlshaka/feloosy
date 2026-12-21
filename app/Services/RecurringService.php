<?php

namespace App\Services;

use App\Models\Currency;
use App\Models\RecurringRule;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class RecurringService
{
    public function __construct(private readonly TransactionService $transactions) {}

    /** One period can only ever produce one entry; the key is what enforces it. */
    public function periodKey(RecurringRule $rule, CarbonInterface $date): string
    {
        return match ($rule->frequency) {
            'weekly' => $date->format('o-\WW'),
            'yearly' => $date->format('Y'),
            default => $date->format('Y-m'),
        };
    }

    /** The occurrence after the given date, keeping the rule's due day. */
    public function nextDate(RecurringRule $rule, CarbonInterface $from): CarbonImmutable
    {
        $current = CarbonImmutable::parse($from->toDateString())->startOfDay();

        $next = match ($rule->frequency) {
            'weekly' => $current->addWeek(),
            'yearly' => $current->addYearNoOverflow(),
            default => $current->addMonthNoOverflow(),
        };

        if ($rule->frequency === 'yearly' && $rule->due_month) {
            $next = $next->setMonth((int) $rule->due_month);
        }

        $day = min(max(1, (int) $rule->due_day), $next->daysInMonth);

        return $next->setDay($day)->startOfDay();
    }

    /**
     * Generate the entry for one occurrence. Safe to call twice: the unique
     * index on (recurring_rule_id, recurring_period) plus the duplicate check
     * in the transaction service mean the second call returns the first entry.
     */
    public function generate(RecurringRule $rule, ?CarbonInterface $dueDate = null): ?Transaction
    {
        $due = CarbonImmutable::parse(($dueDate ?? $rule->next_run_on)->toDateString());
        $period = $this->periodKey($rule, $due);

        $existing = Transaction::query()
            ->where('recurring_rule_id', $rule->id)
            ->where('recurring_period', $period)
            ->first();

        if ($existing) {
            return $existing;
        }

        $unit = Currency::unitOf($rule->currency_code);

        return $this->transactions->create($rule->user, [
            'type' => $rule->type,
            'account_id' => $rule->account_id,
            'category_id' => $rule->category_id,
            'amount' => Money::fromMinor($rule->amount_minor, $unit),
            'occurred_on' => $due->toDateString(),
            'note' => $rule->title,
            'recurring_rule_id' => $rule->id,
            'recurring_period' => $period,
        ]);
    }

    /**
     * Walk every active rule that is due and catch it up to today.
     *
     * @return array{rules: int, generated: int}
     */
    public function runDue(User $user, ?CarbonInterface $today = null): array
    {
        $today = CarbonImmutable::parse(($today ?? now())->toDateString())->startOfDay();

        $rules = RecurringRule::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->where('auto_generate', true)
            ->whereDate('next_run_on', '<=', $today->toDateString())
            ->orderBy('next_run_on')
            ->get();

        $generated = 0;

        foreach ($rules as $rule) {
            DB::transaction(function () use ($rule, $today, &$generated) {
                $guard = 0;

                while ($rule->next_run_on->lessThanOrEqualTo($today) && $guard < 36) {
                    $this->generate($rule, $rule->next_run_on);
                    $generated++;
                    $due = $rule->next_run_on;
                    $rule->last_generated_on = $due->toDateString();
                    $rule->next_run_on = $this->nextDate($rule, $due)->toDateString();
                    $rule->save();
                    $guard++;
                }
            });
        }

        return ['rules' => $rules->count(), 'generated' => $generated];
    }

    /** Bills due in the next N days, for the reminder list. */
    public function upcoming(User $user, int $days = 7)
    {
        $until = now()->addDays($days)->toDateString();

        return RecurringRule::query()
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->whereDate('next_run_on', '<=', $until)
            ->orderBy('next_run_on')
            ->with(['category', 'account'])
            ->get();
    }
}
