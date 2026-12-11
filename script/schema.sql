PRAGMA foreign_keys = ON;

CREATE TABLE users (
    id_user INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    nom TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin')),
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE TABLE categories (
    id_category INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    description TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE TABLE depense(
    id_depense INTEGER PRIMARY KEY AUTOINCREMENT,
    id_user INTEGER NOT NULL,
    id_category INTEGER NOT NULL,
    amount REAL NOT NULL CHECK (amount >= 0),
    label TEXT NOT NULL,
    date_depense TEXT NOT NULL,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_category) REFERENCES categories(id_category) ON DELETE RESTRICT
);
-- Failed logins, used to limit brute-force attempts (see App\Model\LoginAttempt)
CREATE TABLE IF NOT EXISTS login_attempts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    email TEXT NOT NULL,
    ip TEXT NOT NULL,
    attempted_at INTEGER NOT NULL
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

-- Une ligne par action sur une dépense : qui, quand, quoi.
CREATE TABLE depense_historique(
    id_historique INTEGER PRIMARY KEY AUTOINCREMENT,
    id_depense INTEGER NOT NULL,
    id_user INTEGER NOT NULL,
    id_action INTEGER NOT NULL,
    created_at TEXT NOT NULL,
    FOREIGN KEY (id_depense) REFERENCES depense(id_depense) ON DELETE CASCADE,
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    FOREIGN KEY (id_action) REFERENCES actions(id_action) ON DELETE RESTRICT
);

-- Détail d'une action : une ligne par champ modifié.
-- (aucune ligne pour suppression / restauration : aucun champ ne change)
CREATE TABLE dh_detail(
    id_detail INTEGER PRIMARY KEY AUTOINCREMENT,
    id_historique INTEGER NOT NULL,
    champ TEXT NOT NULL,                -- 'category', 'amount', 'label', 'date_depense'
    ancienne_valeur TEXT,               -- NULL à la création
    nouvelle_valeur TEXT,
    FOREIGN KEY (id_historique) REFERENCES depense_historique(id_historique) ON DELETE CASCADE
);

-- Active: 1796630600539@@127.0.0.1@3306
ALTER TABLE depense
ADD COLUMN deleted_at TEXT NULL;
CREATE INDEX idx_dh_detail_historique ON dh_detail(id_historique);
CREATE INDEX idx_depense_historique_depense ON depense_historique(id_depense, created_at);
CREATE INDEX IF NOT EXISTS idx_login_attempts_email ON login_attempts(email, attempted_at);
CREATE INDEX IF NOT EXISTS idx_login_attempts_ip ON login_attempts(ip, attempted_at);

-- Journal des actions sensibles (connexions, suppressions, changements de rôle, etc.)
CREATE TABLE IF NOT EXISTS audit_log (
    id_log INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER DEFAULT NULL,
    action TEXT NOT NULL,
    target TEXT DEFAULT NULL,
    ip_address TEXT DEFAULT NULL,
    created_at TEXT NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id_user) ON DELETE SET NULL
);

CREATE INDEX IF NOT EXISTS idx_audit_log_user ON audit_log(user_id, created_at);
CREATE INDEX IF NOT EXISTS idx_audit_log_action ON audit_log(action, created_at);
CREATE INDEX IF NOT EXISTS idx_audit_log_created ON audit_log(created_at);
