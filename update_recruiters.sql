-- Ajouter les champs manquants à la table recruiters
ALTER TABLE recruiters
ADD COLUMN address TEXT,
ADD COLUMN birth_date DATE,
ADD COLUMN profile_completed BOOLEAN DEFAULT FALSE,
ADD COLUMN cv_url VARCHAR(255),
ADD COLUMN education_level_id INT,
ADD COLUMN profile_picture VARCHAR(255),
ADD COLUMN current_position VARCHAR(255),
ADD COLUMN city_id INT,
ADD COLUMN linkedin_url VARCHAR(255),
ADD COLUMN portfolio_url VARCHAR(255),
ADD COLUMN about TEXT,
ADD FOREIGN KEY (education_level_id) REFERENCES education_levels(id),
ADD FOREIGN KEY (city_id) REFERENCES cities(id);

-- Créer la table des compétences des recruteurs
CREATE TABLE recruiter_skills (
    id INT PRIMARY KEY AUTO_INCREMENT,
    recruiter_id INT NOT NULL,
    skill_name VARCHAR(100) NOT NULL,
    level ENUM('beginner', 'intermediate', 'advanced', 'expert') NOT NULL,
    FOREIGN KEY (recruiter_id) REFERENCES recruiters(id) ON DELETE CASCADE
);

-- Créer la table des expériences des recruteurs
CREATE TABLE recruiter_experiences (
    id INT PRIMARY KEY AUTO_INCREMENT,
    recruiter_id INT NOT NULL,
    company_name VARCHAR(255) NOT NULL,
    position VARCHAR(255) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    description TEXT,
    FOREIGN KEY (recruiter_id) REFERENCES recruiters(id) ON DELETE CASCADE
);

-- Créer la table des formations des recruteurs
CREATE TABLE recruiter_education (
    id INT PRIMARY KEY AUTO_INCREMENT,
    recruiter_id INT NOT NULL,
    institution VARCHAR(255) NOT NULL,
    degree VARCHAR(255) NOT NULL,
    field_of_study VARCHAR(255) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    description TEXT,
    FOREIGN KEY (recruiter_id) REFERENCES recruiters(id) ON DELETE CASCADE
); 