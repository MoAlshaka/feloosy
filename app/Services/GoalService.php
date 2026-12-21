<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\GoalContribution;
use App\Models\User;
use Carbon\CarbonImmutable;

class GoalService
{
    public function savedMinor(Goal $goal): int
    {
        return (int) GoalContribution::query()->where('goal_id', $goal->id)->sum('amount_minor');
    }

    /** How much has to be put aside each month to hit the target date. */
    public function monthlyNeeded(Goal $goal, ?CarbonImmutable $today = null): int
    {
        $today = $today ?? CarbonImmutable::now();
        $target = CarbonImmutable::parse($goal->target_date);

        if ($target->lessThanOrEqualTo($today)) {
            return max(0, $goal->target_minor - $this->savedMinor($goal));
        }

        $months = max(1, (int) ceil($today->startOfDay()->diffInDays($target->startOfDay()) / 30.44));
        $remaining = max(0, $goal->target_minor - $this->savedMinor($goal));

        return (int) ceil($remaining / $months);
    }

    /** @return array<int, array{goal: Goal, saved_minor: int, percent: float, monthly_needed_minor: int, days_left: int, done: bool}> */
    public function rows(User $user): array
    {
        $today = CarbonImmutable::now();

        return $user->goals()->orderBy('target_date')->get()->map(function (Goal $goal) use ($today) {
            $saved = $this->savedMinor($goal);
            $target = CarbonImmutable::parse($goal->target_date);
            $percent = $goal->target_minor > 0 ? round($saved / $goal->target_minor * 100, 1) : 0.0;

            return [
                'goal' => $goal,
                'saved_minor' => $saved,
                'percent' => min(100.0, $percent),
                'monthly_needed_minor' => $this->monthlyNeeded($goal, $today),
                'days_left' => (int) max(0, $today->startOfDay()->diffInDays($target->startOfDay(), false)),
                'done' => $saved >= $goal->target_minor,
            ];
        })->all();
    }
}
