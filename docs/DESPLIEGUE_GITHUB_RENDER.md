# Despliegue en GitHub y Render.com (SQLite Compacto)

Esta guía explica cómo subir el proyecto de forma segura a **GitHub** y desplegarlo en **Render.com** como un **único servicio web compacto con SQLite (modo WAL)**, sin necesidad de contratar ni mantener una base de datos externa.

---

## 1. Preparar y subir el proyecto a GitHub

El archivo `.gitignore` ya protege credenciales, bases SQLite locales y archivos temporales (`.env`, `database/*.sqlite*`, `storage/logs/*.log`, `storage/app/public/*`, `storage/app/private/*`, `vendor/`, `node_modules/`, `public/build/`, `/.kilo`, `/.github/modernize`).

### Paso 1.1: Verificar estado antes de confirmar

```bash
git status
```

Asegúrate de que **NO** aparezca `.env`, archivos `.sqlite`, logs ni certificados privados en la lista.

### Paso 1.2: Confirmar cambios y subir a tu repositorio de GitHub

```bash
git add -A
git commit -m "chore: preparar proyecto para GitHub y Render.com con SQLite"
git push github main
```

*(Si tu repositorio principal de GitHub se llama `origin`, usa `git push origin main`.)*

> **CI automático en GitHub Actions:** Al hacer push a `main` o abrir un Pull Request, el flujo [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) valida sintaxis PHP, ausencia de CDNs, compilación de Vite, compatibilidad con **SQLite WAL** (migraciones + seeders + pruebas clave) y la suite completa en MariaDB.

---

## 2. Desplegar en Render.com con Blueprint (`render.yaml`)

1. Crea una cuenta o inicia sesión en [Render.com](https://render.com) y conecta tu cuenta de GitHub.
2. En el panel de Render, haz clic en **New + → Blueprint**.
3. Selecciona tu repositorio de GitHub. Render detectará automáticamente [`render.yaml`](../render.yaml) y creará:
   - Un único servicio web Docker compacto: **`plataforma-web`** (`plan: free`, [`Dockerfile.render`](../Dockerfile.render), healthcheck en `/up`)
   - Base de datos embebida **SQLite en modo WAL** ubicada en `/var/www/html/storage/database/database.sqlite`

### Paso 2.1: Generar `APP_KEY` y completar las 4 variables obligatorias

En tu terminal local, genera una clave segura para producción:

```bash
php artisan key:generate --show
```

En el formulario de alta de Render (variables marcadas con `sync: false`), completa:

| Variable | Ejemplo / Descripción |
| :--- | :--- |
| `APP_KEY` | Salida de `php artisan key:generate --show` (ej. `base64:...`) |
| `APP_URL` | URL pública HTTPS de tu app en Render (ej. `https://plataforma-web.onrender.com`) |
| `SEED_SUPERADMIN_EMAIL` | Correo real del Super Administrador inicial |
| `SEED_SUPERADMIN_PASSWORD` | Contraseña segura (mínimo 8 caracteres; recomendado 14+) |

### Paso 2.2: Qué hace automáticamente el contenedor al iniciar

El script [`docker/render/entrypoint.sh`](../docker/render/entrypoint.sh):
1. Configura Nginx en el puerto dinámico `${PORT}` asignado por Render.
2. Crea la estructura `storage/database`, `storage/app`, `storage/framework` y `bootstrap/cache`.
3. Crea el archivo SQLite (`/var/www/html/storage/database/database.sqlite`) si no existe y asigna permisos a `www-data` para evitar errores `readonly database` en modo WAL.
4. Compila `config:cache`, `route:cache` y `view:cache` como `www-data`.
5. Ejecuta `php artisan migrate --force` y `ProduccionSeeder` (si existen `SEED_SUPERADMIN_EMAIL` y `SEED_SUPERADMIN_PASSWORD`) **como `www-data`**, garantizando que los archivos `database.sqlite`, `-wal` y `-shm` pertenezcan al mismo usuario que PHP-FPM, el Queue Worker y el Scheduler.
6. Inicia `php-fpm`, el **Queue Worker** embebido (`RUN_EMBEDDED_WORKER=true`), el **Scheduler** embebido (`RUN_EMBEDDED_SCHEDULER=true`, para actualizar la tasa BCV) y **Nginx** en primer plano.

---

## 3. Persistencia de datos en SQLite (MUY IMPORTANTE)

- **En el plan `free` de Render:** el disco del contenedor es **efímero**. Esto significa que cada nuevo deploy o reinicio del contenedor borra el archivo SQLite y las subidas locales (ideal para pruebas o demos rápidas).
- **Para uso real / producción permanente en Render:** cambia el plan a **Starter** (o superior) y descomenta el bloque `disk:` en [`render.yaml`](../render.yaml):
  ```yaml
  disk:
    name: plataforma-storage
    mountPath: /var/www/html/storage
    sizeGB: 5
  ```
  Con ese **único volumen** persistirás tanto la base de datos **SQLite** (`/var/www/html/storage/database/database.sqlite`) como los archivos subidos (`/var/www/html/storage/app`).

---

## 4. Correo fijo en Render (Environment), PayPal y Tasa BCV

La base `database/database.sqlite` viene con `mail_driver = 'env'` para que el correo quede **fijo en cada redeploy** mediante **Render → `plataforma-web` → Environment** (sin exponer contraseñas en GitHub):

- **En Render Free sin código postal (recomendado desde Venezuela — Gmail directo HTTPS 443):**
  - `MAIL_MAILER` = `gmail_script`
  - `GMAIL_SCRIPT_URL` = URL de tu Aplicación Web (`https://script.google.com/macros/s/.../exec`)
  - `GMAIL_SCRIPT_TOKEN` = la misma clave `SECRET_TOKEN` definida en tu script de [script.google.com](https://script.google.com)
  - `MAIL_FROM_ADDRESS` = tu correo `@gmail.com`
- **En Render Free con Brevo (si tu región está habilitada — puertos SMTP bloqueados):**
  - `MAIL_MAILER` = `brevo_api`, `BREVO_API_KEY` (`xkeysib-...`) y `MAIL_FROM_ADDRESS` (verificado en Brevo).
- **En Render Starter o superior (puertos SMTP abiertos):**
  - `MAIL_MAILER` = `smtp`, `MAIL_HOST` = `smtp.gmail.com`, `MAIL_PORT` = `587`, `MAIL_SCHEME` = `tls`, `MAIL_USERNAME`, `MAIL_PASSWORD` (Contraseña de Aplicación de Google) y `MAIL_FROM_ADDRESS`.

Además, desde **`/admin/configuracion`** puedes configurar (cifrado con tu `APP_KEY`):
- **PayPal Client ID y Secret** (`sandbox` o `live`) para habilitar donaciones y pagos de cursos con PayPal y tarjetas.
- **API de Tasa BCV** para actualización automática cada 15 minutos mediante el scheduler embebido.
