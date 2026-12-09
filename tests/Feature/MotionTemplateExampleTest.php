<?php

namespace Tests\Feature;

use App\Enums\IllustrationCategory;
use App\Enums\TemplateStatus;
use App\Models\Illustration;
use App\Models\User;
use App\Services\Template\TemplatePackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/**
 * docs/contoh-template-3d is the example package of docs/template-3d-motion.md: zipped as it is, it must import.
 */
class MotionTemplateExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_example_package_imports_with_its_motion(): void
    {
        Storage::fake('public');

        $template = app(TemplatePackage::class)->import($this->zipExample(), User::factory()->superAdmin()->create());

        $this->assertSame(TemplateStatus::Draft, $template->status);
        $this->assertSame('cards', $template->decoration['section_layout']);
        $this->assertSame('doors', $template->decoration['opening']);

        // The frame and the divider became library entries; the ornaments point at the imported copies.
        $frame = Illustration::query()->where('ulid', $template->decoration['card_frame_image'])->firstOrFail();
        $this->assertSame(IllustrationCategory::Card, $frame->category);
        $this->assertSame('image', $template->decoration['divider']);

        $cover = $template->schema['sections'][0];
        $this->assertCount(6, $cover['ornaments']);
        $this->assertSame(['sway'], array_values(array_unique(array_column($cover['ornaments'], 'motion'))));
        foreach ($cover['ornaments'] as $ornament) {
            $this->assertStringStartsWith('/storage/templates/imported/', $ornament['image']);
            Storage::disk('public')->assertExists(substr($ornament['image'], strlen('/storage/')));
        }

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('templates.preview', $template))
            ->assertOk()
            ->assertSee('data-inv-layout="cards"', false)
            ->assertSee('inv-ornament--sway', false);
    }

    private function zipExample(): string
    {
        $folder = base_path('docs/contoh-template-3d');
        $path = tempnam(sys_get_temp_dir(), 'example');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        foreach (['template.json', ...glob($folder.'/assets/*'), ...glob($folder.'/library/*')] as $file) {
            $file = str_starts_with($file, $folder) ? $file : $folder.'/'.$file;
            $zip->addFile($file, ltrim(str_replace('\\', '/', substr($file, strlen($folder))), '/'));
        }

        $zip->close();

        return $path;
    }
}
