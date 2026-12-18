<?php

namespace Tests\Feature\Security;

use App\Models\Tenant;
use App\Support\Tenancy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Feature\Currency\BillingTestCase;

/**
 * The sign-in pages (one layout, public/css/auth.css): the brand of each address, the input hints for password managers and the phone,
 * the links that must not be there (no feature behind them), no company names in the sample panel, and the same wording for a wrong
 * email and a wrong password.
 */
class SignInPagesTest extends BillingTestCase
{
    use RefreshDatabase;

    private Tenant $co;

    protected function setUp(): void
    {
        parent::setUp();
        $this->co = $this->makeTenant(slug: 'skyline');
        $this->co->update(['primary_color' => '#0E14B9']);
    }

    /** @return array<string, string> page name => url */
    private function pages(): array
    {
        return [
            'platform' => Tenancy::rootUrl() . '/admin/login',
            'central'  => Tenancy::rootUrl() . '/login',
            'company'  => $this->onHost($this->co, '/login'),
            'field'    => $this->onHost($this->co, '/login/technician'),
            'client'   => $this->onHost($this->co, '/client/sign-in'),
        ];
    }

    #[Test]
    public function every_page_uses_the_one_stylesheet_and_self_hosted_fonts(): void
    {
        foreach ($this->pages() as $name => $url) {
            $res = $this->get($url)->assertOk();
            $res->assertSee('css/auth.css', false)->assertSee('js/auth.js', false);
            $res->assertDontSee('fonts.googleapis.com', false);
        }
    }

    #[Test]
    public function password_pages_tell_the_browser_which_field_is_which(): void
    {
        foreach (['platform', 'central', 'company', 'field'] as $name) {
            $this->get($this->pages()[$name])->assertOk()
                ->assertSee('autocomplete="username"', false)
                ->assertSee('autocomplete="current-password"', false);
        }

        $this->withViewErrors([])->view('auth.change-password')
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('autocomplete="new-password"', false);
    }

    #[Test]
    public function the_code_page_has_six_numeric_one_time_code_boxes(): void
    {
        $html = (string) $this->withViewErrors([])->view('auth.two-factor-challenge', ['verifyRoute' => 'platform.two-factor.verify']);

        $this->assertSame(6, substr_count($html, 'autocomplete="one-time-code" pattern="[0-9]*"'));
        $this->assertSame(6, substr_count($html, 'data-au-digit'));
        $this->assertStringContainsString('inputmode="numeric"', $html);
        $this->assertStringContainsString('name="code"', $html);
    }

    #[Test]
    public function there_are_no_links_for_features_that_do_not_exist(): void
    {
        foreach ($this->pages() as $name => $url) {
            $this->get($url)->assertOk()
                ->assertDontSee('passkey', false)->assertDontSee('Need help', false)->assertDontSee('Privacy', false)
                ->assertDontSee('Terms', false)->assertDontSee('Forgot', false);
        }
    }

    #[Test]
    public function the_platform_page_has_the_aiywah_brand_and_the_company_page_has_the_company_brand(): void
    {
        $platform = $this->get($this->pages()['platform'])->assertOk();
        $platform->assertSee('aria-label="aiywah"', false)->assertDontSee('Powered by', false)->assertDontSee('SKYLINE Ltd', false);
        $platform->assertDontSee('--brand:', false);

        $company = $this->get($this->pages()['company'])->assertOk();
        $company->assertSee('SKYLINE Ltd')->assertSee('Powered by', false)->assertSee('--brand:#0E14B9', false);
    }

    #[Test]
    public function the_sample_panel_names_no_company_and_uses_the_company_labels(): void
    {
        foreach ($this->pages() as $name => $url) {
            $this->get($url)->assertOk()
                ->assertSee('AC service', false)->assertSee('Chiller check', false)
                ->assertDontSee('Metro Foods', false)->assertDontSee('Skyline Technologies', false);
        }
    }

    #[Test]
    public function a_wrong_email_and_a_wrong_password_get_the_same_answer(): void
    {
        $this->makeUser($this->co, 'company_admin', 'owner@skyline.test');
        $url = $this->pages()['company'];

        $unknown = $this->from($url)->post($url, ['identifier' => 'nobody@skyline.test', 'password' => 'wrong-password-1']);
        $unknownMsg = session('errors')?->first('identifier');
        $wrong = $this->from($url)->post($url, ['identifier' => 'owner@skyline.test', 'password' => 'wrong-password-2']);
        $wrongMsg = session('errors')?->first('identifier');

        $this->assertSame('Email, phone or password is incorrect.', $unknownMsg);
        $this->assertSame($unknownMsg, $wrongMsg);
        $this->assertSame($unknown->headers->get('Location'), $wrong->headers->get('Location'));

        $this->get($url)->assertSee('Email, phone or password is incorrect.');
    }

    #[Test]
    public function too_many_attempts_shows_the_throttle_message(): void
    {
        $url = $this->pages()['company'];
        for ($i = 0; $i < 20; $i++) {
            \Illuminate\Support\Facades\RateLimiter::hit('login-ip:127.0.0.1', 900);
        }

        $this->from($url)->post($url, ['identifier' => 'nobody@skyline.test', 'password' => 'whatever-1']);
        $this->assertStringStartsWith('Too many attempts. Try again in', (string) session('errors')?->first('identifier'));
        $this->get($url)->assertSee('Too many attempts. Try again in', false);
    }

    #[Test]
    public function turned_off_is_shown_only_after_the_password_is_right(): void
    {
        $user = $this->makeUser($this->co, 'company_admin', 'off@skyline.test');
        $user->forceFill(['deactivated_at' => now()])->save();
        $url = $this->pages()['company'];

        $this->from($url)->post($url, ['identifier' => 'off@skyline.test', 'password' => 'wrong-password-3']);
        $this->assertSame('Email, phone or password is incorrect.', session('errors')?->first('identifier'));

        $this->from($url)->post($url, ['identifier' => 'off@skyline.test', 'password' => 'password']);
        $this->assertSame('This account is turned off. Contact your administrator.', session('errors')?->first('identifier'));
        $this->get($url)->assertSee('This account is turned off. Contact your administrator.', false);
    }

    #[Test]
    public function the_company_page_links_to_its_client_sign_in(): void
    {
        $this->get($this->pages()['company'])->assertSee('Client?', false)->assertSee('Sign in here', false)
            ->assertSee($this->pages()['client'], false);
    }

    #[Test]
    public function a_company_with_a_branding_font_loads_it_and_the_others_use_the_self_hosted_fonts(): void
    {
        $this->get($this->pages()['company'])->assertDontSee('fonts.googleapis.com', false);

        \App\Models\BrandFont::firstOrCreate(['key' => 'inter'], ['name' => 'Inter', 'body_family' => "'Inter'", 'display_family' => "'Inter'", 'google_param' => 'Inter:wght@400;500;600;700;800']);
        $this->co->update(['font_key' => 'inter']);

        $this->get($this->pages()['company'])->assertSee('fonts.googleapis.com/css2?family=Inter', false)->assertSee("--au-body:'Inter'", false);
        Tenant::setCurrent(null);   // the company stays set between two requests of one test; a real request starts clean
        $this->get($this->pages()['platform'])->assertDontSee('fonts.googleapis.com', false);
    }

    #[Test]
    public function the_stylesheet_and_script_carry_a_version_from_the_file_time(): void
    {
        $html = $this->get($this->pages()['platform'])->getContent();

        $this->assertMatchesRegularExpression('#css/auth\.css\?v=' . filemtime(public_path('css/auth.css')) . '"#', $html);
        $this->assertMatchesRegularExpression('#js/auth\.js\?v=' . filemtime(public_path('js/auth.js')) . '"#', $html);
    }
}
