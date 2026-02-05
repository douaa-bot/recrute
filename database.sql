-- Création de la base de données
DROP DATABASE IF EXISTS recruitment_db;
CREATE DATABASE IF NOT EXISTS recruitment_db;
USE recruitment_db;

-- Table des villes (créée en premier car référencée par d'autres tables)
CREATE TABLE cities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    postal_code VARCHAR(10) NOT NULL,
    country VARCHAR(100) NOT NULL DEFAULT 'France',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des niveaux d'études (créée avant candidates car référencée)
CREATE TABLE education_levels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des utilisateurs
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('recruiter', 'candidate') NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Table des entreprises
CREATE TABLE companies (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    address TEXT,
    website VARCHAR(255),
    logo_url VARCHAR(255),
    city_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (city_id) REFERENCES cities(id)
);

-- Table des recruteurs
CREATE TABLE recruiters (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    company_id INT NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (company_id) REFERENCES companies(id)
);

-- Table des candidats
CREATE TABLE candidates (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    address TEXT,
    birth_date DATE,
    profile_completed BOOLEAN DEFAULT FALSE,
    cv_url VARCHAR(255),
    education_level_id INT,
    profile_picture VARCHAR(255),
    current_position VARCHAR(255),
    city_id INT,
    linkedin_url VARCHAR(255),
    portfolio_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (education_level_id) REFERENCES education_levels(id),
    FOREIGN KEY (city_id) REFERENCES cities(id)
);

-- Table des catégories d'emploi
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des offres d'emploi
CREATE TABLE jobs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    company_id INT NOT NULL,
    category_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    requirements TEXT,
    location VARCHAR(255) NOT NULL,
    contract_type ENUM('CDI', 'CDD', 'Stage', 'Alternance') NOT NULL,
    salary_min INT,
    salary_max INT,
    status ENUM('active', 'closed') DEFAULT 'active',
    city_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (company_id) REFERENCES companies(id),
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (city_id) REFERENCES cities(id)
);

-- Table des candidatures
CREATE TABLE applications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    job_id INT NOT NULL,
    candidate_id INT NOT NULL,
    cover_letter TEXT,
    status ENUM('pending', 'reviewed', 'accepted', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (job_id) REFERENCES jobs(id),
    FOREIGN KEY (candidate_id) REFERENCES candidates(id)
);

-- Table des compétences des candidats
CREATE TABLE candidate_skills (
    id INT PRIMARY KEY AUTO_INCREMENT,
    candidate_id INT NOT NULL,
    skill_name VARCHAR(100) NOT NULL,
    level ENUM('beginner', 'intermediate', 'advanced', 'expert') NOT NULL,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE
);

-- Table des expériences des candidats
CREATE TABLE candidate_experiences (
    id INT PRIMARY KEY AUTO_INCREMENT,
    candidate_id INT NOT NULL,
    company_name VARCHAR(255) NOT NULL,
    position VARCHAR(255) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    description TEXT,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE
);

-- Table des formations des candidats
CREATE TABLE candidate_education (
    id INT PRIMARY KEY AUTO_INCREMENT,
    candidate_id INT NOT NULL,
    institution VARCHAR(255) NOT NULL,
    degree VARCHAR(255) NOT NULL,
    field_of_study VARCHAR(255) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE,
    description TEXT,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE
);

-- Insertion des niveaux d'études de base
INSERT INTO education_levels (name, description) VALUES
('Bac', 'Baccalauréat'),
('Bac+2', 'BTS, DUT, DEUG'),
('Bac+3', 'Licence, Bachelor'),
('Bac+4', 'Maîtrise, Master 1'),
('Bac+5', 'Master 2, MBA'),
('Doctorat', 'Doctorat');

-- Insertion de quelques villes principales
INSERT INTO cities (name, postal_code) VALUES
('Paris', '75000'),
('Lyon', '69000'),
('Marseille', '13000'),
('Bordeaux', '33000'),
('Lille', '59000'),
('Toulouse', '31000'),
('Nantes', '44000'),
('Strasbourg', '67000'),
('Montpellier', '34000'),
('Rennes', '35000');

-- Insertion de quelques catégories d'emploi
INSERT INTO categories (name, description) VALUES
('Informatique', 'Emplois dans le domaine de l''informatique et des technologies'),
('Marketing', 'Emplois dans le marketing et la communication'),
('Finance', 'Emplois dans la finance et la comptabilité'),
('Ressources Humaines', 'Emplois dans les ressources humaines'),
('Ventes', 'Emplois dans le domaine des ventes'),
('Ingénierie', 'Emplois dans l''ingénierie et la technique'); 