@extends('layouts.admin')

@section('title', 'Routes - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Routes</span>
@endsection

@section('content')
    <div x-data="{
        addModalOpen: false,
        editModalOpen: false,
        editRoute: { id: null, origin_city: '', destination_city: '', route_name: '', is_active: true, bus_ids: [] },
        openEdit(r) {
            this.editRoute = { id: r.id, origin_city: r.origin_city, destination_city: r.destination_city, route_name: r.route_name, is_active: Boolean(r.is_active), bus_ids: (r.bus_ids || []).map(String) };
            this.editModalOpen = true;
        }
    }" class="space-y-4">

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-ldr-navy">Directional Routes</h1>
                <p class="text-xs text-slate-500 mt-0.5">Origin &amp; Destination cities come from the active City Master list. Directional routes are distinct.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <form method="GET" action="{{ route('admin.routes.index') }}" class="flex items-center gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search route or city..."
                           class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">Search</button>
                </form>
                <button type="button" @click="addModalOpen = true"
                        class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold">
                    + Add Route
                </button>
            </div>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($routes->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-5 py-3 text-left font-semibold">Route Name</th>
                                <th class="px-5 py-3 text-left font-semibold">Origin City</th>
                                <th class="px-5 py-3 text-left font-semibold">Destination City</th>
                                <th class="px-5 py-3 text-left font-semibold">Running Buses</th>
                                <th class="px-5 py-3 text-left font-semibold">Status</th>
                                <th class="px-5 py-3 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($routes as $route)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-5 py-3 font-bold text-ldr-navy">{{ $route->route_name }}</td>
                                    <td class="px-5 py-3 text-slate-700">{{ $route->origin_city }}</td>
                                    <td class="px-5 py-3 text-slate-700">{{ $route->destination_city }}</td>
                                    <td class="px-5 py-3">
                                        @if($route->buses->isNotEmpty())
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach($route->buses as $rb)
                                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 text-ldr-navy border border-sky-200">{{ $rb->bus_number }}</span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400">No bus assigned</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3">
                                        <x-admin.status-badge :variant="$route->is_active ? 'active' : 'inactive'">{{ $route->is_active ? 'Active' : 'Inactive' }}</x-admin.status-badge>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <button type="button"
                                                data-item="{{ json_encode([
                                                    'id' => $route->id,
                                                    'origin_city' => $route->origin_city,
                                                    'destination_city' => $route->destination_city,
                                                    'route_name' => $route->route_name,
                                                    'is_active' => $route->is_active,
                                                    'bus_ids' => $route->buses->pluck('id')->all(),
                                                ]) }}"
                                                @click="openEdit(JSON.parse($el.dataset.item))"
                                                class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">Edit / Assign Bus</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($routes->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $routes->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No routes created yet" description="Add a directional route or create a booking directly using City Master dropdowns." />
            @endif
        </div>

        <x-admin.modal name="addModalOpen" title="Add Directional Route">
            <form method="POST" action="{{ route('admin.routes.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">From City <span class="text-rose-500">*</span></label>
                    <select name="from_city_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        <option value="">Select Origin City</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}">{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">To City <span class="text-rose-500">*</span></label>
                    <select name="to_city_id" required class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        <option value="">Select Destination City</option>
                        @foreach($cities as $city)
                            <option value="{{ $city->id }}">{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Route Name (Optional)</label>
                    <input type="text" name="route_name" maxlength="150" placeholder="Auto-generated if left blank"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Assign Running Bus(es) (Optional)</label>
                    @if($buses->isNotEmpty())
                        <div class="max-h-36 overflow-y-auto rounded-xl border border-slate-200 p-2.5 space-y-1.5 bg-slate-50/70">
                            @foreach($buses as $b)
                                <label class="flex items-center justify-between gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" name="bus_ids[]" value="{{ $b->id }}" class="rounded border-slate-300 text-ldr-navy">
                                        <span>{{ $b->bus_number }}</span>
                                    </span>
                                    <span class="text-[11px] font-normal text-slate-400">{{ $b->owner?->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-400">No active buses found. Add buses in Bus Master first.</p>
                    @endif
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Save Route</button>
                </div>
            </form>
        </x-admin.modal>

        <x-admin.modal name="editModalOpen" title="Edit Route">
            <form method="POST" :action="'{{ url('/admin/routes') }}/' + editRoute.id" class="space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Origin City</label>
                    <select name="origin_city" x-model="editRoute.origin_city" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        @foreach($cities as $city)
                            <option value="{{ $city->name }}">{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Destination City</label>
                    <select name="destination_city" x-model="editRoute.destination_city" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                        @foreach($cities as $city)
                            <option value="{{ $city->name }}">{{ $city->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Route Name</label>
                    <input type="text" name="route_name" x-model="editRoute.route_name" maxlength="150"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Running Bus(es) on This Route</label>
                    <input type="hidden" name="bus_ids_submitted" value="1">
                    @if($buses->isNotEmpty())
                        <div class="max-h-36 overflow-y-auto rounded-xl border border-slate-200 p-2.5 space-y-1.5 bg-slate-50/70">
                            @foreach($buses as $b)
                                <label class="flex items-center justify-between gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                                    <span class="flex items-center gap-2">
                                        <input type="checkbox" name="bus_ids[]" value="{{ $b->id }}" x-model="editRoute.bus_ids" class="rounded border-slate-300 text-ldr-navy">
                                        <span>{{ $b->bus_number }}</span>
                                    </span>
                                    <span class="text-[11px] font-normal text-slate-400">{{ $b->owner?->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <p class="text-xs text-slate-400">No active buses found.</p>
                    @endif
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="editRoute.is_active" class="rounded border-slate-300">
                    <span>Active Route</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Update Route</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
