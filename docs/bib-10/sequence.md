# BIB-10 — Diagramme de séquence

```mermaid
sequenceDiagram
    actor U as Utilisateur connecté
    participant V as Catalogue livres.index
    participant R as Route GET /livres
    participant C as LivreController.index
    participant M as Livre et Categorie
    participant DB as Base de données
    U->>V: Saisir titre/auteur et choisir catégorie
    V->>R: GET /livres?search=...&genre=...
    alt Non connecté
        R-->>U: Redirection vers login
    else Authentifié
        R->>C: index(Request)
        C->>C: Valider search et genre
        alt Invalide
            C-->>U: Message de validation
        else Valide
            C->>M: Catégories et genres des livres actifs
            M->>DB: SELECT nom, DISTINCT genre
            DB-->>M: Choix des catégories
            C->>M: Recherche, filtre, tri et pagination
            M->>DB: SELECT livres WHERE archived_at IS NULL
            DB-->>M: Résultats avec statut
            M-->>C: Données paginées
            C-->>V: Rendre la vue existante
            V-->>U: Livres et statuts ou No books found
        end
    end
```

Source PlantUML : [BIB-10-book-search-sequence.puml](../diagrams/BIB-10-book-search-sequence.puml).
