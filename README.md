# Site de Recrutement

Un site web de recrutement permettant aux entreprises de publier des offres d'emploi et aux candidats de postuler.

## Fonctionnalités

### Espace Recruteur
- Inscription et connexion
- Gestion des offres d'emploi (ajout, modification, suppression)
- Liste des offres publiées

### Espace Candidat
- Inscription détaillée avec profil complet
- Connexion
- Consultation des offres
- Candidature aux offres
- Suivi des candidatures

## Installation

1. Cloner le repository
2. Configurer la base de données dans `config.php`
3. Importer le fichier `database.sql` dans votre base de données MySQL
4. Configurer votre serveur web (Apache/Nginx) pour pointer vers le dossier du projet

## Structure de la base de données

- users : Table principale des utilisateurs
- recruiters : Informations spécifiques aux recruteurs
- candidates : Profils des candidats
- jobs : Offres d'emploi
- applications : Candidatures
- categories : Catégories d'emploi
- companies : Informations sur les entreprises

## Technologies utilisées

- Frontend : HTML5, CSS3, Bootstrap
- Backend : PHP
- Base de données : MySQL
- Sécurité : Validation de formulaire, hachage des mots de passe, sessions sécurisées 