<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Goal;
use App\Models\GoalContribution;
use App\Services\GoalService;
use App\Support\Money;
use Illuminate\Http\Request;

class GoalController extends Controller
{
    public function __construct(private readonly GoalService $goals) {}

    public function index(Request $request)
    {
        return response()->json([
            'goals' => array_map(fn ($row) => [
                'id' => $row['goal']->id,
                'name' => $row['goal']->name,
                'target_minor' => $row['goal']->target_minor,
                'target_date' => $row['goal']->target_date->format('Y-m-d'),
                'saved_minor' => $row['saved_minor'],
                'percent' => $row['percent'],
                'monthly_needed_minor' => $row['monthly_needed_minor'],
                'days_left' => $row['days_left'],
                'done' => $row['done'],
                'color' => $row['goal']->color,
            ], $this->goals->rows($request->user())),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'target' => ['required', 'numeric', 'gt:0'],
            'target_date' => ['required', 'date', 'after:today'],
            'color' => ['nullable', 'string', 'max:16'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $goal = Goal::create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'target_minor' => Money::toMinor($data['target'], $user->baseUnit()),
            'target_date' => $data['target_date'],
            'color' => $data['color'] ?: '#F0B45A',
            'note' => $data['note'] ?? null,
        ]);

        return response()->json(['goal' => ['id' => $goal->id, 'name' => $goal->name]], 201);
    }

    public function contribute(Request $request, Goal $goal)
    {
        abort_if($goal->user_id !== $request->user()->id, 404);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'contributed_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        GoalContribution::create([
            'goal_id' => $goal->id,
            'amount_minor' => Money::toMinor($data['amount'], $request->user()->baseUnit()),
            'contributed_on' => $data['contributed_on'],
            'note' => $data['note'] ?? null,
        ]);

        return response()->json([
            'saved_minor' => $this->goals->savedMinor($goal),
            'monthly_needed_minor' => $this->goals->monthlyNeeded($goal),
        ], 201);
    }

    public function destroy(Request $request, Goal $goal)
    {
        abort_if($goal->user_id !== $request->user()->id, 404);
        $goal->delete();

        return response()->json(['message' => 'deleted']);
    }
}
