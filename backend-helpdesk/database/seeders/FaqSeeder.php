<?php

namespace Database\Seeders;

use App\Models\Faq;
use Illuminate\Database\Seeder;

class FaqSeeder extends Seeder
{
    public function run()
    {
        $faqs = [
            [
                'pregunta'  => '¿Qué hago si olvidé mi contraseña?',
                'respuesta' => 'En la página de inicio de sesión pulsa "¿Olvidó su nombre de usuario o contraseña?", escribe tu usuario o correo y te enviaremos un enlace para crear una contraseña nueva.',
            ],
            [
                'pregunta'  => '¿Cómo cambio mi contraseña?',
                'respuesta' => 'Inicia sesión, abre el menú de tu perfil, entra en Preferencias, luego en "Cambiar contraseña", escribe la actual y la nueva dos veces y guarda.',
            ],
            [
                'pregunta'  => '¿Por qué no veo mi materia recién inscrita?',
                'respuesta' => 'La matriculación puede tardar unas horas en reflejarse. Cierra sesión y vuelve a entrar y revisa "Mis cursos".',
            ],
            [
                'pregunta'  => 'Mi cuenta está bloqueada, ¿qué hago?',
                'respuesta' => 'Tras varios intentos fallidos la cuenta se bloquea temporalmente. Espera unos minutos y vuelve a intentar, o restablece tu contraseña desde el enlace de recuperación.',
            ],
            [
                'pregunta'  => 'No me llega el correo de recuperación',
                'respuesta' => 'Revisa la carpeta de spam y verifica que escribiste el correo con el que te registraste. Si pasados 10 minutos no llega, vuelve a intentarlo con tu correo registrado.',
            ],
        ];

        foreach ($faqs as $faq) {
            Faq::updateOrCreate(['pregunta' => $faq['pregunta']], $faq + ['activo' => true]);
        }
    }
}
