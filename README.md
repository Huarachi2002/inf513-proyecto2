# Sistema de Mesa de Ayuda y Soporte Técnico (Helpdesk UAGRM)

Sistema integral de gestión de incidencias, soporte técnico con chatbot inteligente y analítica de métricas SLA para el Campus Virtual.

---

## 🏛️ Arquitectura del Proyecto

El repositorio está estructurado en dos proyectos desacoplados e independientes:

* **[Backend (Laravel API)](file:///c:/Users/Pamela%20Vega/Documents/PAMELA/2024/Yeferson/Tecno%20WEb/2-2026/Proyecto-1/backend-helpdesk/README.md)**: API RESTful construida con Laravel 8, base de datos PostgreSQL, autenticación Sanctum, State Pattern para el ciclo de vida del ticket, modelo simplificado de asignaciones técnicas (`ticket_asignaciones`) y políticas institucionales globales de notificación.
* **[Frontend (React + Vite)](file:///c:/Users/Pamela%20Vega/Documents/PAMELA/2024/Yeferson/Tecno%20WEb/2-2026/Proyecto-1/frontend-helpdesk/README.md)**: SPA interactiva construida con React 19, Vite, PrimeReact, Zustand y navegación dinámica adaptada por permisos de rol (Administrador vs. Técnico de Soporte).

---

## ⚡ Guía Rápida para Levantar Ambos Proyectos

### 1. Levantar el Backend (Puerto 8000)
```bash
cd backend-helpdesk
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```
> La API responderá en: **`http://localhost:8000`**

### 2. Levantar el Frontend (Puerto 5173)
En otra terminal:
```bash
cd frontend-helpdesk
npm install
npm run dev
```
> La aplicación web abrirá en: **`http://localhost:5173`**

---

## 🔑 Credenciales Rápidas de Prueba

* **Director / Administrador**: `admin@helpdesk.com` | Contraseña: `password`
* **Técnico de Soporte**: `juan@helpdesk.com` | Contraseña: `password`
* **Estudiante (Moodle)**: `estudiante@moodle.com` | Contraseña: `password`

Consulta los README individuales de cada proyecto para obtener detalles exhaustivos de configuración y comandos adicionales:
* 📄 [README del Backend](file:///c:/Users/Pamela%20Vega/Documents/PAMELA/2024/Yeferson/Tecno%20WEb/2-2026/Proyecto-1/backend-helpdesk/README.md)
* 📄 [README del Frontend](file:///c:/Users/Pamela%20Vega/Documents/PAMELA/2024/Yeferson/Tecno%20WEb/2-2026/Proyecto-1/frontend-helpdesk/README.md)
