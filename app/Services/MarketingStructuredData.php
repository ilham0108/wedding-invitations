<?php

namespace App\Services;

use App\Models\Plan;
use Illuminate\Support\Collection;

/**
 * schema.org JSON-LD for the marketing home: who runs the site, the product with one offer per active plan,
 * and the FAQ exactly as the page shows it. Only facts the database or the CMS holds; no ratings or reviews.
 */
class MarketingStructuredData
{
    public function __construct(private LogoService $logo) {}

    /**
     * @param  array<string, array<string, mixed>>  $content  SiteContentService::all()
     * @param  Collection<int, Plan>  $plans  active plans with activePrices loaded
     * @return list<array<string, mixed>>
     */
    public function forHome(array $content, Collection $plans): array
    {
        $name = (string) config('app.name');
        $home = route('home');
        $contact = $content['contact'];

        $graph = [
            array_filter([
                '@type' => 'Organization',
                '@id' => $home.'#organization',
                'name' => $name,
                'url' => $home,
                'logo' => $this->logo->url() ? url($this->logo->url()) : null,
                'email' => $contact['email'] ?: null,
                'sameAs' => array_values(array_filter([$contact['instagram'], $contact['facebook'], $contact['tiktok'], $contact['youtube']])) ?: null,
            ]),
            [
                '@type' => 'WebSite',
                '@id' => $home.'#website',
                'name' => $name,
                'url' => $home,
                'inLanguage' => str_replace('_', '-', app()->getLocale()),
                'publisher' => ['@id' => $home.'#organization'],
            ],
            [
                '@type' => 'SoftwareApplication',
                'name' => $name,
                'url' => $home,
                'description' => $content['hero']['seo_description'] ?: $content['hero']['subtitle'],
                'applicationCategory' => 'LifestyleApplication',
                'operatingSystem' => 'Web',
                'offers' => $plans->flatMap(fn (Plan $plan): array => $this->offers($plan))->values()->all(),
            ],
        ];

        if ($content['faq']['items'] !== []) {
            $graph[] = [
                '@type' => 'FAQPage',
                'mainEntity' => array_map(fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => $item['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
                ], $content['faq']['items']),
            ];
        }

        return $graph;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function offers(Plan $plan): array
    {
        if ($plan->is_free || $plan->activePrices->isEmpty()) {
            return [['@type' => 'Offer', 'name' => $plan->name, 'price' => '0', 'priceCurrency' => 'IDR']];
        }

        return $plan->activePrices->map(fn ($price): array => [
            '@type' => 'Offer',
            'name' => $plan->name.' ('.$price->periodLabel().')',
            'price' => (string) $price->amount,
            'priceCurrency' => $price->currency,
        ])->all();
    }
}
