# CapJob&Help

Plateforme d'insertion professionnelle pour les personnes en situation de handicap : consultation d'offres d'emploi adaptées, contact et assistance, espace entreprise pour publier des offres.

## Fonctionnalités

- Page d'accueil avec lecture vocale (accessibilité)
- Recherche d'offres d'emploi par mot-clé et type de handicap
- Espace entreprise : inscription, connexion, publication et gestion des offres, messages reçus
- Page contact et assistance (messages reçus uniquement par l'admin)
- Mode nuit

## Technologies

- PHP 7.4+ (PDO MySQL)
- MySQL / MariaDB
- HTML / CSS / JavaScript (vanilla)

## Installation

1. Importer `database.sql` dans phpMyAdmin (crée les tables et le compte admin).
2. Adapter les identifiants de connexion dans `config/database.php` :
   ```php
   const DB_HOST = 'localhost';
   const DB_NAME = 'capjob_help';
   const DB_USER = 'root';
   const DB_PASS = '';
   const APP_ENV = 'production'; // ou 'dev' en local
   ```
3. Placer le dossier sur le serveur (htdocs ou root de l'hébergement).

## Compte admin (support)

- Nom : Hachemmy
- Email : hachejoven@gmail.com
- Mot de passe : 123

> ⚠️ Le mot de passe par défaut doit être changé en production.
