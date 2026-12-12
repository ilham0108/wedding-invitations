<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Services\MarketingStructuredData;
use App\Services\OgImageService;
use App\Services\SiteContentService;
use App\Services\TemplateCatalog;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(TemplateCatalog $catalog, SiteContentService $siteContent, MarketingStructuredData $structuredData, OgImageService $ogImages): View
    {
        // Copy edited in the admin CMS (rules.md section 52).
        $content = $siteContent->all();
        // Prices come from the database (rules.md "Pricing": never hard-coded).
        $plans = Plan::query()->active()->ordered()->with('activePrices')->get();

        return view('marketing.home', [
            'content' => $content,
            'templates' => $catalog->publishedTemplates(),
            'categories' => $catalog->categories(),
            'plans' => $plans,
            'features' => config('plans.features'),
            'structuredData' => $structuredData->forHome($content, $plans),
            // Link previews (WhatsApp, social): the hero photo as a 1200x630 JPEG.
            'shareImage' => $ogImages->url($content['hero']['image']),
        ]);
    }
}
