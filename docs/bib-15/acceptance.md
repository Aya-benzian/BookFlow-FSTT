# BIB-15 — US10 : Historique personnel des emprunts

**Critère Jira :** emprunts en cours et passés avec les dates.

## Critères opérationnels

- L'accès nécessite un compte authentifié.
- Un utilisateur ne voit que ses emprunts.
- Le catalogue des emprunts affiche les titres, dates d'emprunt, dates de retour prévues et dates effectives disponibles.
- Les états Current et Returned reposent sur la présence de returned_at.
- Les filtres Tous / En cours / Retournés et la pagination fonctionnent.
- Un historique vide affiche un message.
- Les emprunts conservés liés aux livres archivés restent visibles.

## Contrat de données à valider avec BIB-11 et BIB-12

La colonne nullable emprunts.returned_at est le contrat proposé, cohérent avec le projet de référence.
NULL signifie en cours ; une valeur signifie restitué. Une seule migration doit ajouter cette colonne.
BIB-12 doit clôturer l'emprunt en renseignant returned_at au lieu de supprimer la ligne.
Les règles de disponibilité et la restitution restent sous la responsabilité de BIB-11/BIB-12.
Le statut de l'emprunt ne doit pas être dérivé du statut global du livre.
Si d'autres traitements considèrent simplement l'existence d'un emprunt comme actif, leurs propriétaires
doivent les adapter à whereNull('returned_at') lorsque les retours seront conservés.
Les lignes déjà supprimées ne peuvent pas être reconstituées par cette migration.

## Vérifications

php artisan test --filter=BorrowingHistoryTest

Les tests isolés créent des emprunts courants et restitués dans une base de test.
Ils ne prouvent pas la conservation après une restitution réelle tant que BIB-12 n'est pas intégré.
Le test bout en bout doit être effectué après coordination avec Salma.
