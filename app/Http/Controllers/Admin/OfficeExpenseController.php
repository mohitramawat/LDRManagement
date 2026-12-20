<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingPaymentMode;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOfficeExpenseRequest;
use App\Http\Requests\Admin\UpdateOfficeExpenseRequest;
use App\Models\OfficeExpense;
use App\Models\OfficeExpenseCategory;
use App\Services\OfficeExpenseService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OfficeExpenseController extends Controller
{
    public function __construct(
        private readonly OfficeExpenseService $expenses,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $this->authorize('viewAny', OfficeExpense::class);

        $query = OfficeExpense::query()->with('category')->latest('expense_date')->latest('id');

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }
        if ($request->filled('from_date')) {
            $query->whereDate('expense_date', '>=', (string) $request->input('from_date'));
        }
        if ($request->filled('to_date')) {
            $query->whereDate('expense_date', '<=', (string) $request->input('to_date'));
        }

        $officeExpenses = $query->paginate(25)->withQueryString();

        if ($request->wantsJson()) {
            return response()->json(['office_expenses' => $officeExpenses]);
        }

        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);

        return view('admin.office-expenses.index', [
            'officeExpenses' => $officeExpenses,
            'categories' => OfficeExpenseCategory::query()->where('is_active', true)->orderBy('id')->get(),
            'paymentModes' => BookingPaymentMode::cases(),
            'monthlySummary' => $this->expenses->getMonthlySummary($year, $month),
            'selectedYear' => $year,
            'selectedMonth' => $month,
        ]);
    }

    public function store(StoreOfficeExpenseRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', OfficeExpense::class);

        $data = $request->validated();
        if ($request->hasFile('receipt')) {
            $data['receipt_path'] = $request->file('receipt')->store('office-expense-receipts', 'local');
        }

        $expense = $this->runService(fn () => $this->expenses->create($data, $request->user()));

        return $this->actionResponse($request, [
            'office_expense' => $expense->load('category'),
        ], 'Office expense recorded.', 201);
    }

    public function update(UpdateOfficeExpenseRequest $request, OfficeExpense $officeExpense): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $officeExpense);

        $data = $request->validated();
        if ($request->hasFile('receipt')) {
            $data['receipt_path'] = $request->file('receipt')->store('office-expense-receipts', 'local');
        }

        $updated = $this->runService(fn () => $this->expenses->update(
            $officeExpense->id,
            $data,
            $request->user(),
        ));

        return $this->actionResponse($request, [
            'office_expense' => $updated->load('category'),
        ], 'Office expense updated.');
    }

    public function destroy(Request $request, OfficeExpense $officeExpense): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $officeExpense);

        $this->runService(fn () => $this->expenses->delete($officeExpense->id, $request->user()));

        return $this->actionResponse($request, ['deleted' => true], 'Office expense deleted.');
    }

    public function monthlySummary(Request $request): JsonResponse
    {
        $this->authorize('viewAny', OfficeExpense::class);

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        return response()->json([
            'monthly_summary' => $this->expenses->getMonthlySummary((int) $validated['year'], (int) $validated['month']),
        ]);
    }
}
