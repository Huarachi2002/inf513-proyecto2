<?php

namespace App\Services\Moodle;

use App\Exceptions\MoodleRequesterConflictException;
use App\Models\Rol;
use App\Models\User;

class MoodleRequesterResolver
{
    private const ROLE_BY_USER_TYPE = [
        'teacher' => 'DOCENTE',
        'student' => 'ESTUDIANTE',
        'visitor' => 'VISITANTE',
    ];

    public function resolve(array $ticketData): User
    {
        $byCi = User::find($ticketData['ci']);
        $byEmail = User::whereRaw('LOWER(correo) = ?', [mb_strtolower($ticketData['email'])])->first();

        if ($byCi || $byEmail) {
            return $this->requireSamePerson($byCi, $byEmail);
        }

        return User::create([
            'ci'          => $ticketData['ci'],
            'rol_id'      => Rol::where('nombre', self::ROLE_BY_USER_TYPE[$ticketData['userType']])->value('id'),
            'nombre'      => $ticketData['firstName'],
            'apellido'    => $ticketData['lastName'],
            'correo'      => $ticketData['email'],
            'contrasenia' => null,
            'sesion'      => false,
            'activo'      => true,
        ]);
    }

    private function requireSamePerson(?User $byCi, ?User $byEmail): User
    {
        if (!$byCi || !$byEmail || $byCi->ci !== $byEmail->ci) {
            throw new MoodleRequesterConflictException('El CI y el correo no pertenecen a la misma persona.');
        }

        return $byCi;
    }
}
