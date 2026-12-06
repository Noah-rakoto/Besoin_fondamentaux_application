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
CREATE INDEX idx_depense_historique_depense ON depense_historique(id_depense, created_at);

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
CREATE INDEX idx_dh_detail_historique ON dh_detail(id_historique);
