<?php

namespace App\Http\Controllers\Web;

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
        return view('goals.index', [
            'rows' => $this->goals->rows($request->user()),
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

        Goal::create([
            'user_id' => $user->id,
            'name' => $data['name'],
            'target_minor' => Money::toMinor($data['target'], $user->baseUnit()),
            'target_date' => $data['target_date'],
            'color' => $data['color'] ?: '#F0B45A',
            'note' => $data['note'] ?? null,
        ]);

        return redirect()->route('goals.index')->with('status', __('goals.saved'));
    }

    public function contribute(Request $request, int $id)
    {
        $goal = Goal::query()->where('user_id', $request->user()->id)->findOrFail($id);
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

        return redirect()->route('goals.index')->with('status', __('goals.contributed'));
    }

    public function destroy(Request $request, int $id)
    {
        $goal = Goal::query()->where('user_id', $request->user()->id)->findOrFail($id);
        $goal->delete();

        return redirect()->route('goals.index')->with('status', __('goals.deleted'));
    }
}
