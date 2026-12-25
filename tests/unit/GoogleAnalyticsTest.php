<?php

use App\Libraries\AnjanaCms;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class GoogleAnalyticsTest extends CIUnitTestCase
{
    private string|false $origEnv = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->origEnv = getenv('GA_MEASUREMENT_ID');
    }

    protected function tearDown(): void
    {
        if ($this->origEnv === false) {
            putenv('GA_MEASUREMENT_ID');
            unset($_ENV['GA_MEASUREMENT_ID'], $_SERVER['GA_MEASUREMENT_ID']);
        } else {
            putenv('GA_MEASUREMENT_ID=' . $this->origEnv);
            $_ENV['GA_MEASUREMENT_ID'] = $this->origEnv;
        }
        parent::tearDown();
    }

    public function testNormalizeGoogleTagIdAcceptsGtmAndGa4AndRejectsUnsafeInput(): void
    {
        $this->assertSame('GTM-M5WPM9JV', AnjanaCms::normalizeGoogleTagId(' gtm-m5wpm9jv '));
        $this->assertSame('G-ABC123XYZ9', AnjanaCms::normalizeGoogleTagId('G-ABC123XYZ9'));
        $this->assertSame('', AnjanaCms::normalizeGoogleTagId(''));
        $this->assertSame('', AnjanaCms::normalizeGoogleTagId('off'));
        $this->assertSame('', AnjanaCms::normalizeGoogleTagId('<script>alert(1)</script>'));
        $this->assertSame('', AnjanaCms::normalizeGoogleTagId('GTM-123"><script>'));
    }

    public function testGoogleAnalyticsPartialRendersConfiguredGtmSnippet(): void
    {
        putenv('GA_MEASUREMENT_ID=GTM-M5WPM9JV');
        $_ENV['GA_MEASUREMENT_ID'] = 'GTM-M5WPM9JV';

        $html = view('partials/google_analytics');
        $this->assertStringContainsString('https://www.googletagmanager.com/gtm.js?id=GTM-M5WPM9JV', $html);
        $this->assertStringContainsString('window.dataLayer = window.dataLayer || [];', $html);
        $this->assertStringContainsString("gtag('js', new Date());", $html);

        putenv('GA_MEASUREMENT_ID=off');
        $_ENV['GA_MEASUREMENT_ID'] = 'off';
        $offHtml = view('partials/google_analytics');
        $this->assertStringNotContainsString('googletagmanager.com', $offHtml);
        $this->assertStringNotContainsString('gtag(', $offHtml);
    }
}
