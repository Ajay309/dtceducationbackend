<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Services\SeoService;
use Illuminate\Http\JsonResponse;

class SeoController extends Controller
{
    public function __construct(private SeoService $seo) {}

    public function page(string $key): JsonResponse
    {
        return $this->respond($this->seo->page($key));
    }

    public function course(string $slug): JsonResponse
    {
        return $this->respond($this->seo->course($slug));
    }

    public function category(string $slug): JsonResponse
    {
        return $this->respond($this->seo->category($slug));
    }

    public function instructor(int $id): JsonResponse
    {
        return $this->respond($this->seo->instructor($id));
    }

    public function sitemap(): JsonResponse
    {
        return $this->respond($this->seo->sitemap());
    }

    private function respond(?array $data): JsonResponse
    {
        abort_if($data === null, 404, 'Not found.');

        return response()
            ->json(['data' => $data])
            ->header('Cache-Control', 'public, max-age=300');
    }
}