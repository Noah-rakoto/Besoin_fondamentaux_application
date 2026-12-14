-- Migration : Table user_preference pour les préférences de l'utilisateur
-- Date : 2026-12-14

CREATE TABLE IF NOT EXISTS user_preference (
    id_user INTEGER PRIMARY KEY,                     -- Une seule ligne par utilisateur
    langue TEXT NOT NULL DEFAULT 'fr',               -- Langues acceptées : App\Utils\Traduction::LANGUES
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    updated_at TEXT NOT NULL,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);
