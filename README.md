# Sistema de Mesa de Ayuda y Soporte Técnico (Helpdesk UAGRM)

Sistema integral de gestión de incidencias, soporte técnico con chatbot inteligente y analítica de métricas SLA para el Campus Virtual.

---

## 🏛️ Arquitectura del Proyecto

El repositorio está estructurado en tres proyectos desacoplados e independientes:

* **[Backend (Laravel API)](backend-helpdesk/README.md)**: API RESTful construida con Laravel 8, base de datos PostgreSQL, autenticación Sanctum, State Pattern para el ciclo de vida del ticket, modelo simplificado de asignaciones técnicas (`ticket_asignaciones`), bot de FAQs con Groq, recepción de respuestas por correo (IMAP) y políticas institucionales globales de notificación.
* **[Frontend (React + Vite)](frontend-helpdesk/README.md)**: SPA interactiva construida con React 19, Vite, PrimeReact, Zustand y navegación dinámica adaptada por permisos de rol (Administrador vs. Técnico de Soporte).
* **[Plugin Moodle (`local_chatbot`)](moodle-plugin/README.md)**: Widget flotante de chatbot y apertura de tickets para Moodle 5.1.8 conectado a los endpoints `/api/moodle/*` del backend mediante JWT.

---

## ⚡ Guía Rápida para Levantar el Proyecto en Cualquier Momento

Para operar el entorno completo en desarrollo se utilizan **4 terminales** (el Backend usa **PHP 8.1 / XAMPP** en el puerto `8000` y Moodle 5.1.8 usa **PHP 8.4 portable** en el puerto `8080`):

### Terminal 1 — Backend API (Puerto `8000`)

**Primera vez o después de un `git pull`:**
```powershell
cd backend-helpdesk
composer install
cp .env.example .env           # Configurar BD PostgreSQL, correo, MOODLE_JWT_SECRET y GROQ_API_KEY
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan db:seed --class=FaqSeeder   # Carga las FAQs activas que usa el bot de Moodle
php artisan moodle:token                # Genera el JWT para pegarlo en la configuración del plugin en Moodle
```

**Levantar en el día a día:**
```powershell
cd backend-helpdesk
php artisan serve --port=8000
```
> La API responderá en: **`http://127.0.0.1:8000`**

---

### Terminal 2 — Scheduler del Backend (Correos Entrantes y Recordatorios)

Necesario para que las **respuestas que envían los solicitantes por correo electrónico** ingresen automáticamente al hilo del ticket cada minuto (y para recordatorios programados):
```powershell
cd backend-helpdesk
php artisan schedule:work
```
*(Si quieres forzar la lectura inmediata de correos sin esperar 1 minuto: `php artisan tickets:procesar-correos`).*

---

### Terminal 3 — Frontend Helpdesk (Puerto `5173`)
```powershell
cd frontend-helpdesk
npm install          # Solo la primera vez o tras cambios en package.json
npm run dev
```
> La aplicación web abrirá en: **`http://localhost:5173`**

---

### Terminal 4 — Moodle 5.1.8 Demo + Plugin `local_chatbot` (Puerto `8080`)

**Levantar Moodle en el día a día (PowerShell):**
```powershell
$env:Path = "C:\php84;$env:Path"
php -v                                  # Verificar que apunte a PHP 8.2+ (8.4)
cd C:\moodle51
php -S localhost:8080 -t public
```
> Moodle abrirá en: **`http://localhost:8080`**

#### Actualizar el plugin `local_chatbot` en Moodle (cuando haya cambios tras un `git pull`)
En una terminal con **PHP 8.4** dentro de `C:\moodle51`:
```powershell
$env:Path = "C:\php84;$env:Path"
cd C:\moodle51
Copy-Item -Recurse -Force "c:\Users\Pamela Vega\Documents\PAMELA\2024\Yeferson\Tecno WEb\2-2026\Proyecto-1\moodle-plugin\chatbot\*" "public\local\chatbot\"
php admin/cli/upgrade.php --non-interactive
php admin/cli/purge_caches.php
```

#### Resumen de configuración del plugin dentro de Moodle (solo la primera vez)
1. **Administración del sitio → Seguridad → Seguridad HTTP** (solo desarrollo local):
   * Quitar `127.0.0.0/8` y `localhost` de **Hosts bloqueados por cURL**.
   * Agregar `8000` en **Puertos permitidos por cURL**.
2. **Administración del sitio → Extensiones → Extensiones locales → Chatbot de soporte**:
   * **Enviar mensaje**: `http://127.0.0.1:8000/api/moodle/chat`
   * **Abrir ticket**: `http://127.0.0.1:8000/api/moodle/tickets`
   * **Prioridades**: `http://127.0.0.1:8000/api/moodle/priorities`
   * **Categorías**: `http://127.0.0.1:8000/api/moodle/categories`
   * **Token de acceso (JWT)**: pegar el token generado por `php artisan moodle:token` *(solo va en Moodle, no en el `.env`)*.
3. **Purgar cachés** (`php admin/cli/purge_caches.php` o desde *Administración del sitio → Desarrollo → Purgar todas las cachés*).
4. *(Opcional)* Crear curso `DEMO101` y usuarios demo (`docente` / `estudiante`, clave `password`):
   ```powershell
   php public/local/chatbot/cli/seed_demo.php
   ```

> **Tip en Windows:** evita dejar texto seleccionado dentro de las ventanas de PowerShell donde corren `php artisan serve` o `php -S`, ya que el modo de edición rápida congela el servidor y provoca timeouts.

---

## 🔑 Credenciales Rápidas de Prueba

* **Director / Administrador**: `admin@helpdesk.com` | Contraseña: `password`
* **Técnico de Soporte**: `juan@helpdesk.com` | Contraseña: `password`
* **Estudiante (Moodle)**: `estudiante@moodle.com` | Contraseña: `password`

Consulta los README individuales de cada proyecto para obtener detalles exhaustivos de configuración y comandos adicionales:
* 📄 [README del Backend](backend-helpdesk/README.md)
* 📄 [README del Frontend](frontend-helpdesk/README.md)
* 📄 [README del Plugin Moodle](moodle-plugin/README.md)
