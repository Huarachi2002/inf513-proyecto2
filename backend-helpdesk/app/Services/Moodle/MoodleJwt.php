<?php

namespace App\Services\Moodle;

use RuntimeException;

class MoodleJwt
{
    private const ALGORITHM = 'HS256';

    public function issue(int $validDays): string
    {
        $now = time();
        $payload = [
            'iss' => config('moodle.jwt_issuer'),
            'aud' => config('moodle.jwt_audience'),
            'iat' => $now,
            'exp' => $now + $validDays * 86400,
        ];
        $unsigned = $this->encode(['alg' => self::ALGORITHM, 'typ' => 'JWT']) . '.' . $this->encode($payload);

        return $unsigned . '.' . $this->base64UrlEncode($this->sign($unsigned));
    }

    public function isValid(string $token): bool
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return false;
        }
        [$header, $payload, $signature] = $parts;

        if (!hash_equals($this->base64UrlEncode($this->sign($header . '.' . $payload)), $signature)) {
            return false;
        }

        $claims = $this->decode($payload);
        $headerClaims = $this->decode($header);

        return ($headerClaims['alg'] ?? null) === self::ALGORITHM
            && ($claims['iss'] ?? null) === config('moodle.jwt_issuer')
            && ($claims['aud'] ?? null) === config('moodle.jwt_audience')
            && ($claims['exp'] ?? 0) > time();
    }

    private function sign(string $unsigned): string
    {
        $secret = (string) config('moodle.jwt_secret');
        if ($secret === '') {
            throw new RuntimeException('MOODLE_JWT_SECRET no está configurado.');
        }
        return hash_hmac('sha256', $unsigned, $secret, true);
    }

    private function encode(array $data): string
    {
        return $this->base64UrlEncode(json_encode($data));
    }

    private function decode(string $segment): array
    {
        $decoded = json_decode((string) base64_decode(strtr($segment, '-_', '+/')), true);
        return is_array($decoded) ? $decoded : [];
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
