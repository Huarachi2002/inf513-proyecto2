# local_chatbot

Widget flotante de chat de soporte para Moodle 5.1. Aparece en todas las páginas para usuarios con sesión. Moodle solo transporta: el backend externo (p. ej. NestJS) guarda las conversaciones por sesión, redacta las respuestas y recibe los tickets.

## Configuración
Administración del sitio > Extensiones > Extensiones locales > Chatbot de soporte:

**Servicios**
- **URL del servicio de enviar mensaje**: URL completa (p. ej. `https://api.ejemplo.com/chat`). Vacía = modo eco de pruebas (el chat responde con el mismo texto; escribe `fallback` para ver el formulario de ticket).
- **URL del servicio de abrir ticket**: URL completa (p. ej. `https://api.ejemplo.com/tickets`).
- **URL del servicio de prioridades** y **URL del servicio de categorías**: URLs completas (GET) con las listas del formulario de ticket. Vacías = valores de prueba.

**Autenticación**
- **Token de acceso (JWT)**: lo genera el backend (`php artisan moodle:token`); Moodle lo envía como `Authorization: Bearer` en cada llamada. Trátalo como una contraseña.

Si el backend corre en localhost, permite el host y el puerto en Administración > Seguridad > Seguridad HTTP.

Valores fijos (no configurables): mensajes de hasta 1000 caracteres, timeout de 60 s (mensajes) y 90 s (tickets). No hay límite de frecuencia.

## Autenticación hacia el backend
`Authorization: Bearer <jwt>` con el token de servicio configurado (el backend lo firma, p. ej. HS256, con `iss`, `aud=chatbot-api` y `exp`). El backend valida firma, `aud`, `iss` y `exp`. Moodle no envía datos del usuario en el token; el backend identifica cada conversación por `sessionId`.

## Contrato de los servicios
**Enviar mensaje** · `POST {chaturl}`
```json
{ "message": "texto (máx. 1000)", "sessionId": "uuid de la conversación" }
```
Respuesta: `{ "reply": "texto", "fallback": false }`. `fallback: true` indica que el bot no tiene respuesta: el chat despliega el formulario de ticket. El backend guarda cada mensaje por `sessionId` y arma el contexto con ese historial (Moodle no lo reenvía).

**Prioridades** · `GET {prioritiesurl}` → `{ "priorities": [{ "id": "1", "name": "Baja" }] }`
**Categorías** · `GET {categoriesurl}` → `{ "categories": [{ "id": "1", "name": "Acceso" }] }`
Moodle las guarda en caché 5 min. `id` solo admite letras, números, `-` y `_`. Moodle rechaza tickets cuya prioridad o categorías no estén en estas listas.

**Correo y tipo de usuario**: los obtiene Moodle de la sesión (correo del perfil; `teacher` si el usuario tiene un rol docente en algún curso, `student` si tiene rol estudiante). Si Moodle lo detecta, el formulario los muestra bloqueados y el servidor los calcula; si no (visitantes u otros roles), la persona elige Docente o Estudiante en un selector segmentado.

**CI, nombre y apellido**: con sesión, el CI sale del campo «Número de ID» (`idnumber`) del perfil de Moodle y no se pide; si el perfil no lo tiene (o los visitantes), la persona lo escribe. Nombre y apellido salen del perfil. El backend exige que CI y correo pertenezcan a la misma persona: si el CI existe, el correo debe ser el suyo; si no existe, el correo no puede estar registrado con otro CI; si ninguno existe, crea al usuario. En caso contrario responde 422.

**Abrir ticket** · `POST {ticketurl}`
```json
{
  "sessionId": "uuid", "subject": "máx. 150", "email": "correo@dominio.com",
  "ci": "4 a 30 letras, números o guiones", "firstName": "máx. 100", "lastName": "máx. 100",
  "userType": "teacher | student", "priorityId": "1", "categoryIds": ["1"],
  "description": "mensaje (máx. 2000)"
}
```
Respuesta: `{ "ok": true }`.

## Chat
- Formulario de ticket (asunto, CI, nombre, apellido, correo, tipo de usuario, prioridad, categoría y mensaje) dentro del chat: se despliega con `fallback: true` y con el enlace "¿No encuentras tu problema?", siempre visible.
- La conversación se conserva al navegar entre páginas de Moodle (`sessionStorage`); "reiniciar" crea una sesión nueva.

## Privacidad
Moodle no guarda mensajes ni tickets; se envían al backend externo (declarado en `classes/privacy/provider.php`). La exportación y el borrado de esos datos deben gestionarse en el backend.

## Desarrollo
`npm install` y `npm run build` (compila `ts/` → `amd/src/` y genera `amd/build/`). `npm run package` crea `dist/chatbot.zip`. Los iconos son de Font Awesome, incluido en Moodle.

## Datos de prueba (solo desarrollo)
`php public/local/chatbot/cli/seed_demo.php` crea el curso `DEMO101` y los usuarios `docente` y `estudiante` (la contraseña está en el script). Es idempotente.
