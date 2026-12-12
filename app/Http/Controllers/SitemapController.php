<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Response;

/**
 * sitemap.xml and robots.txt, built from APP_URL so every environment points at its own sitemap.
 * Only indexable pages are listed: template previews and invitations carry noindex and stay out.
 */
class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $pages = Page::query()->published()->ordered()->get(['slug', 'updated_at']);

        return response()
            ->view('seo.sitemap', ['pages' => $pages], 200)
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            // Signed-in areas; personal invitation links are kept out by their noindex tag instead.
            'Disallow: /dashboard',
            'Disallow: /admin',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
