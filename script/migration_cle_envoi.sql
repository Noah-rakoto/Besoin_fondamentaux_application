-- Migration : Colonne cle_envoi de depense, pour ne pas créer de doublon quand l'utilisateur réessaie
-- Date : 2026-12-15
-- À exécuter une seule fois (ALTER TABLE échoue si la colonne existe déjà)

ALTER TABLE depense ADD COLUMN cle_envoi TEXT DEFAULT NULL;   -- Identifiant du formulaire d'ajout, NULL pour les anciennes dépenses

-- Une clé ne sert qu'une fois par utilisateur (plusieurs NULL restent autorisés)
CREATE UNIQUE INDEX IF NOT EXISTS idx_depense_cle_envoi ON depense(id_user, cle_envoi);
