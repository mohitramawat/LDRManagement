<?php

namespace App\Http\Controllers;

use App\Models\NewsletterSubscriber;
use App\Models\PublicInquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PublicWebsiteController extends Controller
{
    public function storeInquiry(Request $request): RedirectResponse
    {
        // Silent honeypot trap for automated spam bots
        if ($request->filled('website')) {
            return redirect()
                ->route('contact')
                ->with('contact_status', 'Thank you! Your inquiry has been received. Our travel desk will contact you shortly.');
        }

        $validated = $request->validateWithBag('contact', [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:150'],
            'subject' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        PublicInquiry::create([
            'name' => trim($validated['name']),
            'phone' => trim($validated['phone']),
            'email' => strtolower(trim($validated['email'])),
            'subject' => isset($validated['subject']) && trim($validated['subject']) !== ''
                ? trim($validated['subject'])
                : null,
            'message' => trim($validated['message']),
            'status' => PublicInquiry::STATUS_NEW,
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->route('contact')
            ->with('contact_status', 'Thank you! Your inquiry has been received. Our travel desk will contact you shortly.');
    }

    public function storeNewsletter(Request $request): RedirectResponse
    {
        // Silent honeypot trap for automated spam bots
        if ($request->filled('website')) {
            return redirect()
                ->to(route('home').'#newsletter')
                ->with('newsletter_status', 'Thank you for subscribing to Shri L.D. Ramawat Travels updates!');
        }

        $validated = $request->validateWithBag('newsletter', [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'terms' => ['accepted'],
        ]);

        $email = strtolower(trim($validated['email']));
        $existing = NewsletterSubscriber::query()->where('email', $email)->first();

        if ($existing) {
            if ($existing->is_active) {
                return redirect()
                    ->to(route('home').'#newsletter')
                    ->with('newsletter_status', 'You are already subscribed to Shri L.D. Ramawat Travels updates!');
            }

            $existing->update([
                'name' => trim($validated['name']),
                'phone' => isset($validated['phone']) && trim($validated['phone']) !== ''
                    ? trim($validated['phone'])
                    : $existing->phone,
                'is_active' => true,
                'subscribed_at' => now(),
                'ip_address' => $request->ip(),
            ]);

            return redirect()
                ->to(route('home').'#newsletter')
                ->with('newsletter_status', 'Welcome back! Your subscription has been reactivated.');
        }

        NewsletterSubscriber::create([
            'name' => trim($validated['name']),
            'email' => $email,
            'phone' => isset($validated['phone']) && trim($validated['phone']) !== ''
                ? trim($validated['phone'])
                : null,
            'is_active' => true,
            'subscribed_at' => now(),
            'ip_address' => $request->ip(),
        ]);

        return redirect()
            ->to(route('home').'#newsletter')
            ->with('newsletter_status', 'Thank you for subscribing! You will now receive route updates and exclusive offers.');
    }
}
