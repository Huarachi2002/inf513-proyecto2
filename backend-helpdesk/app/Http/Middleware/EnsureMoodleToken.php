<?php

namespace App\Http\Middleware;

use App\Services\Moodle\MoodleJwt;
use Closure;
use Illuminate\Http\Request;

class EnsureMoodleToken
{
    private MoodleJwt $jwt;

    public function __construct(MoodleJwt $jwt)
    {
        $this->jwt = $jwt;
    }

    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (!$token || !$this->jwt->isValid($token)) {
            return response()->json(['message' => 'Token de Moodle inválido o vencido.'], 401);
        }

        return $next($request);
    }
}
