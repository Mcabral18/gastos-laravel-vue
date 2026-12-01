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
     * List the logged-in user's expenses for one month.
     *
     * Every query starts from $request->user()->expenses(), so it can only
     * ever see the user's own expenses.
     *
     * meta.total_cents        total of the (filtered) list
     * meta.month_total_cents  total of the whole month, ignoring filters
     * meta.by_category        month totals per category, largest first (for the chart)
     */
    public function index(ListExpensesRequest $request): AnonymousResourceCollection
    {
        $month = $request->month();

        $monthExpenses = $request->user()->expenses()
            ->whereBetween('expenses.spent_on', [$month->startOfMonth(), $month->endOfMonth()]);

        $expenses = (clone $monthExpenses)
            ->with('category')
            ->when($request->categoryId(), fn ($query, int $categoryId) => $query->where('category_id', $categoryId))
            ->when($request->searchPattern(), fn ($query, string $pattern) => $query->whereRaw("description LIKE ? ESCAPE '\\'", [$pattern]))
            ->orderByDesc('spent_on')
            ->orderByDesc('id')
            ->get();

        $byCategory = (clone $monthExpenses)
            ->leftJoin('categories', 'categories.id', '=', 'expenses.category_id')
            ->select('expenses.category_id', 'categories.name')
            ->selectRaw('SUM(expenses.amount_cents) AS total_cents')
            ->groupBy('expenses.category_id', 'categories.name')
            ->orderByDesc('total_cents')
            ->toBase()
            ->get();

        return ExpenseResource::collection($expenses)->additional([
            'meta' => [
                'month' => $month->format('Y-m'),
                'total_cents' => (int) $expenses->sum('amount_cents'),
                'month_total_cents' => (int) $byCategory->sum('total_cents'),
                'by_category' => $byCategory->map(fn (object $row): array => [
                    'category_id' => $row->category_id,
                    'name' => $row->name,
                    'total_cents' => (int) $row->total_cents,
                ])->values(),
            ],
        ]);
    }

    /**
     * Create an expense owned by the logged-in user.
     */
    public function store(SaveExpenseRequest $request): JsonResponse
    {
        $expense = $request->user()->expenses()->create($request->validated());

        return (new ExpenseResource($expense->load('category')))->response()->setStatusCode(201);
    }

    public function show(Expense $expense): ExpenseResource
    {
        Gate::authorize('view', $expense);

        return new ExpenseResource($expense->load('category'));
    }

    public function update(SaveExpenseRequest $request, Expense $expense): ExpenseResource
    {
        Gate::authorize('update', $expense);

        $expense->update($request->validated());

        return new ExpenseResource($expense->load('category'));
    }

    public function destroy(Expense $expense): Response
    {
        Gate::authorize('delete', $expense);

        $expense->delete();

        return response()->noContent();
    }
}
