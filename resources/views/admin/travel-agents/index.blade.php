@extends('layouts.admin')

@section('title', 'Travel Agents - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-ldr-navy">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-ldr-navy">Travel Agents</span>
@endsection

@section('content')
    <div x-data="{
        addModalOpen: false,
        editModalOpen: false,
        editAgent: { id: null, name: '', phone: '', email: '', notes: '', is_active: true },
        openEdit(a) {
            this.editAgent = { id: a.id, name: a.name, phone: a.phone ?? '', email: a.email ?? '', notes: a.notes ?? '', is_active: Boolean(a.is_active) };
            this.editModalOpen = true;
        }
    }" class="space-y-4">

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-ldr-navy">Travel Agents</h1>
                <p class="text-xs text-slate-500 mt-0.5">Agent bookings earn 10% Agent commission and 5% SLDR commission (85% Owner share before supplies).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <form method="GET" action="{{ route('admin.travel-agents.index') }}" class="flex items-center gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Agent name or phone..."
                           class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium">
                    <button type="submit" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold">Search</button>
                </form>
                <button type="button" @click="addModalOpen = true"
                        class="px-4 py-2 rounded-xl bg-ldr-navy hover:bg-ldr-navy-dark text-white text-xs font-semibold">
                    + Add Agent
                </button>
            </div>
        </div>

        <div class="rounded-2xl bg-white/95 border border-sky-100 shadow-sm overflow-hidden">
            @if($travelAgents->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs sm:text-sm">
                        <thead class="bg-slate-50 text-slate-500 uppercase text-[11px]">
                            <tr>
                                <th class="px-5 py-3 text-left font-semibold">Agent Name</th>
                                <th class="px-5 py-3 text-left font-semibold">Phone</th>
                                <th class="px-5 py-3 text-left font-semibold">Email</th>
                                <th class="px-5 py-3 text-left font-semibold">Status</th>
                                <th class="px-5 py-3 text-right font-semibold">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($travelAgents as $agent)
                                <tr class="hover:bg-sky-50/40">
                                    <td class="px-5 py-3 font-bold text-ldr-navy">{{ $agent->name }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $agent->phone ?? '—' }}</td>
                                    <td class="px-5 py-3 text-slate-600">{{ $agent->email ?? '—' }}</td>
                                    <td class="px-5 py-3">
                                        <x-admin.status-badge :variant="$agent->is_active ? 'active' : 'inactive'">{{ $agent->is_active ? 'Active' : 'Inactive' }}</x-admin.status-badge>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <button type="button"
                                                data-item="{{ json_encode($agent->only(['id','name','phone','email','notes','is_active'])) }}"
                                                @click="openEdit(JSON.parse($el.dataset.item))"
                                                class="text-xs font-semibold text-sky-600 hover:text-ldr-navy">Edit</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if($travelAgents->hasPages())
                    <div class="px-5 py-3 border-t border-slate-100">{{ $travelAgents->links() }}</div>
                @endif
            @else
                <x-admin.empty-state title="No travel agents yet" description="Register travel agents to record 5% SLDR / 10% Agent commission bookings." />
            @endif
        </div>

        <x-admin.modal name="addModalOpen" title="Add Travel Agent">
            <form method="POST" action="{{ route('admin.travel-agents.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Agent Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required maxlength="120" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Phone</label>
                    <input type="text" name="phone" maxlength="20" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" maxlength="150" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="addModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Save Agent</button>
                </div>
            </form>
        </x-admin.modal>

        <x-admin.modal name="editModalOpen" title="Edit Travel Agent">
            <form method="POST" :action="'{{ url('/admin/travel-agents') }}/' + editAgent.id" class="space-y-3">
                @csrf
                @method('PATCH')
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Agent Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="editAgent.name" required maxlength="120" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Phone</label>
                    <input type="text" name="phone" x-model="editAgent.phone" maxlength="20" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email</label>
                    <input type="email" name="email" x-model="editAgent.email" maxlength="150" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Notes</label>
                    <textarea name="notes" x-model="editAgent.notes" rows="2" class="w-full rounded-xl border border-slate-200 px-3.5 py-2 text-sm"></textarea>
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" x-model="editAgent.is_active" class="rounded border-slate-300">
                    <span>Active Agent</span>
                </label>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-ldr-navy text-white text-xs font-semibold">Update Agent</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
