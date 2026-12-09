<?php

namespace App\Http\Controllers;

use App\Services\SitemapGenerator;
use App\Support\SeoHead;
use Symfony\Component\HttpFoundation\Response;

class SeoController
{
    public function sitemap(SitemapGenerator $generator): Response
    {
        return response($generator->xml(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=30',
        ]);
    }

    public function robots(): Response
    {
        if (! config('seo.allow_indexing')) {
            $body = "User-agent: *\nDisallow: /\n";
        } else {
            $sitemapUrl = SeoHead::absoluteUrl('/sitemap.xml');
            $body = "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /admin/\n\nSitemap: {$sitemapUrl}\n";
        }

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }
}
