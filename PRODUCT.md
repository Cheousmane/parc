# PRODUCT.md — Gestion Parc Informatique Callme Mali

## Produit

Application interne de gestion du parc informatique de **Callme Mali** : inventaire des
équipements, mouvements de stock, affectations aux collaborateurs, changements
(remplacements / validations), journal d'audit et rapports d'export.

Ce n'est pas un produit marketing : c'est un **outil de travail quotidien** pour une équipe
IT qui doit retrouver une information fiable en quelques secondes.

## Utilisateurs

| Rôle | Usage principal | Contexte |
|---|---|---|
| Administrateur | Tous les écrans, comptes, référentiels, paramètres | Poste fixe, écran large |
| Technicien | Stock, équipements, mouvements, changements, rapports | Poste fixe + consultation mobile ponctuelle |
| Utilisateur | Consultation / saisie limitée | Poste fixe |

Usage majoritaire : **desktop bureau** (1280–1920 px). Mobile : consultation et actions
simples, pas le parcours principal.

## Tâches clés (par ordre de fréquence)

1. Retrouver un équipement (recherche par code, série, nom) et voir son statut / son affectation.
2. Enregistrer une entrée, une affectation, un retour, un départ en réparation ou une réforme.
3. Traiter les changements en attente de validation.
4. Surveiller les alertes : garanties expirées, garanties < 30 jours, stock bas.
5. Exporter un état (PDF, Excel, CSV) pour un rapport ou un audit.
6. Administrer les comptes, référentiels et préférences.

## Contraintes et principes

- **Traçabilité avant tout** : chaque action doit être lisible, horodatée et attribuée.
- **Pas de fausse donnée** : aucun chiffre décoratif inventé, aucun KPI sans source réelle.
- **Français** pour toute l'interface ; les libellés métier sont ceux des utilisateurs.
- **Fonctionne en intranet** (XAMPP / Apache, accès partagé) ; éviter les dépendances fragiles.
- **Thème clair par défaut**, thème sombre complet et équivalent.
- **Accessibilité AA** : contraste, focus visible, cibles ≥ 40 px, pas de couleur seule.
- Aucune modification des données applicatives sans validation explicite.

## Vocabulaire métier

- **Équipement** : matériel inventorié (code, type, marque, modèle, n° de série, statut).
- **Changement** : remplacement d'un équipement, soumis à validation (`pending`, `approved`, `rejected`).
- **Mouvement** : entrée, sortie, retour, transfert, réparation, retour réparation, réforme.
- **Statuts équipement** : `en_stock`, `affecte`, `en_reparation`, `reforme`, `perdu`.
- **Référentiels** : catégories, lieux, fournisseurs.

## Critères de succès de la refonte

- Une seule grammaire visuelle (cartes, boutons, champs, badges, tableaux).
- Le dashboard répond en 3 questions : *que s'est-il passé sur la période ?*, *quel est l'état du parc ?*, *que faut-il traiter maintenant ?*
- La page de connexion inspire confiance sans chiffres marketing.
- Aucune régression fonctionnelle : routes, API et données inchangées.
