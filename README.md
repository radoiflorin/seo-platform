# SEO Platform

Platformă SaaS de analiză SEO, alternativă accesibilă la Ahrefs și Semrush,
cu abonamente de la 9,99 € pe lună. Datele vin din DataForSEO, printr-o
interfață comună (`SeoDataProvider`) care permite schimbarea furnizorului.

## Ce conține prima versiune

- **Conturi**: înregistrare, autentificare, resetare parolă, setări profil.
- **Planuri și limite** (`config/plans.php`): Gratuit, Start, Pro, Agenție,
  cu limitele lunare din planul de afaceri.
- **Punctul central de date** (`app/Seo/SeoGateway.php`): orice cerere trece
  prin cache → limita planului → plafonul zilnic → furnizor, iar costul real
  al fiecărei cereri se salvează în `seo_requests`.
- **Keyword Explorer** (`/keywords`): volum, dificultate, CPC, intenție, trend
  pe 12 luni și cuvinte înrudite, pentru România, Moldova, Bulgaria, Ungaria,
  SUA și Marea Britanie.
- **Dashboard**: planul curent, consumul lunii și căutările recente.
- **Instalare pe VPS** cu Docker Compose și HTTPS automat:
  [docs/deploy-vps.md](docs/deploy-vps.md).

Urmează, în PR-uri separate: Rank Tracker, Site Audit (OnPage API), Site
Explorer, plăți Stripe, panou de administrare, interfață în engleză.

## Tehnologii

Laravel 12, Inertia.js + React + TypeScript, Tailwind + shadcn/ui,
PostgreSQL, Redis, Docker Compose, Caddy.

## Rulare locală (dezvoltare)

Cerințe: PHP 8.3, Composer, Node 22.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
composer run dev
```

Aplicația pornește pe <http://localhost:8000>. Local se folosesc SQLite și
furnizorul `fake` (date inventate, cost zero), deci nu ai nevoie de cont
DataForSEO.

## Teste

```bash
php artisan test
```

## Structura codului SEO

```
app/Seo/
├── Contracts/SeoDataProvider.php     interfața comună a furnizorilor
├── Providers/DataForSeoProvider.php  implementarea DataForSEO
├── Providers/FakeSeoDataProvider.php date inventate pentru dezvoltare
├── SeoGateway.php                    cache, limite, plafon, evidența costului
├── UsageMeter.php                    consumul pe utilizator și cheltuiala zilnică
└── Data/                             obiectele cu rezultate
```

Pentru o funcție nouă (de exemplu backlinkuri): adaugi metoda în
`SeoDataProvider`, o implementezi în ambii furnizori, adaugi în `SeoGateway`
o metodă care trece prin `run()`, și limita în `config/plans.php`.

## Controlul costurilor

- Răspunsurile se păstrează 30 de zile în cache; o căutare repetată, de
  oricine, nu costă nimic și nu consumă din limita utilizatorului.
- `SEO_DAILY_BUDGET_USD` oprește cererile plătite pentru toată platforma când
  cheltuiala zilei atinge plafonul. Se scrie o alertă în log la 80% și la 100%.
- `php artisan seo:spend` arată cheltuiala zilei și a lunii, pe funcții.
