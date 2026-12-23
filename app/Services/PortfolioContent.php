<?php

namespace App\Services;

use App\Models\Course;
use App\Models\InstagramPost;
use App\Models\Post;
use App\Models\Project;
use App\Models\SiteStat;
use App\Models\SocialLink;
use App\Models\StackGroup;
use App\Models\Video;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class PortfolioContent
{
    private const PREFIX = 'portfolio.';

    /** Destacado + 6 secundarios. */
    private const YOUTUBE_LIMIT = 7;

    private const TWITCH_LIMIT = 6;

    /**
     * All cached portfolio collections, keyed by cache key.
     */
    public static function flush(): void
    {
        Cache::delete(self::PREFIX.'stats');
        Cache::delete(self::PREFIX.'stack_groups');
        Cache::delete(self::PREFIX.'courses');
        Cache::delete(self::PREFIX.'projects');
        Cache::delete(self::PREFIX.'youtube_videos');
        Cache::delete(self::PREFIX.'twitch_videos');
        Cache::delete(self::PREFIX.'socials');
        Cache::delete(self::PREFIX.'posts');
        Cache::delete(self::PREFIX.'instagram_posts');
    }

    /** @return Collection<int, InstagramPost> */
    public static function instagramPosts(): Collection
    {
        return Cache::rememberForever(self::PREFIX.'instagram_posts', fn () => InstagramPost::query()->visible()->limit(12)->get());
    }

    /** @return Collection<int, Post> */
    public static function posts(): Collection
    {
        return Cache::rememberForever(self::PREFIX.'posts', fn () => Post::query()->visible()->limit(6)->get());
    }

    /** @return Collection<int, SiteStat> */
    public static function stats(): Collection
    {
        return Cache::rememberForever(self::PREFIX.'stats', fn () => SiteStat::query()->published()->get());
    }

    /** @return Collection<int, StackGroup> */
    public static function stackGroups(): Collection
    {
        return Cache::rememberForever(self::PREFIX.'stack_groups', fn () => StackGroup::query()->publishedWithTools()->get());
    }

    /** @return Collection<int, Course> */
    public static function courses(): Collection
    {
        return Cache::rememberForever(self::PREFIX.'courses', fn () => Course::query()->published()->get());
    }

    /** @return Collection<int, Project> */
    public static function projects(): Collection
    {
        return Cache::rememberForever(self::PREFIX.'projects', fn () => Project::query()->published()->get());
    }

    /** @return Collection<int, Video> */
    public static function youtubeVideos(): Collection
    {
        return Cache::rememberForever(self::PREFIX.'youtube_videos', fn () => self::latestVideos('youtube', self::YOUTUBE_LIMIT));
    }

    /** @return Collection<int, Video> */
    public static function twitchVideos(): Collection
    {
        return Cache::rememberForever(self::PREFIX.'twitch_videos', fn () => self::latestVideos('twitch', self::TWITCH_LIMIT));
    }

    /** @return Collection<int, SocialLink> */
    public static function socials(): Collection
    {
        return Cache::rememberForever(self::PREFIX.'socials', fn () => SocialLink::query()->published()->get());
    }

    /**
     * Destacados primero, después el orden manual del panel y, a igual orden
     * (los sincronizados quedan todos en sort = 0), los más recientes.
     *
     * @return Collection<int, Video>
     */
    private static function latestVideos(string $platform, int $limit): Collection
    {
        return Video::query()
            ->where('platform', $platform)
            ->where('is_published', true)
            ->orderByDesc('is_featured')
            ->orderBy('sort')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }
}
