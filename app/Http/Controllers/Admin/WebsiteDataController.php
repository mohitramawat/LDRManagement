<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsletterSubscriber;
use App\Models\PublicInquiry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebsiteDataController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', PublicInquiry::class);

        $tab = $request->input('tab', 'inquiries');
        if (! in_array($tab, ['inquiries', 'subscribers'], true)) {
            $tab = 'inquiries';
        }

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');

        $inquiryQuery = PublicInquiry::query()->latest('created_at')->latest('id');
        if ($status !== 'all' && array_key_exists($status, PublicInquiry::STATUSES)) {
            $inquiryQuery->where('status', $status);
        }
        if ($tab === 'inquiries' && $search !== '') {
            $inquiryQuery->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%");
            });
        }

        $subscriberQuery = NewsletterSubscriber::query()->latest('subscribed_at')->latest('id');
        if ($tab === 'subscribers' && $search !== '') {
            $subscriberQuery->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return view('admin.website-data.index', [
            'tab' => $tab,
            'search' => $search,
            'status' => $status,
            'statuses' => PublicInquiry::STATUSES,
            'inquiries' => $inquiryQuery->paginate(20, ['*'], 'inquiries_page')->withQueryString(),
            'subscribers' => $subscriberQuery->paginate(25, ['*'], 'subscribers_page')->withQueryString(),
            'stats' => [
                'total_inquiries' => PublicInquiry::query()->count(),
                'new_inquiries' => PublicInquiry::query()->where('status', PublicInquiry::STATUS_NEW)->count(),
                'resolved_inquiries' => PublicInquiry::query()->where('status', PublicInquiry::STATUS_RESOLVED)->count(),
                'active_subscribers' => NewsletterSubscriber::query()->where('is_active', true)->count(),
            ],
        ]);
    }

    public function updateInquiry(Request $request, PublicInquiry $inquiry): RedirectResponse
    {
        $this->authorize('update', $inquiry);

        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(array_keys(PublicInquiry::STATUSES))],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $inquiry->update([
            'status' => $validated['status'],
            'admin_notes' => isset($validated['admin_notes']) && trim($validated['admin_notes']) !== ''
                ? trim($validated['admin_notes'])
                : null,
        ]);

        return redirect()
            ->route('admin.website-data.index', ['tab' => 'inquiries'])
            ->with('status', "Inquiry from {$inquiry->name} updated.");
    }

    public function destroyInquiry(PublicInquiry $inquiry): RedirectResponse
    {
        $this->authorize('delete', $inquiry);

        $inquiry->delete();

        return redirect()
            ->route('admin.website-data.index', ['tab' => 'inquiries'])
            ->with('status', 'Inquiry deleted.');
    }

    public function toggleSubscriber(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $this->authorize('update', $subscriber);

        $subscriber->update(['is_active' => ! $subscriber->is_active]);

        return redirect()
            ->route('admin.website-data.index', ['tab' => 'subscribers'])
            ->with('status', $subscriber->is_active
                ? "Subscriber {$subscriber->email} reactivated."
                : "Subscriber {$subscriber->email} marked unsubscribed.");
    }

    public function destroySubscriber(NewsletterSubscriber $subscriber): RedirectResponse
    {
        $this->authorize('delete', $subscriber);

        $subscriber->delete();

        return redirect()
            ->route('admin.website-data.index', ['tab' => 'subscribers'])
            ->with('status', 'Subscriber deleted.');
    }

    public function exportSubscribersCsv(): StreamedResponse
    {
        $this->authorize('viewAny', NewsletterSubscriber::class);

        $filename = 'sldr-newsletter-subscribers-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Name', 'Email', 'Phone', 'Status', 'Subscribed At']);

            NewsletterSubscriber::query()
                ->orderByDesc('subscribed_at')
                ->chunk(200, function ($rows) use ($handle): void {
                    foreach ($rows as $row) {
                        fputcsv($handle, [
                            $this->csvSafe((string) $row->name),
                            $this->csvSafe((string) $row->email),
                            $this->csvSafe((string) ($row->phone ?? '')),
                            $row->is_active ? 'Subscribed' : 'Unsubscribed',
                            $row->subscribed_at?->format('Y-m-d H:i:s') ?? '',
                        ]);
                    }
                });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Mitigate CSV formula injection in spreadsheet software (OWASP).
     */
    private function csvSafe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
