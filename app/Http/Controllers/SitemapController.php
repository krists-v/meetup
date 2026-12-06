<?php

namespace App\Http\Controllers;

use App\Models\CommunityEvent;
use App\Models\Event;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $paths = [
            '/',
            '/how-it-works',
            '/games',
            '/events',
            '/venues',
            '/badges',
            '/leaderboard',
            '/privacy',
            '/terms',
        ];

        $urls = collect($paths)->map(fn (string $path): string => $this->absolute($path));

        Event::query()
            ->public()
            ->orderBy('id')
            ->pluck('id')
            ->each(function (int|string $id) use ($urls): void {
                $urls->push($this->absolute('/events/'.$id));
            });

        CommunityEvent::query()
            ->upcoming()
            ->orderBy('id')
            ->pluck('slug')
            ->each(function (string $slug) use ($urls): void {
                $urls->push($this->absolute('/happenings/'.$slug));
            });

        return response($this->xml($urls), 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        $sitemap = $this->absolute('/sitemap.xml');

        return response("User-agent: *\nDisallow:\n\nSitemap: {$sitemap}\n", 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    private function absolute(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }

    /**
     * @param  Collection<int, string>  $urls
     */
    private function xml(Collection $urls): string
    {
        $body = $urls
            ->map(fn (string $url): string => '  <url><loc>'.e($url).'</loc></url>')
            ->implode("\n");

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
{$body}
</urlset>
XML;
    }
}
