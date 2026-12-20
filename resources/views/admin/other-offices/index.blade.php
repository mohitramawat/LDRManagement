@extends('layouts.admin')

@section('title', 'Other Offices - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Other Offices</span>
@endsection

@section('content')
    <div x-data="{
        addModalOpen: false,
        editModalOpen: false,
        editOffice: { id: null, office_name: '', contact_person: '', phone: '', notes: '', is_active: true },
        openEdit(o) {
            this.editOffice = {
                id: o.id, office_name: o.office_name, contact_person: o.contact_person ?? '',
                phone: o.phone ?? '', notes: o.notes ?? '', is_active: Boolean(o.is_active)
            };
            this.editModalOpen = true;
        }
    }" class="space-y-4">

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-ldr-navy">Other Offices</h1>
                <p class="text-xs text-slate-500 mt-0.5">Other Office bookings (10% SLDR / 90% Partner) remain strictly isolated from Owner Ledger &amp; Vouchers.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <form method="GET" action="{{ route('admin.other-offices.index') }}" class="flex items-center gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search office..."
                           class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">Search</button>
                </form>
                <button type="button" @click="addModalOpen = true"
                        class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold">
                    + Add Office
                </button>
            </div>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($otherOffices->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-5 py-3 text-left font-semibold">Office Name</th>
                                <th class="px-5 py-3 text-left font-semibold">Contact Person</th>
                                <th class="px-5 py-3 text-left font-semibold">Phone</th>
                                <th class="px-5 py-3 text-left font-semibold">Status</th>
                                <th class="px-5 py-3 text-left font-semibold">Manual Settled</th>
                                <th class="px-5 py-3 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($otherOffices as $office)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-5 py-3 font-bold text-ldr-navy">{{ $office->office_name }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $office->contact_person ?? '—' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $office->phone ?? '—' }}</td>
                                    <td class="px-5 py-3">
                                        <x-admin.status-badge :variant="$office->is_active ? 'active' : 'inactive'">{{ $office->is_active ? 'Active' : 'Inactive' }}</x-admin.status-badge>
                                    </td>
                                    <td class="px-5 py-3">
                                        <x-admin.status-badge :variant="$office->is_settled ? 'settled' : 'not_settled'">
                                            {{ $office->is_settled ? 'Settled' : 'Open' }}
                                        </x-admin.status-badge>
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                        <a href="{{ route('admin.other-office-ledgers.show', $office) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Ledger</a>
                                        <button type="button"
                                                data-item="{{ json_encode($office->only(['id','office_name','contact_person','phone','notes','is_active'])) }}"
                                                @click="openEdit(JSON.parse($el.dataset.item))"
                                                class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">Edit</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($otherOffices->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $otherOffices->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No partner offices yet" description="Add partner counters to track Other Office bookings and payments." />
            @endif
        </div>

        <x-admin.modal name="addModalOpen" title="Add Other Office">
            <form method="POST" action="{{ route('admin.other-offices.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Office Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="office_name" required maxlength="150" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Contact Person</label>
                    <input type="text" name="contact_person" maxlength="120" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Phone</label>
                    <input type="text" name="phone" maxlength="20" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Save Office</button>
                </div>
            </form>
        </x-admin.modal>

        <x-admin.modal name="editModalOpen" title="Edit Other Office">
            <form method="POST" :action="'{{ url('/admin/other-offices') }}/' + editOffice.id" class="space-y-3">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Office Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="office_name" x-model="editOffice.office_name" required maxlength="150" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Contact Person</label>
                    <input type="text" name="contact_person" x-model="editOffice.contact_person" maxlength="120" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Phone</label>
                    <input type="text" name="phone" x-model="editOffice.phone" maxlength="20" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" x-model="editOffice.notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="editOffice.is_active" class="rounded border-slate-300">
                    <span>Active Office</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Update Office</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
