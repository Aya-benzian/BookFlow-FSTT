# BIB-10 — Rechercher un livre et voir son statut

Hakima Fiach — US5 — Sprint 1 (28–30 décembre) — 5 SP.

## Critères d'acceptation
- Un utilisateur connecté peut rechercher des livres par titre ou auteur.
- Il peut filtrer par catégorie seule ou avec le mot-clé.
- Les résultats affichent le statut réel enregistré (disponible, emprunté, reservé).
- Les livres archivés ne sont jamais retournés dans le catalogue public.
- Les paramètres restent présents lors de la pagination ; les résultats vides sont signalés.

## Intégration avec BIB-6, BIB-8 et BIB-9
Le catalogue existant est GET /livres, route livres.index, avec le middleware commun.
Le contrôleur réutilise Livre::actifs() fourni par BIB-9 et le modèle Categorie de BIB-8.
La table livres utilise genre (texte) ; categories utilise nom. Les choix proviennent des noms
enregistrés et des genres des livres actifs pour ne pas masquer les données existantes.
Une association par clé étrangère et la propagation des renommages restent à convenir avec l'équipe.
La recherche lit livres.statut et ne recalcule pas les disponibilités par exemplaire.
Aucun CRUD, nouvelle migration, prêt, réservation ou ressource numérique ajouté par BIB-10.

## Validation
Exécuter php artisan test --filter=BookSearchTest dans une base SQLite en mémoire.
Douze tests sont préparés ; les résultats doivent être enregistrés après exécution réelle.
Conserver les captures de l'interface et la pull request ; ne pas déclarer BIB-10 terminée avant revue.
