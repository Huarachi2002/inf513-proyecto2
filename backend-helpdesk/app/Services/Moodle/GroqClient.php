<?php

namespace App\Services\Moodle;

use Illuminate\Support\Facades\Http;

class GroqClient
{
    private const TEMPERATURE = 0.4;
    private const MAX_TOKENS = 600;

    public function isConfigured(): bool
    {
        return (string) config('groq.api_key') !== '';
    }

    public function complete(array $messages): string
    {
        $response = Http::withToken(config('groq.api_key'))
            ->acceptJson()
            ->timeout(config('groq.timeout'))
            ->post(config('groq.url'), [
                'model'       => config('groq.model'),
                'messages'    => $messages,
                'temperature' => self::TEMPERATURE,
                'max_tokens'  => self::MAX_TOKENS,
                'response_format' => ['type' => 'json_object'],
            ])
            ->throw();

        return trim((string) $response->json('choices.0.message.content'));
    }
}
