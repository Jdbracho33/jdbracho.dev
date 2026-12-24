# Plataforma Web Integral Todo-en-Uno (Laravel 12 + Livewire 3 + Tailwind CSS v4)

Plataforma web integral que unifica **Portafolio Profesional + Blog Técnico + Canal de Contenido + Hub de Distribución de Programas + Academia de Cursos LMS + CMS Jerárquico de Carpetas y Páginas**, construida con nomenclatura 100 % en español, modo estricto de Eloquent (`Model::shouldBeStrict`) y compilación local vía Vite sin dependencias CDN externas.

> **Documentación técnica completa:** consulta [`X-leeme.txt`](X-leeme.txt) para el árbol de archivos, trazabilidad de lo heredado/refactorizado del proyecto previo, catálogo de rutas, matriz RBAC, esquema de base de datos, historial por fases y resultados de pruebas.

---

## Estado de Construcción por Fases

| Fase | Alcance | Estado |
| :--- | :--- | :--- |
| **Fase 0** | Diagnóstico del código base previo y mapa de evolución | Completada |
| **Fase 1** | Limpieza base, Enums enteros, RBAC granular, Configuración de Sitio, Layouts Duales (Claro/Oscuro) y Dashboard | Completada |
| **Fase 2** | Gestor recursivo de carpetas, constructor modular de páginas (10 bloques), biblioteca media y renderizador dinámico | Completada |
| **Fase 3** | Portafolio profesional, servicios de agencia, portada configurable y Hub de programas/versiones/licencias | Completada |
| **Fase 4** | Academia LMS (cursos, rutas, aula virtual, progreso, certificados UUID), Blog técnico y Canal | Completada |
| **Fase 5** | SEO dinámico (OpenGraph, canonical, `/sitemap.xml`, `/robots.txt`), optimización, verificación integral y cierre documental | Completada |
| **Auditoría 360°** | Revisión y endurecimiento completo en 4 lotes: integridad BD/modelos/servicios, seguridad RBAC/Livewire/visibilidad, auditoría visual UI/UX/modo oscuro y compuerta final + CI/Docker | Completada |
| **Auditoría Integral** | Endurecimiento completo (seguridad RBAC/archivos/comentarios, LMS, CMS, rendimiento/paginación, accesibilidad, print, Nginx/Docker/CI y migración de índices compuestos) | Completada |
| **Mejoras Estratégicas** | Monetización real (`AUD-06`), middleware de sesión activa, cabeceras CSP/HSTS, caché por eventos, marca CSS dinámica, bitácora `/admin/auditoria`, descargas S3/R2 y HTTP `Range`, Redis Docker, Media Picker visual, CRUD completo LMS/Programas, ordenamiento SQL unificado, auth completa (reset/verificación), quizzes por módulo, diplomas PDF vectoriales nativos offline y comando `plataforma:mantenimiento` | Completada |

---

## Stack Real Verificado

- **Backend:** PHP `8.3.33` (`^8.2`), Laravel `12.72.0` (`^12.0`), Livewire `3.8.11` (`^3.5`)
- **Frontend:** Blade + Alpine.js 3 (incluido en Livewire 3) + Tailwind CSS `4.3.5` (`@tailwindcss/vite`) + Vite `7.3.8`
- **Base de Datos:** Compatible con MySQL 8 / MariaDB 10.6+ / PostgreSQL 14+ / SQLite 3 (`whereLike()` nativo y migraciones idempotentes)
- **Testing:** PHPUnit `11.5.58` (**121 pruebas / 1175 aserciones — 100 % PASS**)

---

## Instalación Rápida (Multiplataforma)

### Linux basado en Debian (Debian, Ubuntu, Linux Mint, Pop!_OS)

```bash
# 1. Requisitos del sistema (si aún no están instalados)
sudo apt update && sudo apt install -y php php-cli php-mysql php-mbstring php-xml php-curl php-bcmath php-gd php-zip php-intl composer nodejs npm unzip curl mariadb-server

# 2. Instalador guiado (valida PHP >= 8.2, extensiones, .env, Composer, Vite, storage:link, permisos y BD)
bash instalar_linux_mac.sh

# 3. Iniciar servidor web + worker de colas
bash iniciar_linux_mac.sh
```

### Windows (10, 11 y Windows Server — Laragon, XAMPP o PHP nativo)

1. Instala PHP 8.2+ (recomendado **Laragon** o **XAMPP**), **Composer** y **Node.js LTS**.
2. Verifica en `php.ini` que estén habilitadas: `pdo_mysql`, `mbstring`, `xml`, `curl`, `bcmath`, `gd`, `zip`, `intl`, `fileinfo`, `openssl`.
3. Ejecuta **`instalar_windows.bat`** (como Administrador o con el *Modo de Desarrollador* activo para que `storage:link` cree el enlace simbólico).
4. Inicia el sistema haciendo doble clic en **`iniciar_windows.bat`** (o con `composer run dev:win`, sin `pail`, ya que `pcntl` no existe en Windows).

### Instalación Manual

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan storage:link

# Entorno de desarrollo / demostración
php artisan migrate:fresh --seed

# Entorno de producción limpio (sin datos demo; configure SEED_SUPERADMIN_* en .env)
php artisan migrate --force
php artisan db:seed --class=ProduccionSeeder --force
```

---

## Comandos Útiles

```bash
# Levantar entorno local en Linux/macOS (servidor + cola + logs + Vite)
composer run dev

# Levantar entorno local en Windows (servidor + cola + Vite, sin pail)
composer run dev:win

# Ejecutar suite completa de pruebas
php artisan test

# Verificar caché de configuración, rutas y vistas (cero closures)
php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan config:clear && php artisan route:clear && php artisan view:clear

# Ejecutar mantenimiento preventivo (temporales Livewire, sesiones y verificación SHA-256)
php artisan plataforma:mantenimiento

# Compilar assets de producción (100 % offline, cero CDNs)
npm run build
```

---

## Despliegue en GitHub y Render.com

El repositorio está listo para publicarse en **GitHub** (CI automático en [`.github/workflows/ci.yml`](.github/workflows/ci.yml) validando sintaxis PHP, Vite, **SQLite WAL** y MariaDB) y desplegarse de forma compacta en **Render.com** en un único servicio con **SQLite (modo WAL)** mediante el Blueprint [`render.yaml`](render.yaml) y [`Dockerfile.render`](Dockerfile.render).

Consulta la guía paso a paso en [`docs/DESPLIEGUE_GITHUB_RENDER.md`](docs/DESPLIEGUE_GITHUB_RENDER.md).

---

## Documentación Viva

- [`README.md`](README.md): Ficha ejecutiva e instalación rápida.
- [`X-leeme.txt`](X-leeme.txt): Referencia técnica oficial de arquitectura, rutas, permisos, tablas e historial de fases.
- [`z-leer.txt`](z-leer.txt): Notas técnicas breves de desarrollo y comandos de soporte (sin credenciales de producción).
