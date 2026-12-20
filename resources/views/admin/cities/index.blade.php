@extends('layouts.admin')

@section('title', 'City Master - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">City Master</span>
@endsection

@section('content')
    <div x-data="{
        addModalOpen: false,
        editModalOpen: false,
        editCity: { id: null, name: '', is_active: true },
        openEdit(city) {
            this.editCity = { id: city.id, name: city.name, is_active: Boolean(city.is_active) };
            this.editModalOpen = true;
        }
    }" class="space-y-4">

        <!-- Header & Filters -->
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-ldr-navy">City Master List</h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Common origin &amp; destination master list ({{ $activeCount }} active / {{ $totalCount }} total locations).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <form method="GET" action="{{ route('admin.cities.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search city..."
                           class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500/30">
                    <select name="is_active" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                        <option value="">All Status</option>
                        <option value="1" @selected(request('is_active') === '1')>Active Only</option>
                        <option value="0" @selected(request('is_active') === '0')>Inactive Only</option>
                    </select>
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold transition">Filter</button>
                </form>

                <button type="button" @click="addModalOpen = true"
                        class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold transition">
                    + Add City
                </button>
            </div>
        </div>

        <!-- Cities Table -->
        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($cities->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-5 py-3 text-left font-semibold">#</th>
                                <th class="px-5 py-3 text-left font-semibold">City Name</th>
                                <th class="px-5 py-3 text-left font-semibold">Status</th>
                                <th class="px-5 py-3 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($cities as $city)
                                <tr class="hover:bg-sky-50/40 transition">
                                    <td class="px-5 py-3 text-slate-400 font-medium">{{ $city->id }}</td>
                                    <td class="px-5 py-3 font-bold text-ldr-navy">{{ $city->name }}</td>
                                    <td class="px-5 py-3">
                                        <x-admin.status-badge :variant="$city->is_active ? 'active' : 'inactive'">
                                            {{ $city->is_active ? 'Active' : 'Inactive' }}
                                        </x-admin.status-badge>
                                    </td>
                                    <td class="px-5 py-3 text-right whitespace-nowrap space-x-3">
                                        <button type="button"
                                                data-item="{{ json_encode(['id' => $city->id, 'name' => $city->name, 'is_active' => $city->is_active]) }}"
                                                @click="openEdit(JSON.parse($el.dataset.item))"
                                                class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">
                                            Edit
                                        </button>

                                        <form method="POST" action="{{ route('admin.cities.update', $city) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="is_active" value="{{ $city->is_active ? '0' : '1' }}">
                                            <button type="submit" class="text-xs font-semibold {{ $city->is_active ? 'text-amber-600 hover:text-amber-800' : 'text-emerald-600 hover:text-emerald-800' }}">
                                                {{ $city->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if($cities->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">
                        {{ $cities->links() }}
                    </div>
                @endif
            @else
                <x-admin.empty-state title="No matching cities" description="Adjust your search filter or add a new city." />
            @endif
        </div>

        <!-- Add City Modal -->
        <x-admin.modal name="addModalOpen" title="Add City to Master List">
            <form method="POST" action="{{ route('admin.cities.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">City Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required maxlength="80" placeholder="e.g. UDAIPUR"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-slate-300 text-ldr-navy">
                    <span>Active in From / To dropdowns</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold">Save City</button>
                </div>
            </form>
        </x-admin.modal>

        <!-- Edit City Modal -->
        <x-admin.modal name="editModalOpen" title="Edit City">
            <form method="POST" :action="'{{ url('/admin/cities') }}/' + editCity.id" class="space-y-4">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">City Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="editCity.name" required maxlength="80"
                           class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-500/30">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="editCity.is_active" class="rounded border-slate-300 text-ldr-navy">
                    <span>Active</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold">Update City</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
