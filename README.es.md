# Life OS

Aplicación web privada y tranquila para organizar la vida personal en un solo sitio: el plan del día, calendario, tareas, salud y hábitos, viajes, personas y cumpleaños, documentos y renovaciones, y pequeñas cosas que merece la pena recordar. Funciona por completo sin IA.

Hecha con Laravel 13, Inertia 3, Vue 3 + TypeScript y Tailwind CSS 4. La interfaz está en español e inglés.

**[Read in English](README.md)**

## Capturas

Todos los datos que se ven son ficticios.

| Hoy                                          | Salud                                              |
| -------------------------------------------- | -------------------------------------------------- |
| ![Pantalla Hoy](docs/screenshots/today.webp) | ![Pantalla de salud](docs/screenshots/health.webp) |

| Calendario                                    | Viajes                                 |
| --------------------------------------------- | -------------------------------------- |
| ![Calendario](docs/screenshots/calendar.webp) | ![Viajes](docs/screenshots/trips.webp) |

<img src="docs/screenshots/today-mobile.webp" alt="Pantalla Hoy en el móvil" width="300">

## Módulos

| Módulo     | Ruta         | Qué hace                                                                                         |
| ---------- | ------------ | ------------------------------------------------------------------------------------------------ |
| Hoy        | `/today`     | Saludo, eventos del día, tareas pendientes, recordatorios, próximos elementos y resumen de salud |
| Calendario | `/calendar`  | Vista mensual y agenda del día, eventos propios y de Google Calendar (solo lectura)              |
| Tareas     | `/tasks`     | Tareas con fecha, prioridad y vínculo opcional a un viaje, documento, persona u objetivo         |
| Salud      | `/health`    | Entrenamientos, resumen semanal, objetivos con progreso y hábitos                                |
| Viajes     | `/trips`     | Viajes con itinerario día a día y tareas del viaje                                               |
| Vida       | `/life`      | Personas, cumpleaños y notas                                                                     |
| Documentos | `/documents` | DNI, seguros y renovaciones con avisos de caducidad y archivos en almacenamiento privado         |
| Memoria    | `/memory`    | Notas cortas con etiquetas y búsqueda                                                            |
| Ajustes    | `/settings`  | Perfil, preferencias, Google Calendar y seguridad                                                |

## Requisitos

- PHP 8.4 con `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `intl` y `zip`
- Composer 2
- Node.js 22+ y npm
- MySQL 8+ (MariaDB 10.4+ también sirve en local)

## Instalación local

```bash
git clone https://github.com/Ajgarcia01/lifeos.git life-os
cd life-os
composer install
cp .env.example .env
php artisan key:generate
```

Crea una base de datos vacía (por ejemplo `life_os`), ajusta las variables `DB_*` en `.env` y ejecuta:

```bash
php artisan migrate
php artisan db:seed          # opcional: cuenta de demostración
npm install
npm run build
composer run dev
```

Abre http://localhost:8000. La cuenta de demostración es `demo@lifeos.test` / `password`.

## Calidad

```bash
php artisan test             # tests con Pest (SQLite en memoria, Google simulado)
vendor/bin/pint --test       # formato PHP
vendor/bin/phpstan analyse   # análisis estático
npm run typecheck
npm run check
```

## Más información

La configuración de Google Calendar, las tareas en segundo plano, la lista de comprobación de producción y las notas de seguridad están en el [README en inglés](README.md).

## Licencia

[MIT](LICENSE) © Jesús García Luque
