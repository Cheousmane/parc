# RAPPORT — LOT 1 (Design System) & LOT 2 (Dashboard premium)

**Branche :** `feat/dashboard-premium`  
**Base de départ :** `main` (`1548a90`)  
**Date :** 2026-12-15

---

## LOT 1 — Design System Premium

### Tokens (`resources/css/app.css`)

Palette appliquée en variables CSS (mode clair + ajustements sombres existants) :

| Token | Valeur | Usage |
|---|---|---|
| `--brand` | `#1E40AF` | Couleur primaire |
| `--brand-hover` / `--brand-night` | `#172554` | Survol / bleu nuit |
| `--brand-2` | `#2563EB` | Accent graphiques & KPI |
| `--canvas` | `#F5F7FB` | Fond d'application |
| `--ink` | `#172033` | Texte principal |
| `--ink-3` | `#64748B` | Texte secondaire |
| `--line` | `#E2E8F0` | Bordures |
| `--success` | `#059669` | Disponible / validé |
| `--warning` | `#D97706` | Maintenance / avertissement |
| `--danger` | `#DC2626` | Critique / erreur |
| `--info` | `#0284C7` | Information |

Typographie : **Inter** (déjà chargée par l'application).  
Ombres : `--shadow-card`, `--shadow-float`, `--shadow-pop`.  
Ajout de `.badge-info`, `.alert-success`, styles `.card-head`, `.card-title`, `.card-subtitle`, `.card-actions`, `.card-foot`, styles `.ui-*` (tooltip, tabs, drawer, dropdown, breadcrumb) et styles `.dash-*` du dashboard.

### Composants créés (`resources/js/components/ui/`)

`BaseButton.vue`, `BaseCard.vue`, `BaseBadge.vue`, `BaseInput.vue`, `BaseSelect.vue`, `BaseTextarea.vue`, `BaseModal.vue`, `BaseDrawer.vue`, `BaseTable.vue`, `BasePagination.vue`, `BaseDropdown.vue`, `BaseTooltip.vue`, `BaseDatePicker.vue`, `BaseSkeleton.vue`, `BaseEmptyState.vue`, `BaseAlert.vue`, `BaseTabs.vue`, `BaseBreadcrumb.vue`.

- Aucune nouvelle dépendance npm.
- Composants accessibles (labels, `aria-invalid`, `aria-modal`, `role`, navigation clavier Escape, focus).
- `AppLayout.vue` : identité harmonisée **CALLME MALI · ITAM** (sidebar desktop/mobile, footer). La sidebar conserve uniquement les modules réels, l'état actif, le menu repliable, les tooltips sur liens repliés, la recherche globale, le centre de notifications et le profil utilisateur.

---

## LOT 2 — Dashboard premium

### Fichiers backend

| Fichier | Action |
|---|---|
| `app/Services/DashboardService.php` | Orchestration, normalisation des filtres, cache, contrat API + alias legacy |
| `app/Services/DashboardKpiService.php` | KPI parc, distributions état / catégorie / département |
| `app/Services/DashboardChartService.php` | Évolution des mouvements, activité des changements |
| `app/Services/DashboardAlertService.php` | Alertes, validations en attente, derniers mouvements, dernières activités |
| `app/Http/Requests/DashboardStatsRequest.php` | Validation serveur des paramètres |
| `app/Http/Controllers/Api/DashboardController.php` | Délègue au service, réponse `{ "data": ... }` |
| `app/Models/AuditLog.php` | Invalidation du cache sur `saved` / `deleted` |

### Règles métier KPI (instantanés, données réelles)

- **Parc actif** : lignes `items` dont le statut n'est pas `reforme` ni `perdu`.
- **Disponibles** : `SUM(COALESCE(items.quantity, 1))` sur le parc actif.
- **Affectés** : `SUM(COALESCE(quantity, 1))` des `item_assignments` actives (`returned_at IS NULL`) rattachées au parc actif. Les affectations partielles sont comptées en unités sans changer le stock disponible restant.
- **En maintenance** : net `Σ(reparation) − Σ(retour_reparation)` par équipement (si strictement positif), avec repli à `1` unité si le statut est `en_reparation` sans net positif, sinon `0`.
- **Total équipements** : `disponibles + affectés + maintenance` — pas de double comptage unités vs références.
- **Taux de disponibilité** : `disponibles / total × 100` (1 décimale).
- **Taux d'affectation** : `affectés / total × 100` (1 décimale).
- **Taux de maintenance** : `maintenance / total × 100` (1 décimale).
- **Répartition par état** : 3 clés `available`, `assigned`, `maintenance`.
- **Répartition par catégorie** : somme des unités actives (dispo + affecté + maintenance) groupée par catégorie.
- **Répartition par département** : même calcul groupé par `locations` (libellé « Non localisé » si `location_id` nul). « Département / service » = `locations` faute de table dédiée.
- **Indicateurs instantanés vs historiques** : les KPI et distributions sont calculés sur l'état actuel du parc et **ne sont pas recalculés** depuis la période sélectionnée. Les mouvements et l'activité des changements respectent la période et les filtres de périmètre.
- **Périmètre des filtres** : `department_id` → `items.location_id`, `category_id` → `items.category_id`, `status` → `items.status` (`en_stock`, `affecte`, `en_reparation`). Les filtres de périmètre s'appliquent aux KPI, distributions et mouvements. L'activité des changements est filtrée uniquement par période (pas de clé étrangère vers `items`).

### Règles des séries historiques

- **Mouvements** : types `entree`, `sortie`, `retour`, `transfert` ; granularité journalière si période ≤ 31 jours, mensuelle sinon ; buckets vides complétés à `0` ; totaux par type.
- **Changements matériels** : total période, validés, rejetés, en attente sur la période, en attente toutes périodes, total période précédente, répartition par `equipment_type`, type le plus remplacé, 5 derniers changements.
- **Alertes** (temps réel, globales, non filtrées par période) :
  - stock critique : équipements `en_stock` avec `quantity <= 1` (ou nulle) ;
  - garanties expirant sous 30 jours et garanties expirées (hors `reforme`/`perdu`) ;
  - équipements `en_reparation` ;
  - changements `pending` ;
  - interventions en retard : `0` explicite (module maintenance absent).
- **Derniers mouvements** (8) et **dernières activités** (`audit_logs`, 8) avec cibles de navigation.

### API `GET /api/dashboard/stats`

Route inchangée, protégée par `auth.simple` (tout utilisateur connecté, lecture seule).  
Paramètres validés : `from_date`, `to_date`, `prev_from_date`, `prev_to_date` (dates, cohérence `to >= from`), `department_id` (`exists:locations,id`), `category_id` (`exists:categories,id`), `status` (`in:en_stock,affecte,en_reparation`). Erreurs → HTTP 422 avec `errors`.

Sections de `data` :

- `meta` (`generated_at`, `cache_version`, `period`, `note`)
- `filters` (`applied`, `options.departments/categories/statuses`)
- `kpis` (`total`, `available`, `assigned`, `maintenance`, `availability_rate`, `assignment_rate`, `maintenance_rate`, `source`)
- `asset_distribution`
- `movement_evolution` (`granularity`, `labels`, `keys`, `datasets`, `totals`)
- `category_distribution`
- `department_distribution`
- `change_activity` (`total`, `approved`, `rejected`, `pending_in_period`, `pending_total`, `prev_total`, `labels`, `values`, `by_status`, `most_replaced`, `recent_changes`)
- `alerts` (`warranty_expiring`, `warranty_expired`, `low_stock`, `in_repair`, `pending_changes`, `overdue_interventions`, `items.*`)
- `pending_approvals`
- `recent_movements`
- `recent_activities`

Alias de compatibilité conservés : `total`, `approved`, `pending`, `prev_total`, `chart_labels`, `chart_values`, `most_replaced`, `recent_changes`, `stock.{total,en_stock,affecte,en_reparation,reforme,perdu}`.

**Cache** : `Cache::remember` 120 s avec clé `DashboardCache::key(md5(payload))` ; invalidé par bump de version sur toute mutation modèle (`saved`/`deleted`, y compris `AuditLog`). Aucun second système de cache.

### Frontend

Composants graphiques (`resources/js/components/charts/`) :

- `chartHelpers.js` : enregistrement Chart.js, palette clair/sombre, tooltips communs, hook de cycle de vie avec `destroy()` systématique et re-rendu sur changement de données / thème.
- `AssetStatusChart.vue` : doughnut disponibilité / affectation / maintenance, total au centre, légende, tooltip avec %.
- `MovementChart.vue` : courbes multi-séries entrées / sorties / retours / transferts, tooltip indexé, axes entiers.
- `CategoryChart.vue` : barres horizontales par catégorie.
- `DepartmentChart.vue` : doughnut par localisation / service.
- `ChangeActivityChart.vue` : barres par type de changement.
- Tous : état vide (`BaseEmptyState`), responsive, `maintainAspectRatio: false`, légendes, formats numériques.

`resources/js/components/Dashboard.vue` — 5 zones :

- **A — En-tête** : « Vue générale », sous-titre « Gestion du patrimoine informatique — Callme Mali », périodes (`Aujourd'hui`, `Cette semaine`, `Ce mois`, `Ce trimestre`, `Cette année`, `Personnalisée`), dates personnalisées, filtres département / catégorie / état, export CSV, actualiser, dernière mise à jour.
- **B — 4 KPI** : total équipements, disponibles, affectés, maintenance ; icône, valeur, part du parc en %, barre de progression, source « Parc actif · temps réel », lien profond vers les équipements filtrés.
- **C — Analyse du parc** : répartition par état + taux de disponibilité / affectation, catégorie (graphique + détail), département (graphique + puces).
- **D — Activité** : évolution des mouvements + widget changements (total, tendance vs période précédente, validés, en attente, type le plus remplacé, graphique).
- **E — Alertes & activités** : 6 cartes d'alertes, onglets détaillés cliquables vers l'enregistrement, derniers mouvements, dernières activités d'audit, derniers changements.
- Squelettes de chargement, état d'erreur avec bouton Réessayer, annulation des requêtes obsolètes (AbortController), deep links vers `/stock/items`, `/stock/mouvements`, `/stock/audit`, `/changements`.

Liens profonds : `ItemsPage.vue` et `EquipmentChangeList.vue` lisent désormais les paramètres d'URL (`search`, `status`, `category_id`, `location_id`, `supplier_id`, `equipment_type`, `from_date`, `to_date`) pour pré-filtrer la liste cible.

### Migrations

**Aucune migration créée ou modifiée** pour les Lots 0–2. Aucune donnée de production n'a été touchée.

---

## Tests réels exécutés

Commandes exécutées depuis `Z:\parc` (lecteur mappé sur `\\10.177.93.113\htdocs`), base SQLite en mémoire, cache array :

### `php artisan test --filter=DashboardTest`

```
PASS  Tests\Feature\DashboardTest
✓ guests cannot access dashboard stats
✓ a regular user can read dashboard stats
✓ kpis are computed from real physical units
✓ distributions by category and department use active units
✓ filters restrict instant kpis
✓ instant kpis are not recalculated from the selected period
✓ movement evolution respects dates and filters
✓ change activity and legacy contract keys
✓ alerts and activity feeds are based on real records
✓ dashboard cache is invalidated after a business mutation
✓ invalid dashboard filters are rejected

Tests: 11 passed (97 assertions)
```

### `php artisan test` (suite complète)

```
Tests: 26 passed (136 assertions)
```

Inclut `AuthTest`, `DashboardTest`, `StockFlowTest`, `StorageTest`, `ExampleTest`.

### `npm run build`

```
vite v6.4.3 building for production...
✓ 813 modules transformed.
✓ built in ...
```

Aucune erreur de compilation Vue/CSS.

---

## Limites connues (à traiter dans les lots suivants)

- Département / service = `locations` (pas de table dédiée).
- Pas de module maintenance : `overdue_interventions` vaut `0` ; le suivi fin des interventions reste à modéliser.
- Activité des changements non filtrable par département / catégorie / état d'équipement (pas de lien `equipment_changes` → `items`).
- Alertes, validations en attente, derniers mouvements et activités : portée globale temps réel (non restreinte à la période).
- Pas d'évolution en % sur les KPI instantanés (pas d'historique de snapshot) ; la comparaison de période est affichée pour les changements matériels.
- `lucide-vue-next` non installé : icônes SVG inline.
