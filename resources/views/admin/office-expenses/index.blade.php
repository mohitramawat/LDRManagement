@extends('layouts.admin')

@section('title', 'Office Expenses - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Office Expenses</span>
@endsection

@section('content')
    <div x-data="{
        addModalOpen: false,
        editModalOpen: false,
        editExpense: { id: null, expense_date: '', category_id: '', description: '', amount: '', payment_mode: 'cash', paid_to: '', notes: '' },
        openEdit(e) {
            this.editExpense = {
                id: e.id, expense_date: e.expense_date, category_id: String(e.category_id),
                description: e.description, amount: e.amount, payment_mode: e.payment_mode,
                paid_to: e.paid_to ?? '', notes: e.notes ?? ''
            };
            this.editModalOpen = true;
        }
    }" class="space-y-4">

        <!-- Header & Monthly Summary -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <div class="lg:col-span-8 rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col justify-between gap-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h1 class="text-lg font-extrabold text-ldr-navy">Office Expenses</h1>
                        <p class="text-xs text-slate-500 mt-0.5">Expense Date determines the reporting month subtracted from SLDR Commission Income.</p>
                    </div>
                    <button type="button" @click="addModalOpen = true"
                            class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold shrink-0">
                        + Add Expense
                    </button>
                </div>

                <form method="GET" action="{{ route('admin.office-expenses.index') }}" class="flex flex-wrap items-center gap-2 pt-3 border-t border-slate-100">
                    <select name="category_id" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((string)request('category_id') === (string)$cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <input type="date" name="from_date" value="{{ request('from_date') }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <input type="date" name="to_date" value="{{ request('to_date') }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 text-white text-xs font-semibold">Filter</button>
                </form>
            </div>

            <div class="lg:col-span-4 rounded-2xl bg-gradient-to-br from-ldr-navy to-[#183C6E] text-white shadow-sm p-5 flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <div class="text-xs font-semibold text-ldr-gold uppercase tracking-wider">Monthly Overhead</div>
                    <div class="text-xs text-slate-200">{{ date('F Y', mktime(0,0,0,$selectedMonth,1,$selectedYear)) }}</div>
                </div>
                <div class="text-2xl font-extrabold mt-2">₹{{ number_format((float)$monthlySummary['total_expenses'], 2) }}</div>
                <div class="text-[11px] text-slate-200 mt-2 space-y-1">
                    @forelse($monthlySummary['by_category'] as $catName => $catSum)
                        <div class="flex justify-between"><span>{{ $catName }}</span><span class="font-bold">₹{{ number_format((float)$catSum, 2) }}</span></div>
                    @empty
                        <div class="text-slate-300">No expenses logged in this month yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($officeExpenses->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">Date</th>
                                <th class="px-4 py-3 text-left font-semibold">Category</th>
                                <th class="px-4 py-3 text-left font-semibold">Description</th>
                                <th class="px-4 py-3 text-left font-semibold">Mode / Paid To</th>
                                <th class="px-4 py-3 text-right font-semibold">Amount</th>
                                <th class="px-4 py-3 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($officeExpenses as $expense)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-4 py-3 text-slate-600 whitespace-nowrap">{{ $expense->expense_date->format('d M Y') }}</td>
                                    <td class="px-4 py-3 font-semibold text-ldr-navy">{{ $expense->category_name_snapshot }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $expense->description }}</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $expense->payment_mode->label() }}{{ $expense->paid_to ? ' • ' . $expense->paid_to : '' }}</td>
                                    <td class="px-4 py-3 text-right font-bold text-rose-700">₹{{ number_format((float)$expense->amount, 2) }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-3">
                                        <button type="button"
                                                data-item="{{ json_encode(['id' => $expense->id, 'expense_date' => $expense->expense_date->format('Y-m-d'), 'category_id' => $expense->category_id, 'description' => $expense->description, 'amount' => $expense->amount, 'payment_mode' => $expense->payment_mode->value, 'paid_to' => $expense->paid_to, 'notes' => $expense->notes]) }}"
                                                @click="openEdit(JSON.parse($el.dataset.item))"
                                                class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">Edit</button>
                                        <x-admin.confirm-dialog
                                            :action="route('admin.office-expenses.destroy', $expense)"
                                            title="Delete Office Expense?"
                                            message="Permanently remove this office expense record?" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($officeExpenses->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $officeExpenses->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No office expenses recorded" description="Track office rent, electricity, pantry, internet, and overhead expenses here." />
            @endif
        </div>

        <x-admin.modal name="addModalOpen" title="Record Office Expense">
            <form method="POST" action="{{ route('admin.office-expenses.store') }}" enctype="multipart/form-data" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Expense Date <span class="text-rose-500">*</span></label>
                        <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Category <span class="text-rose-500">*</span></label>
                        <select name="category_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Description <span class="text-rose-500">*</span></label>
                    <input type="text" name="description" required maxlength="255" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Amount (₹) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Payment Mode <span class="text-rose-500">*</span></label>
                        <select name="payment_mode" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @foreach($paymentModes as $mode)
                                <option value="{{ $mode->value }}">{{ $mode->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Paid To</label>
                    <input type="text" name="paid_to" maxlength="120" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Receipt Upload (Optional JPG/PNG/PDF)</label>
                    <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf" class="w-full text-xs text-slate-600">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Save Expense</button>
                </div>
            </form>
        </x-admin.modal>

        <x-admin.modal name="editModalOpen" title="Edit Office Expense">
            <form method="POST" :action="'{{ url('/admin/office-expenses') }}/' + editExpense.id" enctype="multipart/form-data" class="space-y-3">
                @csrf
                @method('PATCH')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Expense Date</label>
                        <input type="date" name="expense_date" x-model="editExpense.expense_date" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Category</label>
                        <select name="category_id" x-model="editExpense.category_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Description</label>
                    <input type="text" name="description" x-model="editExpense.description" required maxlength="255" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Amount (₹)</label>
                        <input type="number" step="0.01" min="0.01" name="amount" x-model="editExpense.amount" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Mode</label>
                        <select name="payment_mode" x-model="editExpense.payment_mode" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                            @foreach($paymentModes as $mode)
                                <option value="{{ $mode->value }}">{{ $mode->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Paid To</label>
                    <input type="text" name="paid_to" x-model="editExpense.paid_to" maxlength="120" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Update Expense</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
