<?php

namespace Tests\Feature;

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
        $response->assertSee('Surat To Jaipur');
        $response->assertSee('assets/css/styles.css');
        $response->assertSee('assets/js/script.js');
        $response->assertSee('Screenshot 2025-10-30 173827.jpg', false);
        $response->assertSee(route('login'), false);
    }

    public function test_about_page_loads_with_founder_and_legacy_content(): void
    {
        $response = $this->get(route('about'));

        $response->assertOk();
        $response->assertSee('Late. Lal Das Ramawat');
        $response->assertSee('1962');
        $response->assertSee('Safety First');
    }

    public function test_contact_page_loads_with_verified_contact_details(): void
    {
        $response = $this->get(route('contact'));

        $response->assertOk();
        $response->assertSee('+91 98765 43210');
        $response->assertSee('info@ldramawat.com');
        $response->assertSee('Send Message');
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
            'apple-touch-icon.png',
        ];

        foreach ($expectedFiles as $relativePath) {
            $this->assertFileExists(public_path($relativePath));
        }
    }
}
