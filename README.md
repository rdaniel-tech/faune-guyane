# Faune de Guyane

Site de présentation des animaux de Guyane, avec comptes utilisateurs et espace d'administration.
Projet de Développement Web (L2 Informatique, Université de Guyane). PHP procédural (mysqli), MySQL/MariaDB, Bootstrap (CSS seulement).

## Installation

1. Cloner le dépôt dans le dossier web (`www` d'UwAmp, par exemple) et démarrer MySQL.
2. Ouvrir `install.php` dans le navigateur, ou lancer `php install.php` dans le dossier du projet.
   Le script se connecte en `root`, crée la base `faune`, l'utilisateur MySQL `faune`
   (droits sur cette base uniquement), puis les tables. Il peut être relancé sans danger.
   Le site s'installe **vide** : aucun animal, aucune observation (voir « Contenu installé » ci-dessous).
3. Mail automatique (SMTP) : copier `config_mail.example.php` vers `config_mail.php`
   et y mettre les identifiants SMTP (par exemple ceux d'un compte Mailtrap Sandbox).
   Ce fichier n'est pas versionné.
4. Ouvrir `index.php`.

Sans serveur web : `php -S localhost:8000` dans le dossier du projet.

Si le site n'est pas encore installé (ou si MySQL est arrêté), chaque page affiche une page d'aide
qui explique quoi faire, avec un lien vers `install.php`.

### Identifiants MySQL par défaut

| Rôle | Utilisateur | Mot de passe | Utilisé par |
|---|---|---|---|
| Compte du site | `faune` | `faune_mdp` | toutes les pages (`db.php`) |
| Administrateur MySQL | `root` | vide, puis `root` (essayés dans cet ordre) | `install.php` pour créer la base et l'utilisateur ; `db.php` seulement pour diagnostiquer une erreur |

Le site lui-même ne tourne **jamais** avec `root`.

Pour les changer, modifier `config.php` puis relancer `install.php` :

- `DB_USER`, `DB_PASS`, `DB_NAME` : compte et base du site ;
- `DB_ROOT_USER`, `DB_ROOT_PASSWORDS` : compte administrateur MySQL et liste des mots de passe à essayer
  (par exemple `['mon_mdp_root']`).

`install.php` ne modifie jamais un utilisateur qui existe déjà. Si `faune` existe avec un autre mot de passe,
il le signale : mettre ce mot de passe dans `config.php`, ou le changer en `root` :

```sql
ALTER USER 'faune'@'localhost' IDENTIFIED BY 'nouveau_mdp';
```

Sans accès `root` (serveur partagé, par exemple), créer la base et l'utilisateur avec l'administrateur du serveur,
renseigner `config.php`, puis lancer `install.php` : il continue avec le compte du site.

En production : changer `faune_mdp`, ne pas laisser de compte `root` sans mot de passe, et supprimer
ou protéger `install.php` après l'installation.

### Contenu installé

`install.php` crée seulement :

- les tables ;
- les 5 milieux (Forêt, Mangrove, Rivière, Savane, Littoral) avec leur texte de présentation ;
- les 4 caractéristiques (Nocturne, Aquatique, Arboricole, Venimeux ou toxique) ;
- un compte administrateur de démonstration.

Aucun animal, aucune observation, aucun favori. Les animaux s'ajoutent depuis **Administration > Animaux**
(chaque page vide propose un lien « Ajouter un animal » à l'administrateur). Les 22 communes de la carte
et du carnet d'observations sont une liste fixe dans `outils.php`, pas une table.

### Compte administrateur de démonstration

| Pseudo | Mot de passe |
|---|---|
| `admin` | `Demo-Faune-2026` |

Ce mot de passe est fictif et public (il est écrit ici) : **le changer avant toute mise en ligne**,
par exemple en supprimant ce compte après avoir créé un autre administrateur.
`install.php` ne modifie jamais un compte `admin` qui existe déjà : sur une base installée avant cette version,
l'ancien mot de passe reste valable.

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
- `entete.php`, `pied.php`, `outils.php`, `db.php`, `config.php`, `connexion_mysql.php`, `envoyer_mail.php`, `install.php`
- `assets/css/` : Bootstrap et `style.css`.

## Sécurité

Requêtes préparées (pas d'injection SQL), mots de passe hachés (`password_hash`), échappement des sorties (`htmlspecialchars`).

## Carnet d'observations, classement du quiz et catégories

Les membres connectés partagent leurs observations (animal, commune, date) ; elles apparaissent sur la carte
après validation dans Administration > Observations. Les scores du quiz alimentent le classement.
La catégorie et les caractéristiques de chaque animal se choisissent dans son formulaire d'administration.

## Pages des milieux

Chaque milieu (forêt, mangrove, rivière, savane, littoral) a sa page `milieu.php?id=...` avec une présentation et la liste de ses animaux. Les textes sont installés par `install.php` (seulement s'ils sont vides : un texte déjà rédigé n'est jamais remplacé).

L'administrateur modifie ces textes dans `admin/milieux_textes.php`.

## Carte interactive

`carte.php` affiche une carte schématique de la Guyane (SVG dessiné à la main, un peu de JavaScript sans bibliothèque). Deux modes : les milieux (survol ou clic sur une zone pour lire sa présentation et voir ses animaux) et les communes (observations validées du carnet). Chaque fiche animal a aussi une mini-carte « Où vit-il ? ». Sans JavaScript, les zones restent des liens vers les pages des milieux.
