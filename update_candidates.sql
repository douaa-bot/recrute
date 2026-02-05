-- Ajouter le champ CV à la table candidates
ALTER TABLE candidates
ADD COLUMN cv_url VARCHAR(255) AFTER profile_picture; 