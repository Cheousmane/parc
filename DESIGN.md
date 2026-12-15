# DESIGN.md — Console précise

Direction visuelle : **console d'inventaire** dense, calme et fiable. Le bleu Callme Mali
(`#1d4ed8`) reste la couleur de marque ; il sert de **signal** (action primaire, sélection,
navigation active), jamais de fond décoratif.

## Principes

1. **Une seule grammaire de surfaces** : une carte, un bouton, un badge, un champ, une ombre.
2. **La donnée d'abord** : le mobilier décoratif disparaît au profit de la lisibilité.
3. **Trois niveaux de hiérarchie maximum** : titre de page → section → contenu.
4. **Le bleu est un signal**, pas un fond.
5. **Densité maîtrisée** : tableaux 13 px, lignes 44 px, sections espacées de 24–32 px.
6. **Le mouvement confirme, il ne décore pas** : 120–180 ms, uniquement sur panneaux et
   overlays ; jamais sur recherche, filtres, tri, survol de cartes non cliquables.

## Tokens

Source de vérité : `resources/css/app.css` (variables sémantiques dans `:root` / `.dark`).

| Rôle | Clair | Sombre |
|---|---|---|
| Fond application `--canvas` | `#f5f6f8` | `#080d17` |
| Surface `--surface` | `#ffffff` | `#101827` |
| Surface secondaire `--surface-2` | `#f8fafc` | `#0c1424` |
| Surface tertiaire `--surface-3` | `#eef1f5` | `#162033` |
| Bordure `--line` | `#e3e7ee` | `#1e293b` |
| Bordure forte `--line-strong` | `#cbd5e1` | `#334155` |
| Texte `--ink` | `#0f172a` | `#f1f5f9` |
| Texte secondaire `--ink-2` | `#475569` | `#94a3b8` |
| Texte tertiaire `--ink-3` | `#64748b` | `#7c8aa0` |
| Marque `--brand` | `#1d4ed8` | `#3b82f6` |
| Marque survol `--brand-hover` | `#1e40af` | `#60a5fa` |
| Accent chaud `--accent` | `#b45309` | `#fbbf24` |
| Succès / Alerte / Danger | `#047857` / `#b45309` / `#b91c1c` | `#34d399` / `#fbbf24` / `#f87171` |

Statuts métier : `en_stock` émeraude, `affecte` bleu, `en_reparation` ambre, `reforme`
ardoise, `perdu` rouge. Toujours **point + libellé**, jamais la couleur seule.

## Typographie

- **Inter** (400/500/600/700) pour l'interface ; **JetBrains Mono** pour codes, séries, IP, références (`.mono`).
- Échelle : 12 / 13 / 14 / 16 / 20 / 24 / 32 px.
- Titres : tracking `-0.02em`, `text-wrap: balance`.
- Chiffres : `font-variant-numeric: tabular-nums` partout (KPI, tableaux, quantités).
- En-têtes de tableau : 11 px, uppercase, `0.06em`.

## Espacement, rayons, ombres

- Base 4 px ; gouttière de page 24 px (32 px en desktop large) ; sections 24–32 px.
- Contenu max 1440 px ; sidebar 248 px (rail 72 px).
- Rayons : `8px` contrôles, `12px` cartes, `999px` pastilles.
- Ombres : `--shadow-card` (cartes) et `--shadow-pop` (popovers, palette, modales).
  Pas d'élévation au survol d'une carte non cliquable.

## Mouvement

- `--ease-out: cubic-bezier(0.23, 1, 0.32, 1)`.
- 120 ms feedback, 180 ms panneaux, 240 ms palette / drawer.
- `prefers-reduced-motion: reduce` neutralise toutes les transitions.

## Composants (classes CSS)

- **Surface** : `.card`, `.card-hover`
- **Boutons** : `.btn` + `.btn-primary` / `.btn-secondary` / `.btn-ghost` / `.btn-danger`, `.btn-sm`, `.btn-icon`
- **Champs** : `.field`, `.field-label`, `.field-input`, `.field-help`, `.field-error`
- **Badges** : `.badge` + `.badge-neutral` / `.badge-brand` / `.badge-success` / `.badge-warning` / `.badge-danger`
- **Tableaux** : `.table-wrap` + `.table-modern`
- **Segmented** : `.seg` + `.seg-item` (`aria-pressed`)
- **KPI** : `.kpi-board`, `.kpi-cell`, `.kpi-label`, `.kpi-value`, `.kpi-delta`
- **Palette** : `.cmd-overlay`, `.cmd-panel`, `.cmd-input`, `.cmd-item`
- **Design system** : `resources/js/components/` (ex. `CommandPalette.vue`)

## Écrans de référence

### Connexion
Composition asymétrique 58/42. Panneau gauche navy (`#0b1220`) : marque, phrase de
positionnement, **3 vérités produit** (pas de faux chiffres), motif de grille technique
discret. Panneau droit neutre (`--canvas`), pas de carte : colonne de 380 px centrée,
labels au-dessus des champs, erreur sous le champ + résumé, avertissement Verr. Maj,
affichage du mot de passe, focus auto sur l'identifiant, état de chargement dans le bouton.

### Shell
Sidebar 248 px (rail 72 px mémorisé), état unique sans ouverture au survol. Item actif :
barre verticale 3 px + fond bleu 8 % + texte/icône marque. Topbar : fil d'Ariane + titre à
gauche, recherche `Ctrl/Cmd + K`, thème, alertes, actions de page à droite. Palette de
commandes (`CommandPalette.vue`) : pages, actions, recherche d'équipements. Pied de page
version + environnement.

### Dashboard
1. Barre de période : segmented `Mois · Mois dernier · Trimestre · Année · Personnalisé`.
2. Bandeau d'alertes (uniquement si nécessaire).
3. **Un** bloc KPI à 4 colonnes séparées par des filets (valeurs 32 px tabulaires).
4. Santé du stock : barre segmentée 100 % + légende cliquable.
5. Graphique (2/3) + détail par type (1/3).
6. Activité récente : derniers changements / derniers mouvements.
Squelettes au gabarit exact du contenu ; états vides avec action ; erreur avec « Réessayer ».

## Accessibilité

- Contraste AA : texte secondaire ≥ 4.5:1, grands textes ≥ 3:1.
- Focus visible global (`:focus-visible`), cibles ≥ 36–40 px.
- Tableaux : `<th scope="col">`, tri via `aria-sort` (pages data).
- Overlays : Échap ferme, focus rendu à l'élément d'origine.
- Mentions `sr-only` sur les champs sans label visible.
