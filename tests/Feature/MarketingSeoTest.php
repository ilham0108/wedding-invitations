<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Plan;
use App\Models\User;
use App\Services\SiteContentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_home_page_has_search_and_link_preview_tags(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<title>Undangan Pernikahan Digital, Kirim via WhatsApp · '.config('app.name').'</title>', false)
            ->assertSee('<link rel="canonical" href="'.route('home').'">', false)
            ->assertSee('<meta property="og:title" content="Undangan Pernikahan Digital, Kirim via WhatsApp · '.config('app.name').'">', false)
            ->assertSee('<meta name="twitter:card" content="summary">', false)
            ->assertSee('Gratis untuk 50 tamu.', false);
    }

    public function test_structured_data_lists_real_plans_and_the_visible_faq(): void
    {
        Plan::factory()->create(['name' => 'Premium']);

        $html = $this->get('/')->assertOk()->getContent();
        preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $match);
        $graph = collect(json_decode($match[1], true, flags: JSON_THROW_ON_ERROR)['@graph'])->keyBy('@type');

        $this->assertSame(['Organization', 'WebSite', 'SoftwareApplication', 'FAQPage'], $graph->keys()->all());
        $this->assertStringStartsWith('Premium', $graph['SoftwareApplication']['offers'][0]['name']);
        $this->assertSame('IDR', $graph['SoftwareApplication']['offers'][0]['priceCurrency']);
        $this->assertSame('Apakah tamu perlu memasang aplikasi untuk membuka undangan?', $graph['FAQPage']['mainEntity'][0]['name']);
        $this->assertArrayNotHasKey('aggregateRating', $graph['SoftwareApplication']);
    }

    public function test_cms_text_cannot_break_out_of_the_structured_data(): void
    {
        app(SiteContentService::class)->save('faq', ['items' => [['question' => '</script><script>alert(1)</script>', 'answer' => 'x']]], User::factory()->superAdmin()->create());

        $this->get('/')->assertOk()->assertDontSee('</script><script>alert(1)', false);
    }

    public function test_the_sitemap_lists_the_home_and_published_pages_only(): void
    {
        $published = Page::factory()->create(['title' => 'Syarat Layanan']);
        $draft = Page::factory()->draft()->create(['title' => 'Rahasia']);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<loc>'.route('home').'</loc>', false)
            ->assertSee(route('pages.show', $published), false)
            ->assertDontSee(route('pages.show', $draft), false);
    }

    public function test_robots_points_at_this_environments_sitemap(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Sitemap: '.route('sitemap'))
            ->assertSee('Disallow: /admin');
    }
}
