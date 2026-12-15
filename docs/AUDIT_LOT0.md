# LOT 0 — Audit technique et fonctionnel

**Projet :** Gestion Parc Informatique — CALLME MALI  
**Branche :** `feat/dashboard-premium`  
**Date :** 2026-12-15  
**Périmètre :** état des lieux avant refonte premium (Lots 1 à 7)

---

## 1. Synthèse

L'application existante est un monolithe **Laravel 12 + Vue 3 (Options API) + Inertia 2 + Tailwind CSS 4 + Chart.js 4**, avec une API JSON interne consommée par Axios. L'authentification repose sur une session custom (`SimpleAuth`) et des rôles (`admin`, `technicien`, `user`). La base cible est **PostgreSQL** ; la suite de tests utilise **SQLite en mémoire** (`phpunit.xml`).

Le socle métier réellement présent couvre :

- les **équipements** (`items`) et leurs quantités ;
- les **affectations** (`item_assignments`) avec quantité et retours ;
- les **mouvements de stock** (`stock_movements`) : entrée, sortie, retour, transfert, réparation, retour de réparation, réforme ;
- les **changements matériels** (`equipment_changes`) avec workflow `pending` / `approved` / `rejected` ;
- les **référentiels** `categories`, `suppliers`, `locations` (types `service`, `bureau`, `entrepot`, `salle`) ;
- le **journal d'audit** (`audit_logs`) ;
- les **comptes utilisateurs** (`users`).

Les modules « département », « collaborateur », « maintenance / intervention », « achat », « inventaire », « QR garantie » et « notifications » **n'existent pas encore** en base. Le dashboard premium s'appuie donc uniquement sur les données réelles disponibles et documente ces limites sans fabriquer de chiffres.

---

## 2. Architecture technique

| Couche | Technologie | Observations |
|---|---|---|
| Backend | PHP 8.4.28, Laravel 12 | Composer 2.11.2, `vendor/` installé |
| Frontend | Vue 3.5, Inertia 2 | Composants majoritairement en Options API |
| Build | Vite 6, Tailwind CSS 4 | Build npm à lancer depuis un lecteur mappé (`Z:\parc`) car les chemins UNC ne sont pas supportés par `CMD.EXE` |
| Graphiques | Chart.js 4 | Déjà présent, import `chart.js/auto` ou `registerables` |
| Icônes | SVG inline | `lucide-vue-next` **non installé** → aucun ajout de dépendance, icônes SVG inline |
| Base de données | PostgreSQL (prod), SQLite (tests) | Requêtes dashboard rendues portables (`to_char` vs `strftime`) |
| Auth | Session custom | `SimpleAuth`, cookies/session `auth_logged_in`, `auth_role`, `auth_id` |
| Rôles | `admin`, `technicien`, `user` | Mutations structurelles + comptes : `admin` uniquement |

### Arborescence clé

- `routes/web.php` : pages Inertia protégées par `auth.simple` (+ `admin` pour les écrans d'administration).
- `routes/api.php` : API JSON sous `auth.simple` ; écritures structurelles sous `admin`.
- `app/Http/Controllers/Api/` : `ItemController`, `EquipmentChangeController`, `StockMovementController`, `DashboardController`, etc.
- `app/Support/DashboardCache.php` : clé de cache versionnée (`dashboard_stats_version`) et `invalidate()`.
- `resources/css/app.css` : tokens CSS, composants globaux, styles historiques `.lp-*`.
- `resources/js/Pages/AppLayout.vue` : sidebar desktop/mobile, topbar, palette de commandes, centre d'alertes, thème clair/sombre, profil utilisateur.
- `resources/js/components/Dashboard.vue` : ancien dashboard (période, alertes, stock, graphique Chart.js, changements, mouvements).

---

## 3. Routes et permissions

### Pages web (`routes/web.php`)

| Route | Rôle minimum | Module réel |
|---|---|---|
| `/login` | public | Authentification |
| `/dashboard` | connecté | Dashboard |
| `/changements` | connecté | Changements matériels |
| `/stock` | connecté | Vue stock |
| `/stock/items` | connecté | Équipements |
| `/stock/mouvements` | connecté | Mouvements |
| `/stock/audit` | connecté | Journal d'audit |
| `/rapports` | connecté | Rapports & exports |
| `/parametres` | connecté | Profil / préférences |
| `/changements/creer` | admin | Création changement |
| `/stock/items/create`, `/stock/items/{id}/edit` | admin | Formulaire équipement |
| `/stock/references` | admin | Référentiels |
| `/utilisateurs` | admin | Comptes |

Toutes les entrées de la sidebar correspondent à une route réelle : **aucun lien mort**.

### API (`routes/api.php`)

- Toutes les routes sont protégées par `auth.simple`.
- `GET /api/dashboard/stats` : accessible à tout utilisateur connecté (lecture seule, aucune donnée confidentielle).
- Écritures équipements, changements, référentiels, utilisateurs et validation des changements : middleware `admin`.
- Mouvements, affectations, désaffectations et exports : tout utilisateur connecté (règles métier appliquées dans `ItemController`).

---

## 4. Modèle de données existant

| Table | Champs métier principaux | Rôle |
|---|---|---|
| `items` | `name`, `item_code`, `category_id`, `supplier_id`, `location_id`, `quantity`, `status`, `warranty_expiry`, `equipment_type`, ... | Référence équipement + **stock disponible** dans `quantity` |
| `item_assignments` | `item_id`, `assigned_to_type`, `assigned_to_id`, `assigned_to_name`, `quantity`, `assigned_at`, `returned_at` | Affectations actives si `returned_at IS NULL` |
| `stock_movements` | `item_id`, `movement_type`, `quantity`, `movement_date`, `performed_by`, ... | Historique des mouvements |
| `equipment_changes` | `equipment_type`, `equipment_name`, `change_date`, `status`, `changed_by`, `validated_by`, ... | Remplacements matériels et workflow de validation |
| `locations` | `name`, `type` (`service`, `bureau`, `entrepot`, `salle`) | Localisations ; **sert de proxy « département / service »** |
| `categories` | `name`, `slug`, ... | Référentiel catégories |
| `suppliers` | `name`, ... | Référentiel fournisseurs |
| `audit_logs` | `auditable_type`, `auditable_id`, `event`, `old_values`, `new_values`, `performed_by`, ... | Traçabilité des actions |
| `users` | `login`, `name`, `email`, `role`, ... | Comptes et rôles |

Statuts `items` : `en_stock`, `affecte`, `en_reparation`, `reforme`, `perdu`.  
Types `stock_movements` : `entree`, `sortie`, `retour`, `transfert`, `reparation`, `retour_reparation`, `reforme`.

---

## 5. Règles métier existantes (source `ItemController`)

1. **Stock disponible** : `items.quantity` représente les unités physiquement disponibles en stock.
2. **Affectation** : `assign()` décrémente `items.quantity`, crée une ligne `item_assignments` active avec `quantity`. Le statut passe à `affecte` uniquement lorsque le stock restant atteint 0 ; une affectation partielle conserve `en_stock`.
3. **Désaffectation / retour** : `release()` clôt l'affectation et réincrémente le stock.
4. **Réparation** : un mouvement `reparation` sort des unités du stock ou d'une affectation ; `retour_reparation` les réintègre. Le net en réparation par équipement = `Σ(reparation) − Σ(retour_reparation)`.
5. **Réforme** : `reforme` retire des unités et positionne le statut `reforme` lorsque `quantity = 0` et qu'aucune affectation active ne subsiste.
6. **Sortie** : décrémente le stock et peut créer une affectation si `to_assignee` est renseigné.
7. **Entrée** : incrémente le stock.
8. **Statut `perdu`** : présent dans le référentiel de statuts mais aucun flux de mouvement ne le positionne automatiquement.

---

## 6. Risques et dettes identifiés

| Risque / dette | Impact | Traitement LOT 0–2 |
|---|---|---|
| Absence de tables département / service / collaborateur | Filtres et KPI « département » | Mapping documenté sur `locations` (`location_id`) ; pas de lien mort |
| Absence de module maintenance / intervention | Alertes « interventions en retard » | Compteur exposé à `0` explicitement, aucune donnée fictive |
| Absence d'achats / inventaire / QR / notifications | Lots futurs | Hors périmètre, documenté |
| `equipment_changes` sans lien vers `items` | Impossible de filtrer les changements par département/catégorie | Filtres de périmètre appliqués aux KPI et mouvements ; changements filtrés par période uniquement |
| Ambiguïté quantités vs références vs affectations | Double comptage | KPI calculés en **unités physiques** : disponibles + affectées + maintenance, lignes `reforme`/`perdu` exclues |
| Indicateurs instantanés vs historiques | Faux recalcul du stock sur une période passée | Les KPI de parc sont **instantanés** (indépendants de la période) ; seules les séries historiques respectent la période |
| Cache non invalidé sur `AuditLog` | Données « dernières activités » retardées | `AuditLog` ajouté aux hooks `DashboardCache::invalidate()` |
| SQL PostgreSQL vs SQLite | Tests cassés | `to_char` (pgsql) / `strftime` (sqlite) selon le driver |
| Absence de Policies / FormRequests sur l'existant | Validation hétérogène | `DashboardStatsRequest` ajouté pour le dashboard ; reste à généraliser (lots ultérieurs) |
| `equipment_changes.change_date` comparé sans borne de fin | Dates exclues | Bornes `startOfDay` / `endOfDay` dans les services dashboard |
| Pas de `lucide-vue-next` | Design system dépendant | SVG inline uniquement, conformément aux dépendances existantes |
| `.env`, secrets, base locale | Sécurité | Déjà exclus par `.gitignore` ; aucun secret dans les livrables |

---

## 7. Fonctionnalités existantes réutilisées

- Layout `AppLayout.vue` : sidebar repliable (248 px / 72 px), drawer mobile, topbar, recherche globale `Ctrl+K`, centre d'alertes, thème clair/sombre, menu utilisateur, footer.
- `DashboardCache` versionné pour le cache des statistiques.
- Hooks d'invalidation sur les modèles métier (`Item`, `ItemAssignment`, `StockMovement`, `EquipmentChange`, etc.).
- Endpoints et vues existants : équipements, mouvements, changements, audit, rapports, réglages, référentiels, utilisateurs.
- Styles globaux `.card`, `.btn`, `.badge`, `.field-input`, `.table-modern`, `.lp-*` conservés et harmonisés.

---

## 8. Conclusion LOT 0

Le socle permet de livrer un dashboard premium **100 % adossé aux données PostgreSQL réelles** à condition de :

- calculer les KPI en unités physiques avec les règles ci-dessus ;
- mapper « département / service » sur les localisations existantes ;
- distinguer explicitement l'instantané (KPI parc) de l'historique (mouvements, changements) ;
- exposer explicitement les modules manquants (`overdue_interventions = 0`) sans simulation ;
- conserver les alias de l'ancien contrat API `/api/dashboard/stats` pour ne casser ni `AppLayout.vue` ni les consommateurs existants.

Les Lots 1 et 2 sont détaillés dans `docs/RAPPORT_LOTS_1_2.md`.
