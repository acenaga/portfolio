<?php

use App\Models\InstagramPost;
use App\Settings\InstagramSettings;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

test('instagram sync mirrors graph api posts', function () {
    Http::fake([
        'graph.instagram.com/*' => Http::response([
            'data' => [
                [
                    'id' => 'ig_1',
                    'media_type' => 'VIDEO',
                    'caption' => 'El reelazo',
                    'media_url' => 'https://video.mp4',
                    'thumbnail_url' => 'https://video-thumb.jpg',
                    'permalink' => 'https://instagram.com/reel/ig_1',
                    'timestamp' => '2026-04-15T10:00:00-03:00',
                    'like_count' => 12400,
                    'comments_count' => 342,
                ],
                [
                    'id' => 'ig_2',
                    'media_type' => 'CAROUSEL_ALBUM',
                    'permalink' => 'https://instagram.com/p/ig_2',
                    'timestamp' => '2026-04-10T10:00:00-03:00',
                ],
            ],
        ]),
    ]);
    config()->set('portfolio.instagram.user_id', '17841400000000000');
    config()->set('portfolio.instagram.access_token', 'tok');

    $this->artisan('instagram:sync')->assertSuccessful();

    $reel = InstagramPost::query()->where('external_id', 'ig_1')->firstOrFail();
    $carousel = InstagramPost::query()->where('external_id', 'ig_2')->firstOrFail();

    expect($reel->isVideo())->toBeTrue()
        ->and($reel->like_count)->toBe(12400)
        ->and($reel->thumbnail_url)->toBe('https://video-thumb.jpg')
        ->and($carousel->isCarousel())->toBeTrue()
        ->and($carousel->media_url)->toBeNull()
        ->and(InstagramPost::count())->toBe(2);
});

test('instagram sync does nothing without credentials', function () {
    $this->artisan('instagram:sync')->assertSuccessful();

    expect(InstagramPost::count())->toBe(0);
});

test('home page renders instagram posts from the mirror', function () {
    InstagramPost::query()->create([
        'external_id' => 'ig_home',
        'media_type' => 'IMAGE',
        'media_url' => 'https://media.jpg',
        'permalink' => 'https://instagram.com/p/ig_home',
        'like_count' => 2100,
        'comments_count' => 45,
        'published_at' => now()->subDays(2),
    ]);

    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertSee('https://instagram.com/p/ig_home', false);
    $response->assertSee('https://media.jpg', false);
    $response->assertSee('2K', false);
});

test('instagram refresh token stores the renewed token in the database', function () {
    Http::fake([
        'graph.instagram.com/refresh_access_token*' => Http::response([
            'access_token' => 'token-renovado',
            'token_type' => 'bearer',
            'expires_in' => 5184000,
        ]),
    ]);
    config()->set('portfolio.instagram.access_token', 'token-del-env');

    $this->artisan('instagram:refresh-token')
        ->doesntExpectOutputToContain('token-renovado')
        ->assertSuccessful();

    expect(app(InstagramSettings::class)->access_token)->toBe('token-renovado');

    Http::assertSent(fn (Request $request): bool => str_starts_with($request->url(), 'https://graph.instagram.com/refresh_access_token')
        && $request['access_token'] === 'token-del-env');
});

test('instagram sync prefers the stored token over the env one', function () {
    Http::fake(['graph.instagram.com/*' => Http::response(['data' => []])]);
    config()->set('portfolio.instagram.access_token', 'token-del-env');

    $settings = app(InstagramSettings::class);
    $settings->access_token = 'token-guardado';
    $settings->save();

    $this->artisan('instagram:sync')->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request['access_token'] === 'token-guardado');
});

test('home page keeps rendering instagram posts read back from a serialized cache', function () {
    config()->set('cache.stores.array.serialize', true);
    Cache::forgetDriver('array');

    InstagramPost::query()->create([
        'external_id' => 'ig_cache',
        'media_type' => 'VIDEO',
        'thumbnail_url' => 'https://thumb-cache.jpg',
        'permalink' => 'https://instagram.com/reel/ig_cache',
        'published_at' => now()->subDay(),
    ]);

    $this->get(route('home'))->assertOk();

    // La segunda visita lee el espejo desde la cache serializada.
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('https://thumb-cache.jpg', false);
});

test('instagram sync stores signed cdn urls longer than 255 characters', function () {
    $longUrl = 'https://scontent.cdninstagram.com/v/t51.2885-15/foto.jpg?'.str_repeat('oh=abc123&', 40);

    Http::fake([
        'graph.instagram.com/*' => Http::response([
            'data' => [[
                'id' => 'ig_long',
                'media_type' => 'IMAGE',
                'media_url' => $longUrl,
                'permalink' => 'https://instagram.com/p/ig_long',
                'timestamp' => '2026-04-15T10:00:00-03:00',
            ]],
        ]),
    ]);
    config()->set('portfolio.instagram.access_token', 'tok');

    $this->artisan('instagram:sync')->assertSuccessful();

    expect(InstagramPost::query()->where('external_id', 'ig_long')->value('media_url'))->toBe($longUrl);
});
