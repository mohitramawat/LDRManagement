@extends('layouts.admin')

@section('title', 'Bus Owners - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Bus Owners</span>
@endsection

@section('content')
    <div x-data="{
        addModalOpen: false,
        editModalOpen: false,
        editOwner: { id: null, name: '', phone: '', alternate_phone: '', email: '', address: '', notes: '', is_active: true },
        openEdit(o) {
            this.editOwner = {
                id: o.id, name: o.name, phone: o.phone ?? '', alternate_phone: o.alternate_phone ?? '',
                email: o.email ?? '', address: o.address ?? '', notes: o.notes ?? '',
                is_active: Boolean(o.is_active)
            };
            this.editModalOpen = true;
        }
    }" class="space-y-4">

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-ldr-navy">Bus Owner Master</h1>
                <p class="text-xs text-slate-500 mt-0.5">Manage fleet owners, contact details, and bus ownership links.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <form method="GET" action="{{ route('admin.bus-owners.index') }}" class="flex items-center gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Name or phone..."
                           class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">Search</button>
                </form>
                <button type="button" @click="addModalOpen = true"
                        class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold">
                    + Add Owner
                </button>
            </div>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($owners->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-5 py-3 text-left font-semibold">Owner Name</th>
                                <th class="px-5 py-3 text-left font-semibold">Phone / Email</th>
                                <th class="px-5 py-3 text-center font-semibold">Buses</th>
                                <th class="px-5 py-3 text-left font-semibold">Status</th>
                                <th class="px-5 py-3 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($owners as $owner)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-5 py-3 font-bold text-ldr-navy">
                                        <a href="{{ route('admin.bus-owners.show', $owner) }}" class="hover:underline">{{ $owner->name }}</a>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">
                                        <div>{{ $owner->phone ?? '—' }}</div>
                                        @if($owner->email)
                                            <div class="text-[11px] text-slate-400">{{ $owner->email }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-center font-bold text-ldr-navy">{{ $owner->buses_count }}</td>
                                    <td class="px-5 py-3">
                                        <x-admin.status-badge :variant="$owner->is_active ? 'active' : 'inactive'">
                                            {{ $owner->is_active ? 'Active' : 'Inactive' }}
                                        </x-admin.status-badge>
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                        <a href="{{ route('admin.bus-owners.show', $owner) }}" class="text-xs font-semibold text-slate-600 hover:text-ldr-navy">Details</a>
                                        <a href="{{ route('admin.owner-ledgers.show', $owner) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Ledger</a>
                                        <button type="button"
                                                data-item="{{ json_encode($owner->only(['id','name','phone','alternate_phone','email','address','notes','is_active'])) }}"
                                                @click="openEdit(JSON.parse($el.dataset.item))"
                                                class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">Edit</button>
                                        <x-admin.confirm-dialog
                                            :action="route('admin.bus-owners.destroy', $owner)"
                                            title="Delete Owner {{ $owner->name }}?"
                                            message="Owners with linked buses, bookings, vouchers, supplies, or payments cannot be deleted — mark Inactive instead to keep history." />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($owners->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $owners->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No bus owners yet" description="Add your first bus owner to assign buses." />
            @endif
        </div>

        <x-admin.modal name="addModalOpen" title="Add Bus Owner">
            <form method="POST" action="{{ route('admin.bus-owners.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Owner Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required maxlength="120" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Phone</label>
                        <input type="text" name="phone" maxlength="20" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alternate Phone</label>
                        <input type="text" name="alternate_phone" maxlength="20" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" maxlength="150" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Address</label>
                    <input type="text" name="address" maxlength="255" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Save Owner</button>
                </div>
            </form>
        </x-admin.modal>

        <x-admin.modal name="editModalOpen" title="Edit Bus Owner">
            <form method="POST" :action="'{{ url('/admin/bus-owners') }}/' + editOwner.id" class="space-y-3">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Owner Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="editOwner.name" required maxlength="120" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Phone</label>
                        <input type="text" name="phone" x-model="editOwner.phone" maxlength="20" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alternate Phone</label>
                        <input type="text" name="alternate_phone" x-model="editOwner.alternate_phone" maxlength="20" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" x-model="editOwner.email" maxlength="150" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Address</label>
                    <input type="text" name="address" x-model="editOwner.address" maxlength="255" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" x-model="editOwner.notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="editOwner.is_active" class="rounded border-slate-300">
                    <span>Active Owner</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Update Owner</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
