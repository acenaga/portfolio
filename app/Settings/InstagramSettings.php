<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Token de larga vida de Instagram, guardado en la base para que
 * instagram:refresh-token pueda renovarlo sin tocar el .env.
 */
class InstagramSettings extends Settings
{
    public ?string $access_token = null;

    public static function group(): string
    {
        return 'instagram';
    }

    /** @return array<int, string> */
    public static function encrypted(): array
    {
        return ['access_token'];
    }
}
