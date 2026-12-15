# Gestion Parc Informatique — Callme Mali

Application web de gestion du parc informatique (ITAM) : inventaire des
équipements, stock, affectations, mouvements, changements matériels, rapports
et journal d'audit.

## Stack

- **Backend** : Laravel 12 (PHP 8.2+), Inertia Laravel
- **Frontend** : Vue 3, Inertia Vue, Tailwind CSS 4, Chart.js, Vite
- **Base de données** : PostgreSQL (ou SQLite/MySQL)
- **Exports** : DomPDF (PDF), Spatie Simple Excel / OpenSpout (Excel, CSV)

## Prérequis

- PHP 8.2+ avec les extensions : `pdo_pgsql` (ou `pdo_sqlite`/`pdo_mysql`),
  `mbstring`, `openssl`, `fileinfo`, `zip` (obligatoire pour les exports Excel)
- Composer 2
- Node.js 20+ et npm

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
# renseigner les paramètres DB_* dans .env
php artisan migrate
npm install
npm run build        # ou `npm run dev` en développement
php artisan serve
```

## Développement

```bash
composer dev   # serveur PHP + queue + logs + Vite en parallèle
```

Le serveur Vite écoute sur `0.0.0.0` pour être accessible depuis le réseau
local.

## Comptes

Le premier compte administrateur doit être créé explicitement (seeder ou
`artisan tinker`). Aucun compte n'est créé automatiquement au chargement de la
page de connexion.

```bash
php artisan db:seed --class=UserSeeder
```

**Changez immédiatement les mots de passe par défaut** après l'installation
(via `Paramètres > Mot de passe`).

## Sécurité

- Authentification par session + cookie « se souvenir de moi ».
- Rôles `admin` / `user` ; les écritures structurelles et la gestion des
  comptes sont réservées aux administrateurs.
- CSRF vérifié sur les routes web **et** API.
- Limitation du nombre de tentatives de connexion (10/minute par IP).

En production :

- `APP_ENV=production`, `APP_DEBUG=false`
- `SESSION_SECURE_COOKIE=true` derrière HTTPS
- Ne jamais versionner `.env` (déjà ignoré par Git)
- Sauvegarder `storage/app/public` (photos) et la base de données

## Structure

```
app/Http/Controllers            Contrôleurs web et API
app/Http/Middleware            SimpleAuth, RequireAdmin, Inertia
app/Models                     Modèle métier (Item, StockMovement, …)
app/Support/DashboardCache     Versionnement du cache dashboard
database/migrations            Schéma de la base
docs/stock-uml.puml            Diagramme de classes du module stock
resources/js/Pages             Pages Inertia
resources/js/components        Composants réutilisables
routes/web.php                 Pages + authentification
routes/api.php                 API JSON
```

## Tests

```bash
php artisan test
```

## Licence

Projet interne — Callme Mali.
