# BIB-15 — US10 : Historique personnel des emprunts

**Critère Jira :** emprunts en cours et passés avec les dates.

## Critères opérationnels

- L'accès nécessite un compte authentifié.
- Un utilisateur ne voit que ses emprunts.
- Le catalogue des emprunts affiche les titres, dates d'emprunt, dates de retour prévues et dates effectives disponibles.
- Les états Current et Returned reposent sur la présence de `date_retour_effective`.
- Les filtres Tous / En cours / Retournés et la pagination fonctionnent.
- Un historique vide affiche un message.
- Les emprunts conservés liés aux livres archivés restent visibles.

## Contrat de données

La colonne nullable `emprunts.date_retour_effective` est le champ canonique partagé avec BIB-11/BIB-12.
NULL signifie en cours ; une valeur signifie restitué. BIB-12 renseigne ce champ au lieu de supprimer la ligne.
Les règles de disponibilité et la restitution restent sous la responsabilité de BIB-11/BIB-12.
Le statut de l'emprunt ne doit pas être dérivé du statut global du livre.
Les anciennes valeurs de `returned_at` sont copiées vers `date_retour_effective` par une migration de données.
Les lignes déjà supprimées ne peuvent pas être reconstituées par cette migration.

## Vérifications

php artisan test --filter=BorrowingHistoryTest

Les tests isolés créent des emprunts courants et restitués dans une base de test.
Le test d'intégration vérifie aussi qu'un prêt enregistré puis restitué apparaît comme retourné dans l'historique.
