<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AlertService;
use App\Services\RecurringService;
use Illuminate\Console\Command;

class FeloosyTick extends Command
{
    protected $signature = 'feloosy:tick {--user= : Only run for one user id}';

    protected $description = 'Generate due recurring bills and send the reminders that are due';

    public function handle(RecurringService $recurring, AlertService $alerts): int
    {
        $users = User::query()
            ->where('status', 'active')
            ->when($this->option('user'), fn ($query, $id) => $query->where('id', $id))
            ->get();

        $generated = 0;
        $notified = 0;

        foreach ($users as $user) {
            $result = $recurring->runDue($user);
            $generated += $result['generated'];

            foreach ($alerts->run($user) as $alert) {
                $notified++;
                $this->line("  [{$user->email}] {$alert['title']}: {$alert['body']}");
            }
        }

        $this->info("feloosy:tick done — {$users->count()} users, {$generated} recurring entries, {$notified} reminders.");

        return self::SUCCESS;
    }
}
