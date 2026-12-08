# Moodle 5.1.8 + plugin `local_chatbot`

La carpeta `chatbot/` es el plugin completo. Debe quedar en Moodle como `public/local/chatbot`.

## Versiones

| Componente | Versión |
|---|---|
| Moodle | **5.1.8** (etiqueta `v5.1.8`) |
| PHP | 8.2 o superior (probado con 8.4) |
| PostgreSQL | 15 o superior (probado con 17) |

Extensiones de PHP necesarias: `curl`, `gd`, `intl`, `mbstring`, `pgsql`, `sodium`, `xml`, `zip`.

## 1. Instalar Moodle

```bash
git clone --branch v5.1.8 --depth 1 https://github.com/moodle/moodle.git moodle51
createdb moodle51
mkdir -p ~/moodledata && chmod 777 ~/moodledata
cd moodle51
```

```bash
php admin/cli/install.php --lang=es --wwwroot=http://localhost:8000 \
  --dataroot=$HOME/moodledata --dbtype=pgsql --dbhost=localhost --dbname=moodle51 \
  --dbuser=postgres --dbpass=TU_CLAVE_DB --fullname=MoodleDev --shortname=moodle \
  --adminuser=admin --adminpass=TU_CLAVE_ADMIN --adminemail=tu_correo@dominio.com \
  --agree-license --non-interactive
```

Levantar (el directorio web es `public/`):

```bash
php -S localhost:8000 -t public
```

El puerto del `--wwwroot` debe coincidir con el que uses al levantar.

## 2. Instalar el plugin

Copia la carpeta y aplica la instalación:

```bash
cp -R /ruta/a/moodle-plugin/chatbot public/local/chatbot
php admin/cli/upgrade.php --non-interactive
php admin/cli/purge_caches.php
```

## 3. Configurar el plugin

*Administración del sitio → Extensiones → Extensiones locales → Chatbot de soporte*:

| Campo | Valor |
|---|---|
| Servicio de enviar mensaje | `https://TU_BACKEND/api/moodle/chat` |
| Servicio de abrir ticket | `https://TU_BACKEND/api/moodle/tickets` |
| Servicio de prioridades | `https://TU_BACKEND/api/moodle/priorities` |
| Servicio de categorías | `https://TU_BACKEND/api/moodle/categories` |
| Token de acceso (JWT) | el que genera el backend |

Token, desde `backend-helpdesk`:

```bash
php artisan moodle:token
```

Después de guardar:

```bash
php admin/cli/purge_caches.php
```

## 4. Backend en localhost o en red local

Moodle bloquea esas peticiones por defecto. En *Seguridad → Seguridad HTTP*: quita de «hosts bloqueados» el rango del backend (por ejemplo `10.0.0.0/8`) y añade su puerto a «puertos permitidos» (por ejemplo `8000`). Solo para desarrollo.

## 5. Usuarios de prueba (opcional)

```bash
php public/local/chatbot/cli/seed_demo.php
```

Crea `docente` y `estudiante`, con su CI en «Número de ID».
