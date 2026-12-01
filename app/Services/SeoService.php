<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Course;
use App\Models\SeoPage;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SeoService
{
    // Frontend ke paths. Policy pages ke paths baad mein confirm karke badal lena.
    public const PAGE_DEFAULTS = [
        'home' => [
            'path'        => '/',
            'title'       => 'Learn new skills with recorded video courses',
            'description' => 'Learn at your own pace with recorded video courses from expert instructors. Lifetime access, progress tracking and verified certificates.',
        ],
        'courses' => [
            'path'        => '/courses',
            'title'       => 'All courses',
            'description' => 'Browse recorded video courses by category, level and price. Learn at your own pace with lifetime access.',
        ],
        'about' => [
            'path'        => '/about',
            'title'       => 'About us',
            'description' => 'DTC Education is an online learning platform with recorded video courses from expert instructors.',
        ],
        'contact' => [
            'path'        => '/contact',
            'title'       => 'Contact us',
            'description' => 'Questions about a course, payment or your account? Get in touch with the DTC Education team.',
        ],
        'terms' => [
            'path'        => '/terms',
            'title'       => 'Terms and Conditions',
            'description' => 'Read the terms and conditions for using DTC Education.',
        ],
        'privacy' => [
            'path'        => '/privacy-policy',
            'title'       => 'Privacy Policy',
            'description' => 'How DTC Education collects, uses and protects your personal information.',
        ],
        'refund' => [
            'path'        => '/refund-policy',
            'title'       => 'Refund Policy',
            'description' => 'Our refund window and how to request a refund for a course.',
        ],
    ];

    /* ---------------- Static pages ---------------- */

    public function page(string $key): ?array
    {
        $default = self::PAGE_DEFAULTS[$key] ?? null;
        if (! $default) {
            return null;
        }

        $row = SeoPage::where('page_key', $key)->first();

        return $this->payload([
            'title'       => $row?->title ?: $default['title'],
            'description' => $row?->description ?: $default['description'],
            'path'        => $default['path'],
            'image'       => $this->absolute($row?->og_image),
            'noindex'     => (bool) $row?->noindex,
            'json_ld'     => $key === 'home' ? [$this->organization(), $this->website()] : [],
        ]);
    }

    /* ---------------- Course ---------------- */

    public function course(string $slug): ?array
    {
        $course = Course::where('slug', $slug)->where('status', 'published')->first();
        if (! $course) {
            return null;
        }

        $instructor = $course->instructor_id ? User::find($course->instructor_id) : null;
        $category = $course->category_id ? Category::find($course->category_id) : null;

        $path = '/courses/' . $course->slug;
        $url = $this->url($path);
        $image = $this->absolute($course->thumbnail);
        $price = $this->sellingPrice($course);

        $description = $course->meta_description
            ?: $this->excerpt(trim(($course->subtitle ? $course->subtitle . ' ' : '') . $this->plain($course->description)));

        $schema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Course',
            'name'        => $course->title,
            'description' => $description,
            'url'         => $url,
            'provider'    => $this->organization(false),
            'offers'      => [
                '@type'         => 'Offer',
                'price'         => number_format($price, 2, '.', ''),
                'priceCurrency' => 'INR',
                'availability'  => 'https://schema.org/InStock',
                'url'           => $url,
                'category'      => $price > 0 ? 'Paid' : 'Free',
            ],
        ];

        if ($image) {
            $schema['image'] = $image;
        }
        if ($course->language) {
            $schema['inLanguage'] = $course->language;
        }
        if ($course->level && $course->level !== 'all') {
            $schema['educationalLevel'] = ucfirst($course->level);
        }
        if ((int) $course->ratings_count > 0) {
            $schema['aggregateRating'] = [
                '@type'       => 'AggregateRating',
                'ratingValue' => round((float) $course->avg_rating, 1),
                'ratingCount' => (int) $course->ratings_count,
                'bestRating'  => 5,
                'worstRating' => 1,
            ];
        }

        $instance = ['@type' => 'CourseInstance', 'courseMode' => 'online'];
        if ($iso = $this->isoDuration((int) $course->total_duration_seconds)) {
            $instance['courseWorkload'] = $iso;
        }
        if ($instructor) {
            $instance['instructor'] = ['@type' => 'Person', 'name' => $instructor->name];
        }
        $schema['hasCourseInstance'] = [$instance];

        $crumbs = [['name' => 'Home', 'path' => '/'], ['name' => 'Courses', 'path' => '/courses']];
        if ($category) {
            $crumbs[] = ['name' => $category->name, 'path' => '/category/' . $category->slug];
        }
        $crumbs[] = ['name' => $course->title, 'path' => $path];

        return $this->payload([
            'title'       => $course->meta_title ?: $course->title,
            'description' => $description,
            'path'        => $path,
            'image'       => $image,
            'json_ld'     => [$schema, $this->breadcrumbs($crumbs)],
        ]);
    }

    /* ---------------- Category ---------------- */

    public function category(string $slug): ?array
    {
        $category = Category::where('slug', $slug)->where('is_active', true)->first();
        if (! $category) {
            return null;
        }

        $published = Course::where('status', 'published')->where('category_id', $category->id);
        $count = (clone $published)->count();
        $top = (clone $published)->orderByDesc('students_count')->limit(10)->get(['slug', 'title']);

        $path = '/category/' . $category->slug;

        $list = [
            '@context'        => 'https://schema.org',
            '@type'           => 'ItemList',
            'name'            => $category->name . ' courses',
            'itemListElement' => $top->values()->map(fn ($c, $i) => [
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'url'      => $this->url('/courses/' . $c->slug),
                'name'     => $c->title,
            ])->all(),
        ];

        return $this->payload([
            'title'       => $category->meta_title ?: $category->name . ' courses',
            'description' => $category->meta_description
                ?: "Browse {$count} {$category->name} courses on " . config('app.name') . '. Learn at your own pace with recorded video lessons and lifetime access.',
            'path'        => $path,
            'json_ld'     => [
                $top->isEmpty() ? null : $list,
                $this->breadcrumbs([
                    ['name' => 'Home', 'path' => '/'],
                    ['name' => 'Courses', 'path' => '/courses'],
                    ['name' => $category->name, 'path' => $path],
                ]),
            ],
        ]);
    }

    /* ---------------- Instructor ---------------- */

    public function instructor(int $id): ?array
    {
        $instructor = User::where('id', $id)->where('role', 'instructor')->first();
        if (! $instructor) {
            return null;
        }

        $count = Course::where('status', 'published')->where('instructor_id', $id)->count();
        if ($count === 0) {
            return null; // bina published course wale instructor ka page index nahi karna
        }

        $profile = DB::table('instructor_profiles')->where('user_id', $id)->first();
        $headline = $profile->headline ?? null;
        $path = '/instructors/' . $id;
        $image = $this->absolute($instructor->avatar);

        $person = [
            '@context' => 'https://schema.org',
            '@type'    => 'Person',
            'name'     => $instructor->name,
            'url'      => $this->url($path),
        ];
        if ($headline) {
            $person['jobTitle'] = $headline;
        }
        if ($image) {
            $person['image'] = $image;
        }

        return $this->payload([
            'title'       => $headline ? "{$instructor->name}, {$headline}" : $instructor->name,
            'description' => $this->excerpt($this->plain($profile->bio ?? ''))
                ?: "{$instructor->name} teaches {$count} course" . ($count > 1 ? 's' : '') . ' on ' . config('app.name') . '.',
            'path'        => $path,
            'image'       => $image,
            'json_ld'     => [$person],
        ]);
    }

    /* ---------------- Sitemap ---------------- */

    public function sitemap(): array
    {
        return Cache::remember('seo.sitemap', 600, function () {
            $noindex = SeoPage::where('noindex', true)->pluck('page_key')->all();

            $pages = collect(self::PAGE_DEFAULTS)
                ->reject(fn ($d, $key) => in_array($key, $noindex, true))
                ->map(fn ($d) => ['path' => $d['path']])
                ->values()
                ->all();

            $courses = Course::where('status', 'published')->get(['slug', 'updated_at']);

            $categories = Category::where('is_active', true)->get(['slug', 'updated_at']);

            $instructorIds = Course::where('status', 'published')->whereNotNull('instructor_id')->distinct()->pluck('instructor_id');
            $instructors = User::whereIn('id', $instructorIds)->where('role', 'instructor')->get(['id', 'updated_at']);

            return [
                'pages'       => $pages,
                'courses'     => $courses->map(fn ($c) => ['path' => '/courses/' . $c->slug, 'lastmod' => $c->updated_at?->toIso8601String()])->all(),
                'categories'  => $categories->map(fn ($c) => ['path' => '/category/' . $c->slug, 'lastmod' => $c->updated_at?->toIso8601String()])->all(),
                'instructors' => $instructors->map(fn ($u) => ['path' => '/instructors/' . $u->id, 'lastmod' => $u->updated_at?->toIso8601String()])->all(),
            ];
        });
    }

    /* ---------------- Helpers ---------------- */

    private function payload(array $d): array
    {
        return [
            'title'       => $d['title'],
            'description' => $d['description'],
            'path'        => $d['path'],
            'canonical'   => $this->url($d['path']),
            'image'       => $d['image'] ?? null,
            'noindex'     => $d['noindex'] ?? false,
            'json_ld'     => array_values(array_filter($d['json_ld'] ?? [])),
        ];
    }

    private function url(string $path): string
    {
        $base = rtrim(config('lms.frontend_url') ?: config('app.url'), '/');

        return $base . ($path === '/' ? '' : $path);
    }

    private function absolute(?string $path): ?string
    {
        if (! $path) {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $path = ltrim($path, '/');

        return asset(Str::startsWith($path, 'storage/') ? $path : 'storage/' . $path);
    }

    private function plain(?string $html): string
    {
        $html = preg_replace('/<\/(p|div|li|h[1-6])>|<br\s*\/?>/i', ' ', (string) $html);

        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html))));
    }

    private function excerpt(string $text, int $limit = 160): string
    {
        $text = trim($text);

        return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit - 3)) . '...' : $text;
    }

    private function sellingPrice(Course $c): float
    {
        $price = (float) $c->price;
        $discount = $c->discount_price;

        return ($discount !== null && (float) $discount > 0 && (float) $discount < $price) ? (float) $discount : $price;
    }

    private function isoDuration(int $seconds): ?string
    {
        if ($seconds <= 0) {
            return null;
        }
        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);

        return 'PT' . ($h ? $h . 'H' : '') . (($m || ! $h) ? $m . 'M' : '');
    }

    private function organization(bool $withContext = true): array
    {
        $org = [
            '@type' => 'Organization',
            'name'  => config('app.name'),
            'url'   => $this->url('/'),
        ];

        return $withContext ? ['@context' => 'https://schema.org'] + $org : $org;
    }

    private function website(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type'    => 'WebSite',
            'name'     => config('app.name'),
            'url'      => $this->url('/'),
        ];
    }

    private function breadcrumbs(array $crumbs): array
    {
        return [
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => [
                '@type'    => 'ListItem',
                'position' => $i + 1,
                'name'     => $c['name'],
                'item'     => $this->url($c['path']),
            ])->all(),
        ];
    }
}