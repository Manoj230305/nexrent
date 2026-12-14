<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $properties = Property::publiclyVisible(true)->orderBy('id')->get();
        $latestPropertyUpdate = $properties->max('updated_at');

        $urls = [
            [
                'loc' => route('home'),
                'lastmod' => $latestPropertyUpdate?->toAtomString() ?? now()->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
            [
                'loc' => route('properties.index'),
                'lastmod' => $latestPropertyUpdate?->toAtomString() ?? now()->toAtomString(),
                'changefreq' => 'daily',
                'priority' => '0.9',
            ],
        ];

        foreach ($properties as $property) {
            $urls[] = [
                'loc' => $property->public_url,
                'lastmod' => ($property->updated_at ?? now())->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => $property->isAvailable() ? '0.8' : '0.6',
            ];
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            . view('user.sitemap', ['urls' => $urls])->render();

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
