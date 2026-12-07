# Faune de Guyane

Site de présentation des animaux de Guyane, avec comptes utilisateurs et espace d'administration.
Projet de Développement Web (L2 Informatique, Université de Guyane). PHP procédural (mysqli), MySQL/MariaDB, Bootstrap (CSS seulement).

## Installation

1. Cloner le dépôt dans le dossier web (`www` d'UwAmp, par exemple).
2. Créer la base et l'utilisateur MySQL (en `root`) :
   ```sql
   CREATE DATABASE faune CHARACTER SET utf8mb4;
   CREATE USER 'faune'@'localhost' IDENTIFIED BY 'faune_mdp';
   GRANT ALL PRIVILEGES ON faune.* TO 'faune'@'localhost';
   ```
   Si besoin, adapter les identifiants dans `config.php`.
3. Créer les tables : ouvrir `install.php` dans le navigateur, ou lancer `php install.php`.
   Le compte `admin` est créé avec un mot de passe aléatoire, affiché **une seule fois**.
4. Mail automatique (SMTP) : copier `config_mail.example.php` vers `config_mail.php`
   et y mettre les identifiants SMTP (par exemple ceux d'un compte Mailtrap Sandbox).
   Ce fichier n'est pas versionné.
5. Ouvrir `index.php`.

Sans serveur web : `php -S localhost:8000` dans le dossier du projet.

## Fonctionnalités

- Gestion des données MySQL : ajout, modification, suppression (animaux et milieux).
- Création et suppression de compte.
- Cookie utile : thème clair/sombre (ajout, modification, suppression).
- Relation many-to-many : table `animal_milieu` (un animal vit dans plusieurs milieux).
- Page d'accueil avec filtre par milieu.
- Administration protégée (réservée aux comptes administrateurs).
- Mail de bienvenue envoyé en SMTP à l'inscription.

## Arborescence

- `index.php` : page d'accueil. `vues/accueil.php` : son affichage.
- `inscription.php`, `connexion.php`, `deconnexion.php`, `supprimer_compte.php`, `preferences.php`
- `admin/` : espace d'administration.
- `entete.php`, `pied.php`, `outils.php`, `db.php`, `config.php`, `envoyer_mail.php`, `install.php`
- `assets/css/` : Bootstrap et `style.css`.

## Sécurité

Requêtes préparées (pas d'injection SQL), mots de passe hachés (`password_hash`), échappement des sorties (`htmlspecialchars`).
