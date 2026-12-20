<?php

namespace Tests\Feature;

use App\Livewire\InvitationEditor;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Services\Invitation\InvitationService;
use App\Services\Invitation\ShareImage;
use App\Services\OgImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The picture shown when a link is shared (og:image): a 1200×630 JPEG chat apps can display (OgImageService).
 */
class ShareImageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_a_template_preview_shares_its_cover_photo_as_a_jpeg(): void
    {
        $photo = $this->upload('covers/photo.webp', 1600, 2400);
        $template = InvitationTemplate::factory()->create([
            'schema' => ['sections' => ['cover']],
            'sample_content' => ['cover' => ['background_image' => $photo, 'background_image_focus' => '50% 20%']],
        ]);

        $html = $this->get(route('templates.preview', $template))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<meta property="og:image" content="http[^"]+/storage/og/[0-9a-f]{40}\.jpg">#', $html);
        $this->assertStringContainsString('<meta property="og:image:width" content="1200">', $html);
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);

        $files = Storage::disk('public')->files('og');
        $this->assertCount(1, $files);
        [$width, $height, $type] = getimagesizefromstring(Storage::disk('public')->get($files[0]));
        $this->assertSame([1200, 630, IMAGETYPE_JPEG], [$width, $height, $type]);
        $this->assertLessThan(300 * 1024, Storage::disk('public')->size($files[0]));

        // Made once, reused afterwards.
        $this->get(route('templates.preview', $template))->assertOk();
        $this->assertCount(1, Storage::disk('public')->files('og'));
    }

    public function test_the_template_thumbnail_wins_over_the_cover(): void
    {
        $this->upload('covers/photo.webp', 800, 800);
        $thumbnail = 'templates/thumb.png';
        Storage::disk('public')->put($thumbnail, $this->image(900, 600, 'png'));
        $template = InvitationTemplate::factory()->create(['thumbnail' => $thumbnail, 'schema' => ['sections' => ['cover']]]);

        $this->get(route('templates.preview', $template))->assertOk()->assertSee('/storage/og/', false);
        $this->assertCount(1, Storage::disk('public')->files('og'));
    }

    public function test_invitations_share_their_cover_as_a_jpeg(): void
    {
        $photo = $this->upload('covers/couple.webp', 1200, 1600);
        $template = InvitationTemplate::factory()->create(['schema' => ['sections' => ['cover']], 'default_configuration' => ['cover' => ['background_image' => $photo]]]);
        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Alya & Pradana', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);

        $this->actingAs($invitation->user)
            ->get(route('dashboard.invitations.preview', $invitation))
            ->assertOk()
            ->assertSee('/storage/og/', false);
    }

    public function test_the_couples_portraits_are_shared_side_by_side_by_default(): void
    {
        $invitation = $this->invitation([
            'cover' => ['background_image' => $this->upload('covers/garden.webp', 1600, 900)],
            'couple' => ['people' => [
                ['name' => 'Raka', 'photo' => $this->upload('people/raka.webp', 800, 1200, [200, 0, 0])],
                ['name' => 'Sinta', 'photo' => $this->upload('people/sinta.webp', 800, 1200, [0, 0, 200])],
            ]],
        ]);

        $picture = imagecreatefromstring(Storage::disk('public')->get($this->sharedFile($invitation)));

        $this->assertSame([1200, 630], [imagesx($picture), imagesy($picture)]);
        $this->assertGreaterThan(150, imagecolorsforindex($picture, imagecolorat($picture, 300, 300))['red']);
        $this->assertGreaterThan(150, imagecolorsforindex($picture, imagecolorat($picture, 900, 300))['blue']);
    }

    public function test_the_couple_photo_on_the_cover_comes_first(): void
    {
        $photo = $this->upload('covers/both.webp', 1600, 900, [0, 180, 0]);
        $invitation = $this->invitation([
            'cover' => ['photo' => $photo, 'background_image' => $this->upload('covers/garden.webp', 1600, 900)],
            'couple' => ['people' => [['name' => 'Raka', 'photo' => $this->upload('people/raka.webp', 800, 1200)], ['name' => 'Sinta', 'photo' => $this->upload('people/sinta.webp', 800, 1200)]]],
        ]);

        $this->assertSame(app(OgImageService::class)->url($photo), '/storage/'.$this->sharedFile($invitation));
    }

    public function test_the_owner_chooses_a_section_photo_or_uploads_one(): void
    {
        $cover = $this->upload('covers/garden.webp', 1600, 900);
        $gallery = $this->upload('gallery/one.webp', 1500, 1000);
        $invitation = $this->invitation(['cover' => ['background_image' => $cover], 'gallery' => ['images' => [$gallery]]]);
        $og = app(OgImageService::class);

        $editor = Livewire::actingAs($invitation->user)->test(InvitationEditor::class, ['invitation' => $invitation])
            ->set('panel', 'settings')
            ->assertSet('shareImage', '')
            ->assertSee(__('Photo when the link is shared'))
            ->set('shareImage', $gallery)
            ->assertSet('shareImage', $gallery);
        $this->assertSame($og->url($gallery), '/storage/'.$this->sharedFile($invitation));

        // Anything that is not a photo of this invitation is refused.
        $editor->set('shareImage', 'https://example.com/x.jpg')->assertSet('shareImage', $gallery);
        $editor->set('shareImage', ShareImage::COUPLE)->assertSet('shareImage', $gallery);

        $editor->set('shareUpload', UploadedFile::fake()->image('prewedding.jpg', 1600, 1000))->assertHasNoErrors();
        $first = $invitation->media()->where('collection', ShareImage::COLLECTION)->sole();
        $editor->assertSet('shareImage', $first->url());
        $this->assertSame($og->url($first->url()), '/storage/'.$this->sharedFile($invitation));

        // A new upload takes the place of the old one, file included.
        $editor->set('shareUpload', UploadedFile::fake()->image('second.jpg', 1600, 1000))->assertHasNoErrors();
        $this->assertNotSame($first->ulid, $invitation->media()->where('collection', ShareImage::COLLECTION)->sole()->ulid);
        Storage::disk('public')->assertMissing($first->path);

        $editor->set('shareUpload', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))->assertHasErrors('shareUpload');
        $editor->set('shareImage', '');
        $this->assertNull($invitation->settings()->value('og_image'));
        $this->assertSame($og->url($cover), '/storage/'.$this->sharedFile($invitation));
    }

    public function test_a_chosen_photo_that_left_its_section_falls_back_to_the_automatic_one(): void
    {
        $cover = $this->upload('covers/garden.webp', 1600, 900);
        $gallery = $this->upload('gallery/one.webp', 1500, 1000);
        $invitation = $this->invitation(['cover' => ['background_image' => $cover], 'gallery' => ['images' => [$gallery]]]);
        $invitation->settings()->updateOrCreate([], ['og_image' => $gallery]);
        $invitation->sections()->where('type', 'gallery')->first()->update(['configuration' => ['images' => []]]);

        $this->assertSame(app(OgImageService::class)->url($cover), '/storage/'.$this->sharedFile($invitation));
    }

    /**
     * @param  array<string, array<string, mixed>>  $content
     */
    private function invitation(array $content): Invitation
    {
        $template = InvitationTemplate::factory()->create(['schema' => ['sections' => array_keys($content)]]);
        $invitation = app(InvitationService::class)->createFromTemplate(User::factory()->client()->create(), $template, [
            'title' => 'Raka & Sinta', 'event_type' => 'wedding', 'timezone' => 'Asia/Jakarta',
        ]);

        foreach ($content as $type => $configuration) {
            $invitation->sections()->where('type', $type)->first()->update(['configuration' => $configuration]);
        }

        return $invitation;
    }

    /** The file on the public disk behind the og:image of the invitation's page. */
    private function sharedFile(Invitation $invitation): string
    {
        $html = $this->actingAs($invitation->user)->get(route('dashboard.invitations.preview', $invitation))->assertOk()->getContent();
        $this->assertSame(1, preg_match('#<meta property="og:image" content="[^"]+/storage/(og/[0-9a-f]{40}\.jpg)">#', $html, $match));

        return $match[1];
    }

    public function test_only_files_of_this_site_are_read(): void
    {
        $og = app(OgImageService::class);

        // Other sites are passed through, never fetched.
        $this->assertSame('https://example.com/photo.jpg', $og->url('https://example.com/photo.jpg'));
        // Paths that leave public/ or the public disk, or do not exist, stay as they are and make nothing.
        $this->assertSame('/storage/../../.env', $og->url('/storage/../../.env'));
        $this->assertSame('/../composer.json', $og->url('/../composer.json'));
        $this->assertSame('/storage/missing.webp', $og->url('/storage/missing.webp'));
        // A file that is not an image makes nothing either.
        Storage::disk('public')->put('notes.webp', 'not an image');
        $this->assertSame('/storage/notes.webp', $og->url('/storage/notes.webp'));

        $this->assertSame([], Storage::disk('public')->files('og'));
        $this->assertNull($og->url(null));
        // Chat apps cannot show SVG pictures.
        $this->assertNull($og->url('/images/demo/cover.svg'));
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $color
     */
    private function upload(string $path, int $width, int $height, array $color = [120, 90, 60]): string
    {
        Storage::disk('public')->put($path, $this->image($width, $height, 'webp', $color));

        return '/storage/'.$path;
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $color
     */
    private function image(int $width, int $height, string $format, array $color = [120, 90, 60]): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefill($image, 0, 0, imagecolorallocate($image, ...$color));
        ob_start();
        $format === 'png' ? imagepng($image) : imagewebp($image, null, 80);

        return (string) ob_get_clean();
    }
}
