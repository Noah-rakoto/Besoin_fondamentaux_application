
## Version Mermaid (affichée directement par GitHub / VS Code)

```mermaid
erDiagram
    users ||--o{ depense : "possède"
    users ||--o| user_preference : "a pour préférences"
    categories ||--o{ depense : "classe"
    depense ||--|{ depense_historique : "a pour historique"
    users ||--o{ depense_historique : "auteur"
    actions ||--o{ depense_historique : "type"
    depense_historique ||--o{ dh_detail : "détaille"

    users {
        INTEGER id_user PK
        TEXT email UK
        TEXT password_hash
        TEXT nom
        TEXT role "user | admin"
        TEXT created_at
        TEXT updated_at
    }
    user_preference {
        INTEGER id_user PK, FK
        TEXT langue "fr | en"
        INTEGER notifications "1 = activées"
        TEXT updated_at
    }
    categories {
        INTEGER id_category PK
        TEXT name UK
        TEXT description "nullable"
        TEXT created_at
        TEXT updated_at
    }
    depense {
        INTEGER id_depense PK
        INTEGER id_user FK
        INTEGER id_category FK
        REAL amount ">= 0"
        TEXT label
        TEXT date_depense
        TEXT cle_envoi "unique par utilisateur, nullable"
        TEXT created_at
        TEXT updated_at
        TEXT deleted_at "NULL = active"
    }
    actions {
        INTEGER id_action PK
        TEXT nom UK "creation, modification, suppression, restauration"
    }
    depense_historique {
        INTEGER id_historique PK
        INTEGER id_depense FK
        INTEGER id_user FK
        INTEGER id_action FK
        TEXT created_at
    }
    dh_detail {
        INTEGER id_detail PK
        INTEGER id_historique FK
        TEXT champ "category, amount, label, date_depense"
        TEXT ancienne_valeur "NULL à la création"
        TEXT nouvelle_valeur
    }
    login_attempts {
        INTEGER id PK
        TEXT email
        TEXT ip
        INTEGER attempted_at "timestamp"
    }
```
