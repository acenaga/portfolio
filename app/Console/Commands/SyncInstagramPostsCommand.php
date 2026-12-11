<?php

namespace App\Console\Commands;

use App\Integrations\InstagramApi;
use App\Models\InstagramPost;
use Illuminate\Console\Command;
use Illuminate\Support\Arr;

class SyncInstagramPostsCommand extends Command
{
    protected $signature = 'instagram:sync';

    protected $description = 'Sincroniza los posts de Instagram (Graph API) al espejo local';

    public function handle(InstagramApi $instagramApi): int
    {
        if (! $instagramApi->isConfigured()) {
            $this->warn('No hay token de Instagram configurado (INSTAGRAM_ACCESS_TOKEN). No se sincroniza nada.');

            return self::SUCCESS;
        }

        $synced = 0;

        foreach ($instagramApi->posts() as $data) {
            InstagramPost::query()->updateOrCreate(
                Arr::only($data, ['external_id']),
                [
                    ...Arr::except($data, ['external_id']),
                    'fetched_at' => now(),
                ],
            );

            $synced++;
        }

        $this->info("Posts de Instagram sincronizados: {$synced}");

        return self::SUCCESS;
    }
}
