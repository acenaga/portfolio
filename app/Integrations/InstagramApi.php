<?php

namespace App\Integrations;

use App\Settings\InstagramSettings;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

/**
 * Cliente de la API de Instagram con inicio de sesión de Instagram (graph.instagram.com):
 * últimos posts de la cuenta profesional y renovación del token de larga vida.
 *
 * El token vive en InstagramSettings (encriptado en la base). INSTAGRAM_ACCESS_TOKEN
 * del env solo se usa como valor inicial, hasta la primera renovación.
 */
final class InstagramApi
{
    private const BASE_URL = 'https://graph.instagram.com';

    private const GRAPH_VERSION = 'v21.0';

    public function __construct(private readonly InstagramSettings $settings) {}

    public function token(): string
    {
        return (string) ($this->settings->access_token ?: config('portfolio.instagram.access_token'));
    }

    public function isConfigured(): bool
    {
        return $this->token() !== '';
    }

    /** @return Collection<int, array<string, mixed>> */
    public function posts(int $limit = 12): Collection
    {
        if (! $this->isConfigured()) {
            return collect();
        }

        // Sin INSTAGRAM_USER_ID se usa la cuenta dueña del token.
        $userId = (string) config('portfolio.instagram.user_id') ?: 'me';

        $response = $this->client()
            ->get(self::GRAPH_VERSION.'/'.$userId.'/media', [
                'fields' => 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp,like_count,comments_count',
                'limit' => $limit,
                'access_token' => $this->token(),
            ])
            ->json('data') ?? [];

        return collect($response)
            ->filter(fn (array $item): bool => ! empty($item['id']))
            ->map(fn (array $item): array => [
                'external_id' => $item['id'],
                'media_type' => $item['media_type'] ?? 'IMAGE',
                'caption' => $item['caption'] ?? null,
                'media_url' => $item['media_url'] ?? null,
                'thumbnail_url' => $item['thumbnail_url'] ?? null,
                'permalink' => $item['permalink'] ?? '',
                'like_count' => $item['like_count'] ?? null,
                'comments_count' => $item['comments_count'] ?? null,
                'published_at' => $item['timestamp'] ?? null,
            ]);
    }

    /**
     * Renueva el token de larga vida (caduca a los ~60 días) y lo guarda en la base.
     * Devuelve true si se renovó.
     */
    public function refreshToken(): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $newToken = $this->client()
            ->get('refresh_access_token', [
                'grant_type' => 'ig_refresh_token',
                'access_token' => $this->token(),
            ])
            ->json('access_token');

        if (empty($newToken)) {
            return false;
        }

        $this->settings->access_token = $newToken;
        $this->settings->save();

        return true;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl(self::BASE_URL)->acceptJson()->throw();
    }
}
