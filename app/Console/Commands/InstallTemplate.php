<?php

namespace App\Console\Commands;

use App\Models\InvitationTemplate;
use App\Models\TemplateCategory;
use App\Services\Template\TemplateSchema;
use Database\Seeders\IllustrationSeeder;
use Database\Seeders\InvitationTemplateSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Installs one demo template from InvitationTemplateSeeder without running the whole seeder, which would
 * overwrite every demo template an admin has since edited in the builder.
 */
#[Signature('templates:install {slug : Slug of a demo template, e.g. palace} {--force : Overwrite the template if it already exists}')]
#[Description('Install a single demo template from the template seeder')]
class InstallTemplate extends Command
{
    public function handle(InvitationTemplateSeeder $seeder, TemplateSchema $schema): int
    {
        $slug = (string) $this->argument('slug');

        if (! in_array($slug, $seeder->slugs(), true)) {
            $this->components->error("Unknown template [{$slug}]. Available: ".implode(', ', $seeder->slugs()).'.');

            return self::FAILURE;
        }

        $category = $seeder->categoryOf($slug);

        if (! TemplateCategory::query()->where('slug', $category)->exists()) {
            $this->components->error("Category [{$category}] is missing. Run: php artisan db:seed --class=TemplateCategorySeeder");

            return self::FAILURE;
        }

        if (InvitationTemplate::withTrashed()->where('slug', $slug)->exists() && ! $this->option('force')) {
            $this->components->warn("Template [{$slug}] already exists and was left as it is. Use --force to overwrite it with the seeder's version.");

            return self::SUCCESS;
        }

        // The library entries for its images; existing ones are left as the admin configured them.
        $this->callSilently('db:seed', ['--class' => IllustrationSeeder::class, '--force' => true]);

        $template = $seeder->installSlug($schema, $slug);

        $this->components->info("Template [{$template->name}] installed and published.");

        return self::SUCCESS;
    }
}
