<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSeoPageRequest;
use App\Models\SeoPage;
use App\Services\SeoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class SeoPageController extends Controller
{
    public function index(): JsonResponse
    {
        $rows = SeoPage::all()->keyBy('page_key');

        $data = collect(SeoService::PAGE_DEFAULTS)->map(function ($default, $key) use ($rows) {
            $row = $rows->get($key);

            return [
                'key'                 => $key,
                'path'                => $default['path'],
                'title'               => $row?->title,
                'description'         => $row?->description,
                'og_image'            => $row?->og_image,
                'noindex'             => (bool) $row?->noindex,
                'default_title'       => $default['title'],
                'default_description' => $default['description'],
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function update(UpdateSeoPageRequest $request, string $key): JsonResponse
    {
        abort_unless(array_key_exists($key, SeoService::PAGE_DEFAULTS), 404, 'Unknown page.');

        $page = SeoPage::updateOrCreate(['page_key' => $key], $request->validated());

        Cache::forget('seo.sitemap'); // noindex badalne par sitemap turant theek ho

        return response()->json([
            'message' => 'SEO settings saved.',
            'data'    => [
                'key'         => $key,
                'title'       => $page->title,
                'description' => $page->description,
                'og_image'    => $page->og_image,
                'noindex'     => $page->noindex,
            ],
        ]);
    }
}