<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Cabinet;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\MerchItem;
use App\Models\Program;
use Illuminate\Http\Response;
use XMLWriter;

class SeoController extends Controller
{
    private const MAX_URLS = 5000;

    public function sitemap(): Response
    {
        $urls = [];
        $add = function (string $loc, $lastmod = null, string $changefreq = 'weekly', string $priority = '0.5') use (&$urls) {
            if (count($urls) < self::MAX_URLS) {
                $urls[] = compact('loc', 'lastmod', 'changefreq', 'priority');
            }
        };

        foreach ([
            ['home', 'daily', '1.0'], ['about', 'monthly', '0.7'], ['structure', 'weekly', '0.8'], ['archive.index', 'monthly', '0.4'],
            ['news.index', 'daily', '0.8'], ['events.index', 'daily', '0.8'], ['gallery.index', 'weekly', '0.6'],
            ['programs.index', 'weekly', '0.6'], ['merch.index', 'weekly', '0.6'], ['aspirasi', 'monthly', '0.5'], ['contact', 'monthly', '0.4'],
        ] as [$name, $freq, $priority]) {
            $add(route($name), null, $freq, $priority);
        }

        Article::published()->orderByDesc('published_at')->get(['slug', 'updated_at'])
            ->each(fn ($a) => $add(route('news.show', $a->slug), $a->updated_at, 'monthly', '0.7'));
        Event::where('status', Event::TERBIT)->orderByDesc('start_at')->get(['slug', 'updated_at'])
            ->each(fn ($e) => $add(route('events.show', $e->slug), $e->updated_at, 'monthly', '0.6'));
        Gallery::where('status', 'terbit')->get(['slug', 'updated_at'])
            ->each(fn ($g) => $add(route('gallery.show', $g->slug), $g->updated_at, 'monthly', '0.5'));
        Program::get(['slug', 'updated_at'])
            ->each(fn ($p) => $add(route('programs.show', $p->slug), $p->updated_at, 'monthly', '0.5'));
        MerchItem::active()->get(['slug', 'updated_at'])
            ->each(fn ($m) => $add(route('merch.show', $m->slug), $m->updated_at, 'weekly', '0.6'));
        Cabinet::where('status', Cabinet::ARSIP)->get(['slug', 'updated_at'])
            ->each(fn ($c) => $add(route('archive.show', $c->slug), $c->updated_at, 'yearly', '0.3'));

        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        foreach ($urls as $url) {
            $xml->startElement('url');
            $xml->writeElement('loc', $url['loc']);
            if ($url['lastmod']) {
                $xml->writeElement('lastmod', $url['lastmod']->toAtomString());
            }
            $xml->writeElement('changefreq', $url['changefreq']);
            $xml->writeElement('priority', $url['priority']);
            $xml->endElement();
        }
        $xml->endElement();
        $xml->endDocument();

        return response($xml->outputMemory(), 200, ['Content-Type' => 'application/xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
