<?php

namespace App\Console\Commands;

use App\Integrations\InstagramApi;
use Illuminate\Console\Command;

class RefreshInstagramTokenCommand extends Command
{
    protected $signature = 'instagram:refresh-token';

    protected $description = 'Renueva el token de larga vida de Instagram y lo guarda en la base';

    public function handle(InstagramApi $instagramApi): int
    {
        if (! $instagramApi->isConfigured()) {
            $this->warn('No hay token de Instagram configurado. No se renueva nada.');

            return self::SUCCESS;
        }

        if (! $instagramApi->refreshToken()) {
            $this->error('No se pudo renovar el token de Instagram (¿token vencido o sin permisos?).');

            return self::FAILURE;
        }

        $this->info('Token de Instagram renovado y guardado.');

        return self::SUCCESS;
    }
}
