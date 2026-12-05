<?php

namespace Tests\Feature;

use App\Enums\TemplateStatus;
use App\Models\Illustration;
use App\Models\InvitationTemplate;
use Database\Seeders\TemplateCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * templates:install installs one demo template and leaves the others, and their builder edits, alone.
 */
class InstallTemplateCommandTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TemplateCategorySeeder::class);
    }

    public function test_it_installs_only_the_named_template_with_its_library_images(): void
    {
        $edited = InvitationTemplate::factory()->create(['slug' => 'botanical-cream', 'name' => 'Edited in the builder']);

        $this->artisan('templates:install', ['slug' => 'palace'])->assertSuccessful();

        $palace = InvitationTemplate::query()->where('slug', 'palace')->firstOrFail();
        $this->assertSame('palace', $palace->design);
        $this->assertSame(TemplateStatus::Published, $palace->status);
        $this->assertSame('Edited in the builder', $edited->fresh()->name);
        $this->assertSame(2, InvitationTemplate::query()->count());
        $this->assertTrue(Illustration::query()->where('path', 'illustrations/ornament-palace-gate.webp')->exists());
    }

    public function test_an_existing_template_is_kept_unless_forced(): void
    {
        $this->artisan('templates:install', ['slug' => 'palace'])->assertSuccessful();
        InvitationTemplate::query()->where('slug', 'palace')->update(['name' => 'My palace']);

        $this->artisan('templates:install', ['slug' => 'palace'])->expectsOutputToContain('--force')->assertSuccessful();
        $this->assertSame('My palace', InvitationTemplate::query()->where('slug', 'palace')->value('name'));

        $this->artisan('templates:install', ['slug' => 'palace', '--force' => true])->assertSuccessful();
        $this->assertSame('Palace', InvitationTemplate::query()->where('slug', 'palace')->value('name'));
    }

    public function test_a_deleted_template_is_restored_when_forced(): void
    {
        $this->artisan('templates:install', ['slug' => 'palace'])->assertSuccessful();
        InvitationTemplate::query()->where('slug', 'palace')->firstOrFail()->delete();

        $this->artisan('templates:install', ['slug' => 'palace', '--force' => true])->assertSuccessful();

        $this->assertSame(1, InvitationTemplate::query()->where('slug', 'palace')->count());
    }

    public function test_an_unknown_slug_lists_the_available_ones(): void
    {
        $this->artisan('templates:install', ['slug' => 'castle'])
            ->expectsOutputToContain('palace')
            ->assertFailed();

        $this->assertSame(0, InvitationTemplate::query()->count());
    }
}
