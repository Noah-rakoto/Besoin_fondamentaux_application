-- Schéma complet SQLite pour une base neuve.
PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id_user INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    nom TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin')),
    email_verified_at TEXT DEFAULT NULL,
    email_verification_token TEXT DEFAULT NULL,
    email_verification_expires_at TEXT DEFAULT NULL,
    pending_email TEXT DEFAULT NULL,
    pending_email_token TEXT DEFAULT NULL,
    pending_email_token_expires_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE TABLE user_preference (
    id_user INTEGER PRIMARY KEY,
    langue TEXT NOT NULL DEFAULT 'fr',
    notifications INTEGER NOT NULL DEFAULT 1 CHECK (notifications IN (0, 1)),
    updated_at TEXT NOT NULL,
    FOREIGN KEY (id_user) REFERENCES users (id_user) ON DELETE CASCADE
);

CREATE TABLE categories (
    id_category INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    description TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE TABLE depense (
    id_depense INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    id_category INTEGER NOT NULL,
    amount REAL NOT NULL CHECK (amount >= 0),
    label TEXT NOT NULL,
    date_depense TEXT NOT NULL,
    cle_envoi TEXT DEFAULT NULL,
    deleted_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY (id_user) REFERENCES users (id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_category) REFERENCES categories (id_category) ON DELETE RESTRICT
);

CREATE TABLE login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip TEXT NOT NULL,
    attempted_at INTEGER NOT NULL
);

CREATE TABLE password_reset_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    used_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id_user) ON DELETE CASCADE
);

CREATE TABLE actions (
    id_action INTEGER PRIMARY KEY AUTOINCREMENT,
    nom TEXT NOT NULL UNIQUE
);

INSERT INTO actions (nom) VALUES
    ('creation'),
    ('modification'),
    ('suppression'),
    ('restauration');

CREATE TABLE depense_historique (
    id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
    id_depense INTEGER NOT NULL,
    id_user INTEGER NOT NULL,
    id_action INTEGER NOT NULL,
    created_at TEXT NOT NULL,
    FOREIGN KEY (id_depense) REFERENCES depense (id_depense) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users (id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_action) REFERENCES actions (id_action) ON DELETE RESTRICT
);

CREATE TABLE dh_detail (
    id_detail INTEGER PRIMARY KEY AUTOINCREMENT,
    id_historique INTEGER NOT NULL,
    champ TEXT NOT NULL,
    ancienne_valeur TEXT,
    nouvelle_valeur TEXT,
    FOREIGN KEY (id_historique) REFERENCES depense_historique (id_historique) ON DELETE CASCADE
);

CREATE TABLE audit_log (
    id_log INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER DEFAULT NULL,
    action TEXT NOT NULL,
    target TEXT DEFAULT NULL,
    ip_address TEXT DEFAULT NULL,
    created_at TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users (id_user) ON DELETE SET NULL
);

CREATE TABLE commandes (
    id       INTEGER PRIMARY KEY AUTOINCREMENT,
    client   TEXT NOT NULL,
    montant  INTEGER NOT NULL,       -- en Ariary
    statut   TEXT NOT NULL DEFAULT 'en_attente',
    date_cmd TEXT NOT NULL           -- 'AAAA-MM-JJ'
);

CREATE UNIQUE INDEX idx_depense_cle_envoi ON depense (id_user, cle_envoi);
CREATE INDEX idx_users_ev_token ON users (email_verification_token);
CREATE INDEX idx_users_pe_token ON users (pending_email_token);
CREATE INDEX idx_dh_detail_historique ON dh_detail (id_historique);
CREATE INDEX idx_depense_historique_depense ON depense_historique (id_depense, created_at);
CREATE INDEX idx_login_attempts_email ON login_attempts (email, attempted_at);
CREATE INDEX idx_login_attempts_ip ON login_attempts (ip, attempted_at);
CREATE INDEX idx_password_reset_tokens_token ON password_reset_tokens (token);
CREATE INDEX idx_password_reset_tokens_expires_at ON password_reset_tokens (expires_at);
CREATE INDEX idx_audit_log_user ON audit_log (user_id, created_at);
CREATE INDEX idx_audit_log_action ON audit_log (action, created_at);
CREATE INDEX idx_audit_log_created ON audit_log (created_at);
