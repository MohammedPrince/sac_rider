<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sitemap_lists_the_public_pages_in_both_languages_and_never_the_admin_panel(): void
    {
        config(['app.url' => 'https://sac-app.com']);
        // As in production (AppServiceProvider::forceRootUrl).
        \Illuminate\Support\Facades\URL::forceRootUrl('https://sac-app.com');
        \Illuminate\Support\Facades\URL::forceScheme('https');

        $response = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringStartsWith('application/xml', $response->headers->get('Content-Type'));

        $xml = $response->getContent();
        $doc = simplexml_load_string($xml);
        $this->assertNotFalse($doc, 'valid XML');

        $doc->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $doc->registerXPathNamespace('x', 'http://www.w3.org/1999/xhtml');
        $locs = array_map('strval', $doc->xpath('//s:url/s:loc'));
        $this->assertSame([
            'https://sac-app.com/?lang=en', 'https://sac-app.com/?lang=ar',
            'https://sac-app.com/guide?lang=en', 'https://sac-app.com/guide?lang=ar',
            'https://sac-app.com/privacy?lang=en', 'https://sac-app.com/privacy?lang=ar',
            'https://sac-app.com/terms?lang=en', 'https://sac-app.com/terms?lang=ar',
        ], $locs);
        $this->assertCount(24, $doc->xpath('//x:link[@rel="alternate"]'));

        $this->assertStringNotContainsString('admin', $xml);
        $this->assertStringNotContainsString('Repositories', $xml);

        // The landing page names the same addresses.
        $this->get('/?lang=ar')
            ->assertSee('<link rel="canonical" href="https://sac-app.com/?lang=ar">', false)
            ->assertSee('hreflang="x-default" href="https://sac-app.com/"', false);
    }

    public function test_the_landing_page_has_a_full_link_preview(): void
    {
        \Illuminate\Support\Facades\URL::forceRootUrl('https://sac-app.com');
        \Illuminate\Support\Facades\URL::forceScheme('https');

        $html = $this->get('/?lang=en')->assertOk()->getContent();

        foreach ([
            'og:type' => 'website',
            'og:url' => 'https://sac-app.com/?lang=en',
            'og:image' => 'https://sac-app.com/assets/site/images/og-image.jpg',
            'og:image:width' => '1200',
            'og:image:height' => '630',
        ] as $property => $content) {
            $this->assertStringContainsString("<meta property=\"{$property}\" content=\"{$content}\">", $html);
        }
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);

        [$width, $height] = getimagesize(public_path('assets/site/images/og-image.jpg'));
        $this->assertSame([1200, 630], [$width, $height]);
        $this->assertLessThan(300 * 1024, filesize(public_path('assets/site/images/og-image.jpg')), 'WhatsApp skips big images');
    }

    public function test_robots_txt_points_to_the_sitemap_and_does_not_name_the_admin_panel(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        $this->assertStringContainsString('Sitemap: https://sac-app.com/sitemap.xml', $robots);
        $this->assertStringNotContainsString('admin', $robots);
    }
}
