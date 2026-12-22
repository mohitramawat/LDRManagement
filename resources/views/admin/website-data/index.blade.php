@extends('layouts.admin')

@section('title', 'Public Website Data - Shri L.D. Ramawat Travels')

@section('breadcrumbs')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-[#442E3A]">Dashboard</a>
    <span>/</span>
    <span class="font-semibold text-[#442E3A]">Website Data</span>
@endsection

@section('content')
    <div x-data="{
        editModalOpen: false,
        editInquiry: { id: null, name: '', phone: '', email: '', subject: '', message: '', status: 'new', admin_notes: '' },
        openInquiry(row) {
            this.editInquiry = {
                id: row.id,
                name: row.name,
                phone: row.phone,
                email: row.email,
                subject: row.subject || 'General Inquiry',
                message: row.message,
                status: row.status,
                admin_notes: row.admin_notes || '',
            };
            this.editModalOpen = true;
        }
    }" class="space-y-4">

        <!-- Header Card -->
        <section class="rounded-2xl bg-white/95 border border-[#D4A574]/35 shadow-sm p-4 sm:p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-lg font-extrabold text-[#442E3A]">Public Website Data</h1>
                <p class="text-xs text-[#8B6F7E] mt-0.5">Manage contact form inquiries &amp; newsletter subscribers from the public website.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.website-data.subscribers.export') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-[#D4A574]/60 bg-[#FDF6EE] hover:bg-[#442E3A] hover:text-white hover:border-[#442E3A] text-xs font-bold text-[#442E3A] transition">
                    <span class="material-symbols-rounded text-[16px]" aria-hidden="true">download</span>
                    <span>Export Subscribers CSV</span>
                </a>
                <a href="{{ route('contact') }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:border-[#D4A574] hover:bg-[#FDF6EE] text-xs font-semibold text-[#442E3A] transition">
                    <span class="material-symbols-rounded text-[16px]" aria-hidden="true">open_in_new</span>
                    <span>View Contact Page</span>
                </a>
            </div>
        </section>

        <!-- 4 KPI Cards -->
        <section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <x-admin.stat-card label="Total Inquiries"
                               :value="number_format($stats['total_inquiries'])"
                               subtext="All contact form submissions"
                               tone="blue"
                               icon-name="mail"
                               :href="route('admin.website-data.index', ['tab' => 'inquiries'])" />

            <x-admin.stat-card label="New / Unread"
                               :value="number_format($stats['new_inquiries'])"
                               subtext="Waiting for travel desk response"
                               tone="amber"
                               icon-name="mark_email_unread"
                               :href="route('admin.website-data.index', ['tab' => 'inquiries', 'status' => 'new'])" />

            <x-admin.stat-card label="Resolved Inquiries"
                               :value="number_format($stats['resolved_inquiries'])"
                               subtext="Marked completed by Admin"
                               tone="emerald"
                               icon-name="task_alt"
                               :href="route('admin.website-data.index', ['tab' => 'inquiries', 'status' => 'resolved'])" />

            <x-admin.stat-card label="Active Subscribers"
                               :value="number_format($stats['active_subscribers'])"
                               subtext="Newsletter mailing list"
                               tone="indigo"
                               icon-name="group"
                               :href="route('admin.website-data.index', ['tab' => 'subscribers'])" />
        </section>

        <!-- Tabs + Filters -->
        <section class="rounded-2xl bg-white/95 border border-[#D4A574]/35 shadow-sm overflow-hidden">
            <div class="p-4 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div class="inline-flex rounded-xl bg-[#F5F0EB] p-1 border border-[#D4A574]/35 text-xs font-bold self-start">
                    <a href="{{ route('admin.website-data.index', ['tab' => 'inquiries']) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg transition {{ $tab === 'inquiries' ? 'bg-[#442E3A] text-white shadow-2xs' : 'text-[#442E3A] hover:bg-white' }}">
                        <span class="material-symbols-rounded text-[16px]" aria-hidden="true">forum</span>
                        <span>Contact Inquiries</span>
                        @if($stats['new_inquiries'] > 0)
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $tab === 'inquiries' ? 'bg-[#D4A574] text-[#442E3A]' : 'bg-[#442E3A] text-[#D4A574]' }}">{{ $stats['new_inquiries'] }}</span>
                        @endif
                    </a>
                    <a href="{{ route('admin.website-data.index', ['tab' => 'subscribers']) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg transition {{ $tab === 'subscribers' ? 'bg-[#442E3A] text-white shadow-2xs' : 'text-[#442E3A] hover:bg-white' }}">
                        <span class="material-symbols-rounded text-[16px]" aria-hidden="true">notifications_active</span>
                        <span>Newsletter Subscribers ({{ $stats['active_subscribers'] }})</span>
                    </a>
                </div>

                <form method="GET" action="{{ route('admin.website-data.index') }}" class="flex flex-wrap items-center gap-2">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @if($tab === 'inquiries')
                        <select name="status" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-[#442E3A] focus:outline-none focus:border-[#D4A574]">
                            <option value="all" @selected($status === 'all')>All Statuses</option>
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    @endif
                    <input type="search" name="search" value="{{ $search }}" placeholder="Search name, phone, email..."
                           class="w-56 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-[#442E3A] focus:outline-none focus:border-[#D4A574]">
                    <button type="submit"
                            class="px-4 py-2 rounded-xl bg-[#442E3A] hover:bg-[#D4A574] text-white hover:text-[#442E3A] border border-[#442E3A] hover:border-[#B6844E] text-xs font-bold transition">
                        Filter
                    </button>
                    @if($search !== '' || ($tab === 'inquiries' && $status !== 'all'))
                        <a href="{{ route('admin.website-data.index', ['tab' => $tab]) }}"
                           class="px-3 py-2 rounded-xl border border-slate-200 bg-white hover:border-[#D4A574] text-xs font-semibold text-[#442E3A]">
                            Reset
                        </a>
                    @endif
                </form>
            </div>

            @if($tab === 'inquiries')
                @if($inquiries->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs sm:text-sm">
                            <thead class="bg-[#FBF8F5] text-[#8B6F7E] uppercase text-[11px]">
                                <tr>
                                    <th class="px-4 py-3 text-left font-bold">Received</th>
                                    <th class="px-4 py-3 text-left font-bold">Sender</th>
                                    <th class="px-4 py-3 text-left font-bold">Route / Message</th>
                                    <th class="px-4 py-3 text-left font-bold">Status</th>
                                    <th class="px-4 py-3 text-right font-bold">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($inquiries as $inq)
                                    @php
                                        $badgeCls = match ($inq->status) {
                                            'new' => 'bg-amber-100 text-amber-900 border-amber-200',
                                            'contacted' => 'bg-sky-100 text-sky-900 border-sky-200',
                                            'resolved' => 'bg-emerald-100 text-emerald-900 border-emerald-200',
                                            default => 'bg-slate-100 text-slate-700 border-slate-200',
                                        };
                                        $waUrl = $inq->whatsappUrl();
                                    @endphp
                                    <tr class="hover:bg-[#FDF6EE]/70 transition align-top">
                                        <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                            <div class="font-semibold text-[#442E3A]">{{ $inq->created_at?->format('d M Y') }}</div>
                                            <div class="text-[11px] text-slate-400">{{ $inq->created_at?->format('h:i A') }}</div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-[#442E3A]">{{ $inq->name }}</div>
                                            <div class="text-xs text-slate-600 tabular-nums">{{ $inq->phone }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $inq->email }}</div>
                                        </td>
                                        <td class="px-4 py-3 max-w-md">
                                            @if($inq->subject)
                                                <div class="inline-block px-2 py-0.5 rounded-md bg-[#FDF6EE] border border-[#D4A574]/45 text-[11px] font-bold text-[#442E3A] mb-1">{{ $inq->subject }}</div>
                                            @endif
                                            <p class="text-xs text-slate-700 line-clamp-2">{{ $inq->message }}</p>
                                            @if($inq->admin_notes)
                                                <div class="mt-1 text-[11px] text-[#0F766E] font-medium">Note: {{ $inq->admin_notes }}</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $badgeCls }}">
                                                {{ $inq->statusLabel() }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                            @if($waUrl)
                                                <a href="{{ $waUrl }}" target="_blank" rel="noopener" title="Reply on WhatsApp"
                                                   class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 text-[11px] font-bold transition">
                                                    WhatsApp
                                                </a>
                                            @endif
                                            <button type="button"
                                                    data-inquiry="{{ json_encode($inq->only(['id','name','phone','email','subject','message','status','admin_notes'])) }}"
                                                    @click="openInquiry(JSON.parse($el.dataset.inquiry))"
                                                    class="inline-flex items-center px-2.5 py-1 rounded-lg bg-[#FDF6EE] hover:bg-[#442E3A] text-[#442E3A] hover:text-white border border-[#D4A574]/55 text-[11px] font-bold transition">
                                                Manage
                                            </button>
                                            <x-admin.confirm-dialog
                                                :action="route('admin.website-data.inquiries.destroy', $inq)"
                                                title="Delete Inquiry?"
                                                message="This removes the inquiry permanently from Public Website Data." />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($inquiries->hasPages())
                        <div class="px-5 py-3 border-t border-slate-100">{{ $inquiries->links() }}</div>
                    @endif
                @else
                    <x-admin.empty-state title="No website inquiries yet"
                                         description="Messages submitted from the public /contact form will appear here." />
                @endif
            @else
                @if($subscribers->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs sm:text-sm">
                            <thead class="bg-[#FBF8F5] text-[#8B6F7E] uppercase text-[11px]">
                                <tr>
                                    <th class="px-4 py-3 text-left font-bold">Subscribed</th>
                                    <th class="px-4 py-3 text-left font-bold">Name</th>
                                    <th class="px-4 py-3 text-left font-bold">Email</th>
                                    <th class="px-4 py-3 text-left font-bold">Phone</th>
                                    <th class="px-4 py-3 text-left font-bold">Status</th>
                                    <th class="px-4 py-3 text-right font-bold">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($subscribers as $sub)
                                    <tr class="hover:bg-[#FDF6EE]/70 transition">
                                        <td class="px-4 py-3 text-xs text-slate-600 whitespace-nowrap">{{ $sub->subscribed_at?->format('d M Y, h:i A') }}</td>
                                        <td class="px-4 py-3 font-bold text-[#442E3A]">{{ $sub->name }}</td>
                                        <td class="px-4 py-3 text-slate-700">{{ $sub->email }}</td>
                                        <td class="px-4 py-3 text-slate-600 tabular-nums">{{ $sub->phone ?: '—' }}</td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $sub->is_active ? 'bg-emerald-100 text-emerald-900 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">
                                                {{ $sub->is_active ? 'Subscribed' : 'Unsubscribed' }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-right whitespace-nowrap space-x-2">
                                            <form method="POST" action="{{ route('admin.website-data.subscribers.toggle', $sub) }}" class="inline">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg border border-[#D4A574]/55 bg-[#FDF6EE] hover:bg-[#442E3A] text-[#442E3A] hover:text-white text-[11px] font-bold transition">
                                                    {{ $sub->is_active ? 'Unsubscribe' : 'Reactivate' }}
                                                </button>
                                            </form>
                                            <x-admin.confirm-dialog
                                                :action="route('admin.website-data.subscribers.destroy', $sub)"
                                                title="Delete Subscriber?"
                                                message="This permanently removes this subscriber from the mailing list." />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($subscribers->hasPages())
                        <div class="px-5 py-3 border-t border-slate-100">{{ $subscribers->links() }}</div>
                    @endif
                @else
                    <x-admin.empty-state title="No newsletter subscribers yet"
                                         description="Visitors subscribing via the homepage newsletter form will appear here." />
                @endif
            @endif
        </section>

        <!-- Manage Inquiry Modal -->
        <x-admin.modal name="editModalOpen" title="Manage Website Inquiry">
            <form method="POST" :action="'{{ url('/admin/website-data/inquiries') }}/' + editInquiry.id" class="space-y-3">
                @csrf
                @method('PATCH')
                <div class="rounded-xl bg-[#FDF6EE] border border-[#D4A574]/45 p-3 text-xs space-y-1">
                    <div class="font-bold text-[#442E3A]" x-text="editInquiry.name + ' (' + editInquiry.subject + ')'"></div>
                    <div class="text-slate-600" x-text="editInquiry.phone + ' • ' + editInquiry.email"></div>
                    <p class="text-slate-700 pt-1 whitespace-pre-line" x-text="editInquiry.message"></p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#442E3A] mb-1">Status</label>
                    <select name="status" x-model="editInquiry.status" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm font-semibold text-[#442E3A]">
                        @foreach($statuses as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#442E3A] mb-1">Internal Follow-up Notes</label>
                    <textarea name="admin_notes" x-model="editInquiry.admin_notes" rows="3" placeholder="e.g. Called customer, shared fare details..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="editModalOpen = false" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600">Cancel</button>
                    <button type="submit" class="px-4 py-2 rounded-xl bg-[#442E3A] hover:bg-[#D4A574] text-white hover:text-[#442E3A] border border-[#442E3A] hover:border-[#B6844E] text-xs font-bold transition">Save Update</button>
                </div>
            </form>
        </x-admin.modal>
    </div>
@endsection
