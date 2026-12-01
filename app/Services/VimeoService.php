<?php

namespace App\Services;

use App\Exceptions\VideoHostException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class VimeoService
{
    private const API = 'https://api.vimeo.com';

    private function client(): PendingRequest
    {
        $token = config('services.vimeo.access_token');

        if (blank($token)) {
            Log::error('Vimeo access token is not configured.');
            throw new VideoHostException('Video hosting is not set up yet.', 503);
        }

        // Accept header Vimeo ke API version ke liye, isliye acceptJson() nahi lagaya
        return Http::withToken($token)
            ->withHeaders(['Accept' => 'application/vnd.vimeo.*+json;version=3.4'])
            ->timeout(20)
            ->baseUrl(self::API);
    }

    /** Request bhejo aur sabse common galtiyon ko saaf message me badlo */
    private function send(callable $call): Response
    {
        try {
            $response = $call($this->client());
        } catch (ConnectionException $e) {
            Log::error('Vimeo unreachable', ['error' => $e->getMessage()]);
            throw new VideoHostException('Could not reach the video host.', 502, $e);
        }

        if (in_array($response->status(), [401, 403], true)) {
            Log::error('Vimeo rejected the token or its scopes', ['status' => $response->status(), 'body' => $response->json()]);
            throw new VideoHostException('Video hosting is not set up correctly.', 503);
        }

        if ($response->status() === 429) {
            throw new VideoHostException('The video host is busy. Please try again in a minute.', 503);
        }

        return $response;
    }

    /**
     * Vimeo par naya video banao (TUS upload ke liye). Browser file seedha upload_link par bhejta h.
     * Video hamesha "Vimeo se chhupa hua + sirf apne domains me embed" privacy ke saath banta h.
     *
     * @return array{video_id: string, upload_link: string}
     */
    public function createUpload(int $sizeBytes, string $title): array
    {
        $response = $this->send(fn (PendingRequest $c) => $c->post('/me/videos', [
            'upload'  => ['approach' => 'tus', 'size' => $sizeBytes],
            'name'    => mb_substr($title, 0, 128),
            'privacy' => [
                'view'  => config('services.vimeo.view_privacy', 'disable'),
                'embed' => 'whitelist',
            ],
        ]));

        if ($response->failed()) {
            Log::error('Vimeo create video failed', ['status' => $response->status(), 'body' => $response->json()]);

            $text = strtolower(json_encode($response->json()) ?: '');

            if (str_contains($text, 'quota')) {
                throw new VideoHostException('Your Vimeo upload space is full.', 502);
            }
            if (str_contains($text, 'privacy')) {
                throw new VideoHostException('Vimeo did not accept the privacy settings. Check your Vimeo plan and VIMEO_VIEW_PRIVACY.', 502);
            }

            throw new VideoHostException('The video host rejected the request.', 502);
        }

        $uri = (string) $response->json('uri');
        $link = $response->json('upload.upload_link');

        if (! preg_match('#^/videos/(\d+)$#', $uri, $m) || blank($link)) {
            Log::error('Vimeo returned an unexpected create-video answer', ['body' => $response->json()]);
            throw new VideoHostException('The video host returned an unexpected answer.', 502);
        }

        $this->allowDomains($m[1]);

        return ['video_id' => $m[1], 'upload_link' => $link];
    }

    /** Sirf apne domains par embed chale (Vimeo privacy.embed = whitelist ke saath kaam karta h) */
    private function allowDomains(string $videoId): void
    {
        $domains = array_filter(array_map('trim', explode(',', (string) config('services.vimeo.embed_domains'))));

        foreach ($domains as $domain) {
            try {
                $response = $this->client()->put("/videos/{$videoId}/privacy/domains/" . rawurlencode($domain));

                if ($response->failed()) {
                    Log::warning('Vimeo domain whitelist failed', ['video_id' => $videoId, 'domain' => $domain, 'status' => $response->status()]);
                }
            } catch (Throwable $e) {
                Log::warning('Vimeo domain whitelist error', ['video_id' => $videoId, 'domain' => $domain, 'error' => $e->getMessage()]);
            }
        }
    }

    /** Video ki details (status, duration). Vimeo par nahi mila to null */
    public function getVideo(string $videoId): ?array
    {
        $response = $this->send(fn (PendingRequest $c) => $c->get('/videos/' . rawurlencode($videoId), [
            'fields' => 'uri,status,duration,upload.status,transcode.status',
        ]));

        if ($response->status() === 404) {
            return null;
        }

        if ($response->failed()) {
            Log::error('Vimeo get video failed', ['status' => $response->status(), 'video_id' => $videoId]);
            throw new VideoHostException('Could not read the video status.', 502);
        }

        return $response->json();
    }

    /** Best effort: fail ho to bas log hota h, lesson ka kaam nahi rukta */
    public function deleteVideo(string $videoId): void
    {
        try {
            $response = $this->client()->delete('/videos/' . rawurlencode($videoId));

            if ($response->failed() && $response->status() !== 404) {
                Log::warning('Vimeo delete video failed', ['status' => $response->status(), 'video_id' => $videoId]);
            }
        } catch (Throwable $e) {
            Log::warning('Vimeo delete video error', ['video_id' => $videoId, 'error' => $e->getMessage()]);
        }
    }

    /**
     * Vimeo ke fields -> hamare lessons.video_status (uploading | processing | ready | failed).
     * Vimeo transcode ka webhook nahi deta, isliye isse baar baar poochna padta h.
     */
    public function mapStatus(array $video): string
    {
        $status = $video['status'] ?? null;
        $upload = $video['upload']['status'] ?? null;
        $transcode = $video['transcode']['status'] ?? null;

        if ($upload === 'error' || $transcode === 'error'
            || in_array($status, ['uploading_error', 'transcoding_error', 'quota_exceeded', 'total_cap_exceeded'], true)) {
            return 'failed';
        }

        if ($transcode === 'complete') {
            return 'ready';
        }

        if ($upload === 'in_progress' || $status === 'uploading') {
            return 'uploading';
        }

        return 'processing';
    }
}