<?php

namespace App\Console\Commands;

use App\Services\Moodle\MoodleJwt;
use Illuminate\Console\Command;

class GenerarTokenMoodleCommand extends Command
{
    protected $signature = 'moodle:token {--days= : Días de validez (por defecto MOODLE_TOKEN_DAYS)}';

    protected $description = 'Genera el JWT que el plugin local_chatbot de Moodle envía a /api/moodle/*';

    public function handle(MoodleJwt $jwt): int
    {
        if ((string) config('moodle.jwt_secret') === '') {
            $this->error('Define MOODLE_JWT_SECRET en el .env antes de generar el token.');
            return self::FAILURE;
        }

        $days = (int) ($this->option('days') ?: config('moodle.token_days'));
        $this->info("Token válido por {$days} días. Pégalo en el ajuste apitoken del plugin:");
        $this->line($jwt->issue($days));

        return self::SUCCESS;
    }
}
