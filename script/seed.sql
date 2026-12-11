-- Données de test (SQLite) — à exécuter après schema.sql
--   sqlite3 database.sqlite < script/schema.sql
--   sqlite3 database.sqlite < script/seed.sql
--
-- Comptes (mot de passe en clair UNIQUEMENT ici, pour les tests) :
--   admin@depense.test  / admin123  (admin)
--   alice@depense.test  / user123   (user, beaucoup de dépenses → pagination)
--   bob@depense.test    / user123   (user, peu de dépenses → tester l'accès aux données d'autrui)
--   carol@depense.test  / user123   (user non vérifié, aucune dépense → tester ces états)
--
-- Les dates sont relatives à aujourd'hui (date('now')) pour que le tableau
-- de bord « mois en cours » ait toujours des données.

PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------- users
INSERT INTO users (
    email, password_hash, nom, role,
    email_verified_at, email_verification_token, email_verification_expires_at,
    pending_email, pending_email_token, pending_email_token_expires_at,
    created_at, updated_at
) VALUES
    ('admin@depense.test', '$2y$12$GMdo11Bad.3i0fWq5DorM.HsZU14ajVc6GKoyO.duP/rmGHWpmJ0C', 'Admin',        'admin', datetime('now', '-1 year'),  NULL, NULL, NULL, NULL, NULL, datetime('now', '-1 year'),  datetime('now', '-1 year')),
    ('alice@depense.test', '$2y$12$8UHPsH5y949pyyzvmXbY/OfubWfkwIovIJ1ZyFmPdImxHUJiz4tmC', 'Alice Rakoto', 'user',  datetime('now', '-8 months'), NULL, NULL, NULL, NULL, NULL, datetime('now', '-8 months'), datetime('now', '-8 months')),
    ('bob@depense.test',   '$2y$12$8UHPsH5y949pyyzvmXbY/OfubWfkwIovIJ1ZyFmPdImxHUJiz4tmC', 'Bob Randria',  'user',  datetime('now', '-2 months'), NULL, NULL, NULL, NULL, NULL, datetime('now', '-2 months'), datetime('now', '-2 months')),
    ('carol@depense.test', '$2y$12$8UHPsH5y949pyyzvmXbY/OfubWfkwIovIJ1ZyFmPdImxHUJiz4tmC', 'Carol Rasoa',  'user',  NULL, NULL, NULL, NULL, NULL, NULL, datetime('now', '-3 days'), datetime('now', '-3 days'));

-- Aucune entrée password_reset_tokens : des jetons ne sont créés qu'à la demande.

-- ----------------------------------------------------------- categories
INSERT INTO categories (name, description, created_at, updated_at) VALUES
    ('Alimentation', 'Courses, marché, supermarché',          datetime('now', '-1 year'), datetime('now', '-1 year')),
    ('Transport',    'Taxi-be, carburant, taxi',              datetime('now', '-1 year'), datetime('now', '-1 year')),
    ('Logement',     'Loyer, eau, électricité',               datetime('now', '-1 year'), datetime('now', '-1 year')),
    ('Santé',        'Pharmacie, consultations',              datetime('now', '-1 year'), datetime('now', '-1 year')),
    ('Loisirs',      'Sorties, cinéma, abonnements',          datetime('now', '-1 year'), datetime('now', '-1 year')),
    ('Études',       'Frais de scolarité, livres, fournitures', datetime('now', '-1 year'), datetime('now', '-1 year')),
    ('Communication','Crédit téléphone, internet',            datetime('now', '-1 year'), datetime('now', '-1 year')),
    ('Divers',       NULL,                                    datetime('now', '-1 year'), datetime('now', '-1 year'));
-- « Divers » n'a aucune dépense → catégorie supprimable (les autres doivent être bloquées).

-- -------------------------------------------- dépenses écrites à la main
-- Alice (id 2) : mois en cours, pour le tableau de bord
INSERT INTO depense (id_user, id_category, amount, label, date_depense, created_at, updated_at) VALUES
    (2, 3, 350000, 'Loyer',                     date('now', 'start of month'),            datetime('now'), datetime('now')),
    (2, 3,  45000, 'Facture Jirama',            date('now', 'start of month', '+2 days'), datetime('now'), datetime('now')),
    (2, 1,  62500, 'Courses supermarché',       date('now', '-1 day'),                    datetime('now'), datetime('now')),
    (2, 1,   8000, 'Marché du samedi',          date('now'),                              datetime('now'), datetime('now')),
    (2, 2,  25000, 'Carburant moto',            date('now', '-2 days'),                   datetime('now'), datetime('now')),
    (2, 7,  10000, 'Forfait internet',          date('now', 'start of month'),            datetime('now'), datetime('now')),
    (2, 4,  18500, 'Pharmacie',                 date('now', '-3 days'),                   datetime('now'), datetime('now')),
    (2, 5,  15000, 'Cinéma',                    date('now', '-4 days'),                   datetime('now'), datetime('now')),
    (2, 6, 120000, 'Frais d''inscription',      date('now', 'start of month', '+1 day'),  datetime('now'), datetime('now')),
    (2, 1,      0, 'Repas offert (montant nul)', date('now'),                             datetime('now'), datetime('now'));

-- Bob (id 3) : quelques dépenses seulement
INSERT INTO depense (id_user, id_category, amount, label, date_depense, created_at, updated_at) VALUES
    (3, 1, 30000, 'Courses',          date('now', '-1 day'),   datetime('now'), datetime('now')),
    (3, 2,  2400, 'Taxi-be (4 trajets)', date('now', '-2 days'), datetime('now'), datetime('now')),
    (3, 5, 50000, 'Concert',          date('now', '-10 days'), datetime('now'), datetime('now')),
    (3, 7,  5000, 'Crédit téléphone', date('now', '-1 month'), datetime('now'), datetime('now')),
    (3, 4, 12000, 'Consultation',     date('now', '-1 month', '-5 days'), datetime('now'), datetime('now'));

-- ---------------------------------- dépenses générées (pagination / tri)
-- 200 dépenses pour Alice réparties sur les 6 derniers mois.
WITH RECURSIVE seq(n) AS (
    SELECT 1
    UNION ALL
    SELECT n + 1 FROM seq WHERE n < 200
)
INSERT INTO depense (id_user, id_category, amount, label, date_depense, created_at, updated_at)
SELECT
    2,
    (n % 7) + 1,                                   -- catégories 1 à 7 (jamais « Divers »)
    ((n * 7919) % 95 + 1) * 500,                   -- montant entre 500 et 47 500 Ar
    CASE (n % 7) + 1
        WHEN 1 THEN 'Courses #' || n
        WHEN 2 THEN 'Transport #' || n
        WHEN 3 THEN 'Charges #' || n
        WHEN 4 THEN 'Santé #' || n
        WHEN 5 THEN 'Sortie #' || n
        WHEN 6 THEN 'Fournitures #' || n
        ELSE        'Recharge #' || n
    END,
    date('now', '-' || (n % 180 + 7) || ' days'),  -- entre 7 et 186 jours en arrière
    datetime('now', '-' || (n % 180 + 7) || ' days'),
    datetime('now', '-' || (n % 180 + 7) || ' days')
FROM seq;
