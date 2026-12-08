<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Spanish strings for local_chatbot.
 *
 * @package    local_chatbot
 * @copyright  2026 Matias
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['apitoken'] = 'Token de acceso (JWT)';
$string['apitoken_desc'] = 'JWT que genera el backend con «php artisan moodle:token». Moodle lo envía como «Authorization: Bearer» en cada llamada. Trátalo como una contraseña.';
$string['authheading'] = 'Autenticación';
$string['cachedef_ticketoptions'] = 'Prioridades y categorías de tickets obtenidas del backend';
$string['categoriesurl'] = 'URL del servicio de categorías';
$string['categoriesurl_desc'] = 'URL completa (GET) que devuelve {"categories":[{"id","name"}]}, p. ej. https://api.ejemplo.com/api/moodle/categories. Vacía = valores de prueba.';
$string['category_access'] = 'Acceso y login';
$string['category_general'] = 'General';
$string['chatbot:use'] = 'Usar el widget de chat de soporte';
$string['chaturl'] = 'URL del servicio de enviar mensaje';
$string['chaturl_desc'] = 'URL completa del servicio que recibe los mensajes del chat, p. ej. https://api.ejemplo.com/chat. Déjala vacía para usar el modo eco (solo pruebas).';
$string['close'] = 'Cerrar chat';
$string['contactlink'] = '¿No encuentras tu problema?';
$string['error'] = 'Lo sentimos, ocurrió un error. Inténtalo de nuevo.';
$string['inputlabel'] = 'Escribe tu mensaje';
$string['inputplaceholder'] = 'Escribe tu mensaje…';
$string['launcher'] = 'Abrir chat de soporte';
$string['online'] = 'En línea';
$string['pluginname'] = 'Chatbot de soporte';
$string['prioritiesurl'] = 'URL del servicio de prioridades';
$string['prioritiesurl_desc'] = 'URL completa (GET) que devuelve {"priorities":[{"id","name"}]}, p. ej. https://api.ejemplo.com/api/moodle/priorities. Vacía = valores de prueba.';
$string['priority_high'] = 'Alta';
$string['priority_low'] = 'Baja';
$string['priority_medium'] = 'Media';
$string['privacy:metadata'] = 'El plugin Chatbot de soporte no almacena datos personales.';
$string['privacy:metadata:chatbot_backend'] = 'Los mensajes y datos de contacto se envían al backend externo del chatbot de soporte, que guarda las conversaciones y los tickets.';
$string['privacy:metadata:chatbot_backend:description'] = 'La descripción del problema escrita en el formulario de soporte.';
$string['privacy:metadata:chatbot_backend:email'] = 'El correo de contacto escrito en el formulario de soporte.';
$string['privacy:metadata:chatbot_backend:lang'] = 'El idioma del usuario.';
$string['privacy:metadata:chatbot_backend:messages'] = 'Los mensajes que el usuario escribe en el chat y las respuestas.';
$string['privacy:metadata:chatbot_backend:name'] = 'El nombre completo del usuario.';
$string['privacy:metadata:chatbot_backend:userid'] = 'El ID del usuario.';
$string['reset'] = 'Reiniciar conversación';
$string['send'] = 'Enviar';
$string['servicesheading'] = 'Servicios';
$string['ticketcancel'] = 'Cancelar';
$string['ticketcategory'] = 'Categoría';
$string['ticketci'] = 'Cédula de identidad (CI)';
$string['ticketciconflict'] = 'El CI y el correo no pertenecen a la misma persona. Revisa que sean correctos.';
$string['ticketcta'] = 'Abrir un ticket de soporte';
$string['ticketdescription'] = 'Describe tu problema';
$string['ticketemail'] = 'Tu correo';
$string['ticketerror'] = 'No pudimos enviar tu mensaje. Inténtalo de nuevo.';
$string['ticketfieldrequired'] = 'Este campo es obligatorio.';
$string['ticketfieldselect'] = 'Selecciona una opción.';
$string['ticketfirstname'] = 'Nombre';
$string['ticketfixfields'] = 'Revisa los campos marcados.';
$string['ticketintro'] = 'Cuéntanos qué te pasa y te responderemos por correo.';
$string['ticketinvalidci'] = 'Escribe un CI válido (de 4 a 30 letras, números o guiones).';
$string['ticketinvalidemail'] = 'Escribe un correo válido.';
$string['ticketlastname'] = 'Apellido';
$string['ticketok'] = '¡Gracias! Recibimos tu mensaje y te contactaremos por correo.';
$string['ticketpriority'] = 'Prioridad';
$string['ticketrestart'] = 'Iniciar de nuevo';
$string['ticketrestartprompt'] = '¿Quieres iniciar una nueva conversación?';
$string['ticketselect'] = 'Selecciona…';
$string['ticketsend'] = 'Enviar';
$string['ticketsubject'] = 'Asunto';
$string['ticketurl'] = 'URL del servicio de abrir ticket';
$string['ticketurl_desc'] = 'URL completa del servicio que recibe los tickets de soporte, p. ej. https://api.ejemplo.com/tickets.';
$string['ticketusertype'] = 'Tipo de usuario';
$string['title'] = 'Soporte';
$string['usertype_student'] = 'Estudiante';
$string['usertype_teacher'] = 'Docente';
$string['welcome_default'] = '¡Hola! ¿En qué podemos ayudarte hoy?';
