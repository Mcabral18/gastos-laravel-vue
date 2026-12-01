<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListExpensesRequest;
use App\Http\Requests\SaveExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ExpenseController extends Controller
{
    /**
     * List the logged-in user's expenses for one month, with the month's total.
     *
     * The query starts from $request->user()->expenses(), so it can only ever
     * return the user's own expenses.
     */
    public function index(ListExpensesRequest $request): AnonymousResourceCollection
    {
        $month = $request->month();

        $expenses = $request->user()->expenses()
            ->whereBetween('spent_on', [$month->startOfMonth(), $month->endOfMonth()])
            ->orderByDesc('spent_on')
            ->orderByDesc('id')
            ->get();

        return ExpenseResource::collection($expenses)->additional([
            'meta' => [
                'month' => $month->format('Y-m'),
                'total_cents' => (int) $expenses->sum('amount_cents'),
            ],
        ]);
    }

    /**
     * Create an expense owned by the logged-in user.
     */
    public function store(SaveExpenseRequest $request): JsonResponse
    {
        $expense = $request->user()->expenses()->create($request->validated());

        return (new ExpenseResource($expense))->response()->setStatusCode(201);
    }

    public function show(Expense $expense): ExpenseResource
    {
        Gate::authorize('view', $expense);

        return new ExpenseResource($expense);
    }

    public function update(SaveExpenseRequest $request, Expense $expense): ExpenseResource
    {
        Gate::authorize('update', $expense);

        $expense->update($request->validated());

        return new ExpenseResource($expense);
    }

    public function destroy(Expense $expense): Response
    {
        Gate::authorize('delete', $expense);

        $expense->delete();

        return response()->noContent();
    }
}
