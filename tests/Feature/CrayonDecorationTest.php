<?php

namespace Tests\Feature;

use App\Livewire\TemplateBuilder;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\Ornaments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Decoration "crayon": ornaments and lines (or everything) drawn as if in crayon, through SVG filters on the page.
 */
class CrayonDecorationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_page_carries_the_choice_and_its_filters_in_every_design(): void
    {
        foreach (['classic', 'mocha-glass', 'botanical-cream'] as $design) {
            $html = $this->page(['crayon' => 'all'], $design);

            $this->assertStringContainsString('data-inv-crayon="all"', $html, $design);
            $this->assertStringContainsString('<filter id="inv-crayon"', $html, $design);
            $this->assertStringContainsString('<filter id="inv-crayon-soft"', $html, $design);
        }
    }

    public function test_it_is_off_by_default_and_unknown_values_fall_back(): void
    {
        $this->assertStringContainsString('data-inv-crayon="none"', $this->page([]));
        $this->assertStringContainsString('data-inv-crayon="none"', $this->page(['crayon' => 'glitter']));
        $this->assertStringContainsString('data-inv-crayon="ornaments"', $this->page(['crayon' => 'ornaments']));
    }

    public function test_the_builder_sets_it_in_place_and_saves_it(): void
    {
        $template = $this->template([]);

        Livewire::actingAs(User::factory()->superAdmin()->create())
            ->test(TemplateBuilder::class, ['template' => $template])
            ->set('panel', 'theme')
            ->assertSee(__('Crayon strokes'))
            ->call('setDecoration', 'crayon', 'ornaments')
            ->assertSet('decoration.crayon', 'ornaments')
            ->assertDispatched('template-preview-patch', fn (string $event, array $params): bool => ($params['patch']['attributes']['data-inv-crayon'] ?? null) === 'ornaments')
            ->call('setDecoration', 'crayon', 'glitter')
            ->assertSet('decoration.crayon', 'ornaments')
            ->call('save');

        $this->assertSame('ornaments', $template->fresh()->decoration['crayon']);
    }

    public function test_ornaments_wider_than_their_section_are_marked_so_the_crayon_skips_them(): void
    {
        $ornaments = app(Ornaments::class);
        $base = ['enter' => 'none', 'motion' => 'none', 'flip' => false, 'flip_y' => false];

        $this->assertStringContainsString('inv-ornament--wide', $ornaments->classes([...$base, 'width' => 150]));
        $this->assertStringNotContainsString('inv-ornament--wide', $ornaments->classes([...$base, 'width' => 100]));
    }

    /**
     * @param  array<string, string>  $decoration
     */
    private function page(array $decoration, string $design = 'classic'): string
    {
        return $this->get(route('templates.preview', $this->template($decoration, $design)))->assertOk()->getContent();
    }

    /**
     * @param  array<string, string>  $decoration
     */
    private function template(array $decoration, string $design = 'classic'): InvitationTemplate
    {
        return InvitationTemplate::factory()->create([
            'design' => $design,
            'decoration' => $decoration,
            'schema' => ['sections' => ['cover', 'greeting', 'closing']],
        ]);
    }
}
