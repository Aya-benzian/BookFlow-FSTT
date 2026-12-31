# BIB-15 — Diagramme de séquence

```mermaid
sequenceDiagram
    actor U as Utilisateur connecté
    participant V as Navigation / Vue Blade
    participant R as Route /emprunts
    participant C as EmpruntController
    participant M as Emprunt / Livre
    participant DB as Base de données
    U->>V: Ouvrir Loans & History
    V->>R: GET /emprunts?status=...
    R->>R: Vérifier auth et verified
    alt Utilisateur non connecté
        R-->>U: Redirection vers la connexion
    else Utilisateur authentifié
        R->>C: index(Request)
        C->>C: Valider le filtre
        C->>M: Emprunts de l'utilisateur
        M->>DB: SELECT avec user_id, filtre et pagination
        DB-->>M: Emprunts et livres associés
        M-->>C: Résultats
        C-->>V: Historique et états
        V-->>U: Afficher dates ou message vide
    end
```

Voir [source PlantUML](../diagrams/BIB-15-borrowing-history-sequence.puml).
