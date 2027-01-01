<?php

namespace App\Services\Invitation;

use App\Models\Invitation;
use App\Models\Media;
use App\Services\MediaService;
use App\Services\OgImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Which photo a shared invitation link shows (og:image). InvitationSetting::og_image holds the owner's choice:
 * null picks one by itself, COUPLE puts two portraits side by side, anything else is the URL of a photo used in a
 * section or uploaded for sharing. A chosen photo that is no longer in the invitation falls back to the automatic one.
 *
 * Sections are given as arrays with "type" and "config", the way InvitationRenderer builds them.
 */
class ShareImage
{
    public const COUPLE = 'couple';

    /** Media collection of photos uploaded only for sharing. */
    public const COLLECTION = 'share';

    private const MAX_GALLERY = 12;

    public function __construct(private OgImageService $ogImages, private MediaService $media) {}

    /**
     * @param  array<int, array<string, mixed>>  $sections
     */
    public function url(Invitation $invitation, array $sections): ?string
    {
        $choice = $this->current($invitation, $sections);

        if ($choice !== null && $choice !== self::COUPLE) {
            $photo = collect($this->photos($sections))->firstWhere('url', $choice);

            return $this->ogImages->url($choice, $photo['focus'] ?? null);
        }

        $pair = $this->pair($sections);

        if ($choice === self::COUPLE && $pair !== null) {
            return $this->ogImages->pair($pair[0], $pair[1]);
        }

        return $this->automatic($sections, $pair);
    }

    /**
     * The stored choice while it can still be shown, else null (automatic).
     *
     * @param  array<int, array<string, mixed>>  $sections
     */
    public function current(Invitation $invitation, array $sections): ?string
    {
        $choice = $invitation->settings?->og_image;

        return filled($choice) && $this->isAllowed($invitation, $sections, $choice) ? $choice : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     */
    public function isAllowed(Invitation $invitation, array $sections, string $choice): bool
    {
        return match (true) {
            $choice === self::COUPLE => $this->pair($sections) !== null,
            in_array($choice, array_column($this->photos($sections), 'url'), true) => $this->ogImages->isReadable($choice),
            default => $choice === $this->uploaded($invitation),
        };
    }

    public function uploaded(Invitation $invitation): ?string
    {
        return $invitation->media()->where('collection', self::COLLECTION)->latest('id')->first()?->url();
    }

    /**
     * Store a photo uploaded for sharing; the previous one of this invitation is removed.
     */
    public function storeUpload(Invitation $invitation, UploadedFile $file): string
    {
        $previous = $invitation->media()->where('collection', self::COLLECTION)->get();
        $url = $this->media->storeImage($invitation, $file, self::COLLECTION)->url();

        $previous->each(function (Media $old): void {
            $this->ogImages->forget($old->url());
            Storage::disk($old->disk)->delete($old->path);
            $old->forceDelete();
        });

        return $url;
    }

    /**
     * Photos of the sections, for the picker: each once, without pictures chat apps cannot show.
     *
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array{url: string, focus: ?string, label: string}>
     */
    public function choices(array $sections): array
    {
        return array_values(array_filter($this->photos($sections), fn (array $photo): bool => $this->ogImages->isReadable($photo['url'])));
    }

    /**
     * Photos that can fill a whole Instagram Story, best first: the cover's background is made for that, a gallery
     * photo usually shows the couple together. Not limited to isReadable(): the browser draws the story, not GD.
     *
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array{url: string, focus: ?string, label: string}>
     */
    public function storyPhotos(array $sections): array
    {
        return $this->distinct([
            $this->coverBackground($sections),
            ...$this->coverPhotos($sections),
            ...$this->gallery($sections),
            ...$this->portraits($sections),
            $this->closingPhoto($sections),
        ]);
    }

    /**
     * The two portraits that fit side by side: both photos of a cover frame with two openings, else the first two
     * people of the couple section.
     *
     * @param  array<int, array<string, mixed>>  $sections
     * @return array{0: array{url: string, focus: ?string, label: string}, 1: array{url: string, focus: ?string, label: string}}|null
     */
    public function pair(array $sections): ?array
    {
        foreach ([$this->coverPhotos($sections), $this->portraits($sections)] as $photos) {
            $photos = array_values(array_filter($photos, fn (array $photo): bool => $this->ogImages->isReadable($photo['url'])));

            if (count($photos) >= 2) {
                return [$photos[0], $photos[1]];
            }
        }

        return null;
    }

    /**
     * Delete the cached share pictures made from these sections' photos (before the photos themselves go).
     *
     * @param  array<int, array<string, mixed>>  $sections
     */
    public function forget(array $sections): void
    {
        foreach ($this->photos($sections) as $photo) {
            $this->ogImages->forget($photo['url'], $photo['focus']);
        }

        $pair = $this->pair($sections);

        if ($pair !== null) {
            $this->ogImages->forgetPair($pair[0], $pair[1]);
        }
    }

    /**
     * The couple first: their photo on the cover, then their portraits, then the cover's background.
     *
     * @param  array<int, array<string, mixed>>  $sections
     * @param  array<int, array{url: string, focus: ?string, label: string}>|null  $pair
     */
    private function automatic(array $sections, ?array $pair): ?string
    {
        $cover = $this->coverPhotos($sections);

        if (count($cover) !== 1 && $pair !== null) {
            return $this->ogImages->pair($pair[0], $pair[1]);
        }

        foreach ([...$cover, ...$this->portraits($sections)] as $photo) {
            if ($this->ogImages->isReadable($photo['url'])) {
                return $this->ogImages->url($photo['url'], $photo['focus']);
            }
        }

        $background = $this->coverBackground($sections);

        return $background === null ? null : $this->ogImages->url($background['url'], $background['focus']);
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array{url: string, focus: ?string, label: string}>
     */
    private function photos(array $sections): array
    {
        return $this->distinct([
            ...$this->coverPhotos($sections),
            ...$this->portraits($sections),
            $this->coverBackground($sections),
            ...$this->gallery($sections),
            $this->closingPhoto($sections),
        ]);
    }

    /**
     * @param  array<int, array{url: string, focus: ?string, label: string}|null>  $photos
     * @return array<int, array{url: string, focus: ?string, label: string}>
     */
    private function distinct(array $photos): array
    {
        return collect($photos)->filter()->unique('url')->values()->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array{url: string, focus: ?string, label: string}|null>
     */
    private function gallery(array $sections): array
    {
        $images = array_slice(array_values((array) ($this->config($sections, 'gallery')['images'] ?? [])), 0, self::MAX_GALLERY);

        return array_map(fn (mixed $url, int $index): ?array => $this->photo($url, null, __('Gallery').' '.($index + 1)), $images, array_keys($images));
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array{url: string, focus: ?string, label: string}|null
     */
    private function closingPhoto(array $sections): ?array
    {
        $closing = $this->config($sections, 'closing');

        return $this->photo($closing['photo'] ?? null, $closing['photo_focus'] ?? null, __('Closing'));
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array{url: string, focus: ?string, label: string}>
     */
    private function coverPhotos(array $sections): array
    {
        $cover = $this->config($sections, 'cover');

        return array_values(array_filter([
            $this->photo($cover['photo'] ?? null, $cover['photo_focus'] ?? null, __('Cover photo')),
            $this->photo($cover['photo_second'] ?? null, $cover['photo_second_focus'] ?? null, __('Cover photo')),
        ]));
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array{url: string, focus: ?string, label: string}>
     */
    private function portraits(array $sections): array
    {
        return collect((array) ($this->config($sections, 'couple')['people'] ?? []))
            ->map(fn (mixed $person): ?array => is_array($person)
                ? $this->photo($person['photo'] ?? null, $person['photo_focus'] ?? null, trim((string) ($person['name'] ?? '')) ?: __('Couple'))
                : null)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array{url: string, focus: ?string, label: string}|null
     */
    private function coverBackground(array $sections): ?array
    {
        $cover = $this->config($sections, 'cover');

        return $this->photo($cover['background_image'] ?? null, $cover['background_image_focus'] ?? null, __('Cover background'));
    }

    /**
     * @return array{url: string, focus: ?string, label: string}|null
     */
    private function photo(mixed $url, mixed $focus, string $label): ?array
    {
        return is_string($url) && $url !== '' ? ['url' => $url, 'focus' => is_string($focus) ? $focus : null, 'label' => $label] : null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<string, mixed>
     */
    private function config(array $sections, string $type): array
    {
        return collect($sections)->firstWhere('type', $type)['config'] ?? [];
    }
}
