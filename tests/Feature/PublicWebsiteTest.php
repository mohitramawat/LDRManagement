<?php

namespace Tests\Feature;

use App\Models\NewsletterSubscriber;
use App\Models\PublicInquiry;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicWebsiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_loads_with_existing_branding_and_assets(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Shri L.D. Ramawat Travels');
        $response->assertSee('favicon.png', false);
        $response->assertSee('sldr-logo-web.png', false);
        $response->assertSee('Surat ⇄ Jaipur');
        $response->assertSee('assets/css/styles.css');
        $response->assertSee('assets/js/script.js');
        $response->assertSee('Screenshot 2025-10-30 173827.jpg', false);
        $response->assertSee(route('login'), false);
        $response->assertSee(route('newsletter.store'), false);

        // Commented-out future sections and dead placeholder links must not render
        $response->assertDontSee('id="booking"', false);
        $response->assertDontSee('id="destinations"', false);
        $response->assertDontSee('Top <span class="text-travel-cyan">DESTINATION</span>', false);
        $response->assertDontSee('href="#"', false);
    }

    public function test_about_page_loads_with_founder_and_legacy_content(): void
    {
        $response = $this->get(route('about'));

        $response->assertOk();
        $response->assertSee('Late. Lal Das Ramawat');
        $response->assertSee('1962');
        $response->assertSee('Safety First');
        $response->assertDontSee('href="#"', false);
    }

    public function test_contact_page_loads_and_submits_inquiry_into_database(): void
    {
        $this->get(route('contact', ['subject' => 'Surat to Jaipur']))
            ->assertOk()
            ->assertSee('+91 98765 43210')
            ->assertSee('info@ldramawat.com')
            ->assertSee('Send Message')
            ->assertSee('Surat to Jaipur')
            ->assertSee(route('contact.store'), false)
            ->assertDontSee('href="#"', false);

        // Validation failure
        $this->post(route('contact.store'), ['name' => ''])
            ->assertSessionHasErrors(['name', 'phone', 'email', 'message'], errorBag: 'contact');

        // Honeypot spam trap does not insert row
        $this->post(route('contact.store'), [
            'website' => 'https://spam.example',
            'name' => 'Bot',
            'phone' => '9999999999',
            'email' => 'bot@spam.example',
            'message' => 'Spam message',
        ])->assertRedirect(route('contact'));
        $this->assertDatabaseCount('public_inquiries', 0);

        // Valid submission
        $this->post(route('contact.store'), [
            'name' => 'Ramesh Sharma',
            'phone' => '9876543210',
            'email' => 'Ramesh@Example.COM',
            'subject' => 'Surat to Jaipur',
            'message' => 'Need 2 sleeper seats for Friday night.',
        ])->assertRedirect(route('contact'))->assertSessionHas('contact_status');

        $this->assertDatabaseHas('public_inquiries', [
            'name' => 'Ramesh Sharma',
            'email' => 'ramesh@example.com',
            'subject' => 'Surat to Jaipur',
            'status' => 'new',
        ]);
    }

    public function test_newsletter_subscription_saves_and_handles_duplicates(): void
    {
        $this->post(route('newsletter.store'), [
            'name' => 'Kavita Joshi',
            'email' => 'Kavita@Example.com',
            'phone' => '9829012345',
            'terms' => '1',
        ])->assertRedirect(route('home').'#newsletter')
            ->assertSessionHas('newsletter_status');

        $this->assertDatabaseHas('newsletter_subscribers', [
            'name' => 'Kavita Joshi',
            'email' => 'kavita@example.com',
            'is_active' => true,
        ]);

        // Duplicate submission stays idempotent
        $this->post(route('newsletter.store'), [
            'name' => 'Kavita Joshi',
            'email' => 'kavita@example.com',
            'terms' => '1',
        ])->assertRedirect(route('home').'#newsletter')
            ->assertSessionHas('newsletter_status');

        $this->assertDatabaseCount('newsletter_subscribers', 1);
    }

    public function test_admin_website_data_screen_manages_inquiries_and_subscribers(): void
    {
        $this->seed(RoleSeeder::class);

        $inquiry = PublicInquiry::create([
            'name' => 'Suresh Patel',
            'phone' => '9811122233',
            'email' => 'suresh@example.com',
            'subject' => 'Barmer to Bangalore',
            'message' => 'Looking for sleeper availability.',
            'status' => 'new',
        ]);

        $subscriber = NewsletterSubscriber::create([
            'name' => 'Anita Jain',
            'email' => 'anita@example.com',
            'phone' => '9822233344',
            'is_active' => true,
        ]);

        // Guest & non-Admin denied
        $this->get(route('admin.website-data.index'))->assertRedirect(route('login'));
        $regularUser = User::factory()->create();
        $this->actingAs($regularUser)->get(route('admin.website-data.index'))->assertForbidden();

        // Admin access & management
        $admin = User::factory()->create();
        $admin->assignRole('Admin');
        $this->actingAs($admin);

        $this->get(route('admin.website-data.index'))
            ->assertOk()
            ->assertSee('Public Website Data')
            ->assertSee('Suresh Patel')
            ->assertSee('Barmer to Bangalore');

        $this->patch(route('admin.website-data.inquiries.update', $inquiry), [
            'status' => 'resolved',
            'admin_notes' => 'Shared schedule on WhatsApp.',
        ])->assertRedirect(route('admin.website-data.index', ['tab' => 'inquiries']));

        $this->assertDatabaseHas('public_inquiries', [
            'id' => $inquiry->id,
            'status' => 'resolved',
            'admin_notes' => 'Shared schedule on WhatsApp.',
        ]);

        $this->get(route('admin.website-data.index', ['tab' => 'subscribers']))
            ->assertOk()
            ->assertSee('anita@example.com');

        $this->patch(route('admin.website-data.subscribers.toggle', $subscriber))
            ->assertRedirect(route('admin.website-data.index', ['tab' => 'subscribers']));
        $this->assertFalse($subscriber->fresh()->is_active);

        $csv = $this->get(route('admin.website-data.subscribers.export'));
        $csv->assertOk();
        $this->assertStringContainsString('anita@example.com', $csv->streamedContent());

        $this->delete(route('admin.website-data.inquiries.destroy', $inquiry))
            ->assertRedirect(route('admin.website-data.index', ['tab' => 'inquiries']));
        $this->delete(route('admin.website-data.subscribers.destroy', $subscriber))
            ->assertRedirect(route('admin.website-data.index', ['tab' => 'subscribers']));

        $this->assertDatabaseCount('public_inquiries', 0);
        $this->assertDatabaseCount('newsletter_subscribers', 0);
    }

    public function test_migrated_static_assets_exist_in_public_directory(): void
    {
        $expectedFiles = [
            'assets/css/styles.css',
            'assets/js/script.js',
            'assets/js/packages.js',
            'assets/images/Screenshot 2025-10-30 173827.jpg',
            'assets/images/Screenshot 2025-10-30 174305.jpg',
            'assets/images/Screenshot 2025-10-30 174327.jpg',
            'assets/images/Screenshot 2025-10-30 174348.jpg',
            'assets/images/Screenshot 2025-10-30 174409.jpg',
            'assets/images/Screenshot 2025-10-30 180245.png',
            'assets/images/SLDRLogo.png',
            'assets/images/sldr-logo-web.png',
            'favicon.png',
            'favicon.ico',
            'apple-touch-icon.png',
        ];

        foreach ($expectedFiles as $relativePath) {
            $this->assertFileExists(public_path($relativePath));
        }

        // Ensure legacy static JS never hijacks form submissions with browser alert()
        $scriptJs = file_get_contents(public_path('assets/js/script.js'));
        $this->assertIsString($scriptJs);
        $this->assertStringNotContainsString('alert(', $scriptJs);
        $this->assertStringNotContainsString("addEventListener('submit'", $scriptJs);

        // Ensure SweetAlert2 confirmation is wired on public contact redirect
        $this->followingRedirects()
            ->post(route('contact.store'), [
                'name' => 'SweetAlert Check',
                'phone' => '9876543210',
                'email' => 'swal@example.com',
                'message' => 'Testing SweetAlert confirmation popup.',
            ])
            ->assertOk()
            ->assertSee('sweetalert2', false)
            ->assertSee('Inquiry Received!');
    }
}
