# Enregistrer un emprunt

```mermaid
sequenceDiagram
    actor Bibliothécaire
    participant Route as Routes Laravel
    participant Controller as EmpruntController
    participant DB as Base de données

    Bibliothécaire->>Route: GET /admin/emprunts/create
    Route->>Route: Vérifie auth et rôle admin
    Route->>Controller: create()
    Controller->>DB: Charge comptes actifs et livres actifs disponibles
    DB-->>Controller: Emprunteurs et livres disponibles
    Controller-->>Bibliothécaire: Formulaire de prêt

    Bibliothécaire->>Route: POST /admin/emprunts (user_id, livre_id)
    Route->>Route: Vérifie auth et rôle admin
    Route->>Controller: store(request)
    Controller->>Controller: Valide le compte actif et l'identifiant du livre
    Controller->>DB: Ouvre une transaction et verrouille le compte actif
    DB-->>Controller: Compte emprunteur
    Controller->>DB: Verrouille le livre actif et vérifie statut disponible
    DB-->>Controller: Livre disponible
    Controller->>DB: Compte les prêts dont date_retour_effective est nulle
    DB-->>Controller: Nombre de prêts actifs
    alt Trois prêts actifs déjà enregistrés
        Controller-->>Bibliothécaire: Retourne une erreur de validation
    else Moins de trois prêts actifs
        Controller->>DB: Insère le prêt avec date prévue à +14 jours
        Controller->>DB: Passe le statut du livre à emprunté
        DB-->>Controller: Transaction validée
        Controller-->>Bibliothécaire: Redirige vers la liste des prêts
    end
```
