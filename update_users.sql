-- Modifier la table users pour ajouter des valeurs par défaut
ALTER TABLE users
MODIFY COLUMN first_name VARCHAR(100) NOT NULL DEFAULT '',
MODIFY COLUMN last_name VARCHAR(100) NOT NULL DEFAULT '',
MODIFY COLUMN email VARCHAR(255) NOT NULL DEFAULT ''; 