<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\MissingExchangeRateException;
use App\Http\Controllers\Controller;
use App\Http\Resources\TransactionResource;
use App\Models\Transaction;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactions) {}

    public function index(Request $request)
    {
        $user = $request->user();

        $query = Transaction::query()
            ->where('user_id', $user->id)
            ->with(['account', 'category', 'transferAccount'])
            ->when($request->filled('from'), fn ($q) => $q->whereDate('occurred_on', '>=', $request->date('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('occurred_on', '<=', $request->date('to')))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->when($request->filled('account_id'), fn ($q) => $q->where('account_id', $request->integer('account_id')))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('q'), fn ($q) => $q->where('note', 'like', '%'.$request->string('q').'%'))
            ->orderByDesc('occurred_on')
            ->orderByDesc('id');

        $page = $query->paginate(min(100, max(1, $request->integer('per_page', 30))));

        return TransactionResource::collection($page)->response();
    }

    public function show(Request $request, Transaction $transaction)
    {
        abort_if($transaction->user_id !== $request->user()->id, 404);

        return response()->json(['transaction' => new TransactionResource($transaction->load(['account', 'category', 'transferAccount']))]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        try {
            $transaction = $this->transactions->create($request->user(), $data);
        } catch (MissingExchangeRateException|InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'transaction' => new TransactionResource($transaction->load(['account', 'category', 'transferAccount'])),
        ], 201);
    }

    public function update(Request $request, Transaction $transaction)
    {
        abort_if($transaction->user_id !== $request->user()->id, 404);
        $data = $this->validated($request);

        try {
            $updated = $this->transactions->update($request->user(), $transaction, $data);
        } catch (MissingExchangeRateException|InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'transaction' => new TransactionResource($updated->load(['account', 'category', 'transferAccount'])),
        ]);
    }

    public function destroy(Request $request, Transaction $transaction)
    {
        abort_if($transaction->user_id !== $request->user()->id, 404);
        $transaction->delete();

        return response()->json(['message' => 'deleted']);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'type' => ['required', 'in:income,expense,transfer'],
            'account_id' => ['required', 'integer'],
            'category_id' => ['nullable', 'integer'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'transfer_account_id' => ['nullable', 'required_if:type,transfer', 'integer'],
            'transfer_amount' => ['nullable', 'numeric', 'gt:0'],
            'occurred_on' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:255'],
            'attachment_path' => ['nullable', 'string', 'max:255'],
            'client_uuid' => ['nullable', 'string', 'max:64'],
        ]);
    }
}
