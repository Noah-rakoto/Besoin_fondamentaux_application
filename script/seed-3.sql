-- Données de volume (SQLite) — 1 000 000 dépenses supplémentaires.
-- À exécuter APRÈS seed.sql (utilise les users 2 et 3 et les catégories 1 à 7).
-- Indépendant de seed-2.sql (peut être lancé avec ou sans) :
--   sqlite3 database.sqlite < script/schema.sql
--   sqlite3 database.sqlite < script/seed.sql
--   sqlite3 database.sqlite < script/seed-3.sql
--
-- Volume généré : 1 000 000 dépenses, ~1 020 000 lignes d'historique,
-- 4 000 000 lignes dh_detail (≈ 6 M lignes au total, la base passe à ~350 Mo, ~7 s d'exécution).
--
-- Répartition :
--   - Alice (id 2) : 700 000 dépenses, Bob (id 3) : 300 000 dépenses
--   - Carol (id 4) reste sans dépense (état « liste vide »)
--   - catégories 1 à 7 uniquement (« Divers » reste supprimable)
--   - dates réparties sur les 730 derniers jours
--   - ~2 % des dépenses sont dans la corbeille (deleted_at non NULL)
--   - chaque dépense a sa ligne d'historique « creation » (+ détails),
--     les dépenses supprimées ont en plus une ligne « suppression »
--   - libellés numérotés à partir de #10001 (pas de collision avec seed-2)

PRAGMA journal_mode = MEMORY;
PRAGMA synchronous = OFF;
PRAGMA cache_size = -200000;
PRAGMA temp_store = MEMORY;

PRAGMA foreign_keys = ON;

BEGIN TRANSACTION;

-- Table temporaire : on garde la correspondance n → id_depense pour l'historique.
CREATE TEMP TABLE seed3_map (n INTEGER PRIMARY KEY, id_depense INTEGER);

-- ------------------------------------------------------------- dépenses
WITH RECURSIVE seq(n) AS (
    SELECT 1
    UNION ALL
    SELECT n + 1 FROM seq WHERE n < 1000000
),
gen AS (
    SELECT
        n,
        CASE WHEN n % 10 < 7 THEN 2 ELSE 3 END                      AS id_user,
        ((n * 31) % 7) + 1                                          AS id_category,
        (n * 2654435761) % 1000                                     AS h,      -- pseudo-aléa stable
        ((n * 7919) % 730)                                          AS jours   -- 0 à 729 jours en arrière
    FROM seq
)
INSERT INTO depense (id_user, id_category, amount, label, date_depense, created_at, updated_at, deleted_at)
SELECT
    id_user,
    id_category,
    CASE id_category                                              -- montants plausibles (Ar) par catégorie
        WHEN 1 THEN (h % 120 + 1) * 500                           --   500 –  60 000
        WHEN 2 THEN (h % 60 + 1) * 400                            --   400 –  24 000
        WHEN 3 THEN (h % 80 + 5) * 5000                           -- 25 000 – 420 000
        WHEN 4 THEN (h % 100 + 1) * 500                           --   500 –  50 000
        WHEN 5 THEN (h % 70 + 1) * 1000                           --  1 000 –  70 000
        WHEN 6 THEN (h % 60 + 1) * 2500                           --  2 500 – 150 000
        ELSE        (h % 40 + 1) * 500                            --   500 –  20 000
    END,
    CASE id_category
        WHEN 1 THEN CASE h % 6 WHEN 0 THEN 'Courses supermarché' WHEN 1 THEN 'Marché' WHEN 2 THEN 'Boulangerie'
                               WHEN 3 THEN 'Épicerie' WHEN 4 THEN 'Riz (sac)' ELSE 'Fruits et légumes' END
        WHEN 2 THEN CASE h % 5 WHEN 0 THEN 'Taxi-be' WHEN 1 THEN 'Carburant moto' WHEN 2 THEN 'Taxi'
                               WHEN 3 THEN 'Ticket bus' ELSE 'Réparation moto' END
        WHEN 3 THEN CASE h % 4 WHEN 0 THEN 'Loyer' WHEN 1 THEN 'Facture Jirama' WHEN 2 THEN 'Eau'
                               ELSE 'Gaz' END
        WHEN 4 THEN CASE h % 4 WHEN 0 THEN 'Pharmacie' WHEN 1 THEN 'Consultation' WHEN 2 THEN 'Analyses'
                               ELSE 'Dentiste' END
        WHEN 5 THEN CASE h % 5 WHEN 0 THEN 'Cinéma' WHEN 1 THEN 'Restaurant' WHEN 2 THEN 'Concert'
                               WHEN 3 THEN 'Abonnement streaming' ELSE 'Sortie entre amis' END
        WHEN 6 THEN CASE h % 4 WHEN 0 THEN 'Livres' WHEN 1 THEN 'Fournitures' WHEN 2 THEN 'Photocopies'
                               ELSE 'Frais de scolarité' END
        ELSE        CASE h % 3 WHEN 0 THEN 'Crédit téléphone' WHEN 1 THEN 'Forfait internet'
                               ELSE 'Recharge mobile' END
    END || ' #' || (10000 + n),
    date('now', '-' || jours || ' days'),
    datetime('now', '-' || jours || ' days', 'start of day', '+' || (8 + h % 12) || ' hours'),
    datetime('now', '-' || jours || ' days', 'start of day', '+' || (8 + h % 12) || ' hours'),
    CASE WHEN n % 50 = 0
         THEN datetime('now', '-' || (jours / 2) || ' days', 'start of day', '+20 hours')
         ELSE NULL
    END
FROM gen
ORDER BY n;

-- Les 1 000 000 lignes viennent d'être insérées dans l'ordre de n.
INSERT INTO seed3_map (n, id_depense)
SELECT ROW_NUMBER() OVER (ORDER BY id_depense), id_depense
FROM depense
WHERE id_depense > (SELECT MAX(id_depense) - 1000000 FROM depense);

-- ------------------------------------------- historique : création
INSERT INTO depense_historique (id_depense, id_user, id_action, created_at)
SELECT d.id_depense, d.id_user, (SELECT id_action FROM actions WHERE nom = 'creation'), d.created_at
FROM seed3_map m
JOIN depense d ON d.id_depense = m.id_depense
ORDER BY m.n;

INSERT INTO dh_detail (id_historique, champ, ancienne_valeur, nouvelle_valeur)
SELECT h.id_historique, f.champ, NULL,
       CASE f.champ
           WHEN 'category'     THEN c.name
           WHEN 'amount'       THEN CAST(d.amount AS TEXT)
           WHEN 'label'        THEN d.label
           ELSE                     d.date_depense
       END
FROM seed3_map m
JOIN depense d             ON d.id_depense = m.id_depense
JOIN categories c          ON c.id_category = d.id_category
JOIN depense_historique h  ON h.id_depense = d.id_depense
                          AND h.id_action = (SELECT id_action FROM actions WHERE nom = 'creation')
CROSS JOIN (SELECT 'category' AS champ UNION ALL SELECT 'amount'
            UNION ALL SELECT 'label' UNION ALL SELECT 'date_depense') f;

-- ---------------------------------------- historique : suppression
INSERT INTO depense_historique (id_depense, id_user, id_action, created_at)
SELECT d.id_depense, d.id_user, (SELECT id_action FROM actions WHERE nom = 'suppression'), d.deleted_at
FROM seed3_map m
JOIN depense d ON d.id_depense = m.id_depense
WHERE d.deleted_at IS NOT NULL
ORDER BY m.n;

DROP TABLE seed3_map;

COMMIT;
