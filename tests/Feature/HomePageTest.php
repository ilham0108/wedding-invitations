<?php

namespace Tests\Feature;

use App\Models\InvitationTemplate;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_renders_hero(): void
    {
        $this->get('/')
            ->assertOk()
            // Default hero copy from config/site-content.php (the admin CMS can change it).
            ->assertSee('Kabar bahagia kalian, dalam satu undangan pernikahan')
            ->assertSee(route('register'));
    }

    public function test_landing_page_renders_plans_and_features(): void
    {
        Plan::factory()->features(['max_guests' => 300, 'remove_branding' => true])->create(['name' => 'Basic', 'is_highlighted' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Basic')
            ->assertSee('Konfirmasi kehadiran')
            ->assertSee('Fitur untuk sebelum, saat, dan sesudah')
            ->assertSee('Plan comparison');
    }

    public function test_unbuilt_plan_features_are_labelled_coming_soon(): void
    {
        Plan::factory()->features(['custom_domain' => true])->create(['name' => 'Business']);

        $this->get('/')->assertOk()->assertSee('Custom domain')->assertSee('Coming soon');
    }

    public function test_built_plan_features_are_not_labelled_coming_soon(): void
    {
        Plan::factory()->features(['analytics' => true])->create(['name' => 'Business']);

        $this->get('/')->assertOk()->assertSee('Analytics')->assertDontSee('Coming soon');
    }

    public function test_the_live_demo_embeds_a_published_template_and_hides_without_one(): void
    {
        $this->get('/')->assertOk()->assertDontSee('id="demo"', false)->assertDontSee('#demo', false);

        $template = InvitationTemplate::factory()->create(['name' => 'Taman Pagi']);
        $draft = InvitationTemplate::factory()->draft()->create(['name' => 'Rahasia']);

        $this->get('/')
            ->assertOk()
            ->assertSee('id="demo"', false)
            ->assertSee(route('templates.preview', ['template' => $template, 'embed' => 1]), false)
            ->assertSee('Contoh undangan digital yang bisa Anda')
            ->assertDontSee('Rahasia');

        // The embedded page drops the preview bar; drafts stay hidden from guests either way.
        $this->get(route('templates.preview', ['template' => $template, 'embed' => 1]))
            ->assertOk()
            ->assertDontSee('inv-preview-bar', false);
        $this->get(route('templates.preview', $template))->assertSee('inv-preview-bar', false);
        $this->get(route('templates.preview', ['template' => $draft, 'embed' => 1]))->assertNotFound();
    }
}
