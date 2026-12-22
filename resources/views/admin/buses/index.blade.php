@extends('layouts.admin')

@section('title', 'Bus Management - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Buses</span>
@endsection

@section('content')
    <div x-data="{
        addModalOpen: false,
        editModalOpen: false,
        editBus: { id: null, owner_id: '', current_route_id: '', online_office_commission_rate: '', bus_number: '', notes: '', is_active: true },
        openEdit(bus) {
            this.editBus = {
                id: bus.id,
                owner_id: String(bus.owner_id),
                current_route_id: bus.current_route_id ? String(bus.current_route_id) : '',
                online_office_commission_rate: bus.online_office_commission_rate ?? '',
                bus_number: bus.bus_number,
                notes: bus.notes ?? '',
                is_active: Boolean(bus.is_active)
            };
            this.editModalOpen = true;
        }
    }" class="space-y-4">

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-ldr-navy">Bus Master</h1>
                <p class="text-xs text-slate-500 mt-0.5">Internal Bus IDs stay stable if Bus Number is edited. Displayed route reflects recent activity (informational only).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <form method="GET" action="{{ route('admin.buses.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Bus number..."
                           class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <select name="owner_id" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                        <option value="">All Owners</option>
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}" @selected((string)request('owner_id') === (string)$owner->id)>{{ $owner->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">Filter</button>
                </form>
                <button type="button" @click="addModalOpen = true"
                        class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold">
                    + Add Bus
                </button>
            </div>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($buses->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-5 py-3 text-left font-semibold">Bus Number</th>
                                <th class="px-5 py-3 text-left font-semibold">Current Owner</th>
                                <th class="px-5 py-3 text-left font-semibold">Assigned / Recent Route</th>
                                <th class="px-5 py-3 text-center font-semibold">Online Office %</th>
                                <th class="px-5 py-3 text-left font-semibold">Status</th>
                                <th class="px-5 py-3 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($buses as $bus)
                                @php $latestRoute = $bus->bookings->first()?->route?->route_name; @endphp
                                <tr class="hover:bg-sky-50/40 transition">
                                    <td class="px-5 py-3 font-bold text-ldr-navy">
                                        <a href="{{ route('admin.buses.show', $bus) }}" class="hover:underline">{{ $bus->bus_number }}</a>
                                        <div class="text-[10px] text-slate-400 font-normal">Internal ID #{{ $bus->id }}</div>
                                    </td>
                                    <td class="px-5 py-3 font-medium text-slate-700">
                                        @if($bus->owner)
                                            <a href="{{ route('admin.bus-owners.show', $bus->owner) }}" class="hover:text-sky-700">{{ $bus->owner->name }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">
                                        @if($bus->currentRoute)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-800 border border-sky-200">{{ $bus->currentRoute->route_name }}</span>
                                        @else
                                            {{ $latestRoute ?? 'Not assigned yet' }}
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold {{ $bus->online_office_commission_rate !== null ? 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $bus->effectiveOnlineOfficeCommissionRate() }}%{{ $bus->online_office_commission_rate === null ? ' (Def)' : '' }}
                                        </span>
                                        <div class="text-[10px] text-slate-400">Total {{ number_format(15 + (float) $bus->effectiveOnlineOfficeCommissionRate(), 2) }}%</div>
                                    </td>
                                    <td class="px-5 py-3">
                                        <x-admin.status-badge :variant="$bus->is_active ? 'active' : 'inactive'">
                                            {{ $bus->is_active ? 'Active' : 'Inactive' }}
                                        </x-admin.status-badge>
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                        <a href="{{ route('admin.buses.show', $bus) }}" class="text-xs font-semibold text-slate-600 hover:text-ldr-navy">View</a>
                                        <button type="button"
                                                data-item="{{ json_encode(['id' => $bus->id, 'owner_id' => $bus->owner_id, 'current_route_id' => $bus->current_route_id, 'online_office_commission_rate' => $bus->online_office_commission_rate, 'bus_number' => $bus->bus_number, 'notes' => $bus->notes, 'is_active' => $bus->is_active]) }}"
                                                @click="openEdit(JSON.parse($el.dataset.item))"
                                                class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">
                                            Edit
                                        </button>
                                        <x-admin.confirm-dialog
                                            :action="route('admin.buses.destroy', $bus)"
                                            title="Delete Bus {{ $bus->bus_number }}?"
                                            message="Buses with linked bookings, vouchers, supplies, or payments cannot be deleted — mark Inactive instead to keep history." />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($buses->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $buses->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No buses found" description="Register your first bus and assign a Bus Owner." />
            @endif
        </div>

        <x-admin.modal name="addModalOpen" title="Add New Bus">
            <form method="POST" action="{{ route('admin.buses.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bus Number <span class="text-rose-500">*</span></label>
                    <input type="text" name="bus_number" required maxlength="50" placeholder="e.g. RJ-14-PC-9901"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Current Bus Owner <span class="text-rose-500">*</span></label>
                    <select name="owner_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        <option value="">Select Owner</option>
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}">{{ $owner->name }} {{ $owner->is_active ? '' : '(Inactive)' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Assigned Running Route (Optional)</label>
                    <select name="current_route_id" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        <option value="">Not assigned / Choose route later</option>
                        @foreach($routes as $route)
                            <option value="{{ $route->id }}">{{ $route->route_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Online Office Commission % (Only Online: RedBus / AbhiBus)</label>
                    <input type="number" step="0.01" min="0" max="85" name="online_office_commission_rate" placeholder="Leave blank for default 10.00%"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold">
                    <p class="text-[11px] text-slate-500 mt-1">Platform takes 15% fixed. Enter e.g. <strong>7</strong> for total 22% (15% + 7%). Offline bookings stay unaffected.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300">
                    <span>Active Bus</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Save Bus</button>
                </div>
            </form>
        </x-admin.modal>

        <x-admin.modal name="editModalOpen" title="Edit Bus">
            <form method="POST" :action="'{{ url('/admin/buses') }}/' + editBus.id" class="space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Bus Number <span class="text-rose-500">*</span></label>
                    <input type="text" name="bus_number" x-model="editBus.bus_number" required maxlength="50"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Current Bus Owner <span class="text-rose-500">*</span></label>
                    <select name="owner_id" x-model="editBus.owner_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        @foreach($owners as $owner)
                            <option value="{{ $owner->id }}">{{ $owner->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Assigned Running Route (Optional)</label>
                    <select name="current_route_id" x-model="editBus.current_route_id" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        <option value="">Not assigned</option>
                        @foreach($routes as $route)
                            <option value="{{ $route->id }}">{{ $route->route_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Online Office Commission % (Only Online: RedBus / AbhiBus)</label>
                    <input type="number" step="0.01" min="0" max="85" name="online_office_commission_rate" x-model="editBus.online_office_commission_rate" placeholder="Blank = default 10.00%"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold">
                    <p class="text-[11px] text-slate-500 mt-1">Applies only to new Online Platform bookings for this bus number. Offline stays unchanged; historical bookings stay locked.</p>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" x-model="editBus.notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="editBus.is_active" class="rounded border-slate-300">
                    <span>Active Bus</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Update Bus</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
