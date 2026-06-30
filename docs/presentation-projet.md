# Presentation du projet ProjetWeb

## 1. Objectif

ProjetWeb est une application LAMP permettant de gerer les comptes web des
eleves dans un cours de developpement web.

Le projet permet :

- a un administrateur de creer des enseignants et des classes ;
- de generer automatiquement des comptes eleves pour chaque classe ;
- d'associer un ou plusieurs enseignants a une classe ;
- aux enseignants de recuperer les identifiants des eleves en CSV ;
- aux eleves d'uploader les fichiers de leur site ;
- de verifier si un eleve a modifie la page par defaut ;
- de publier les sites eleves avec Traefik et Docker.

L'objectif est de fournir une solution simple, lisible et proche d'un projet
etudiant. Le code reste donc volontairement sans framework.

## 2. Stack technique

Le projet utilise une stack LAMP classique :

- Linux Debian/Ubuntu ;
- Apache 2 pour servir l'application PHP ;
- PHP pour la logique applicative ;
- MariaDB/MySQL pour stocker les comptes, classes et affectations ;
- Traefik comme reverse proxy ;
- Docker pour publier les sites eleves dans des conteneurs separes ;
- HTML/CSS pour l'interface.

Cette stack a ete choisie car elle correspond au besoin du sujet : heberger des
sites web simples avec PHP et une base de donnees relationnelle.

## 3. Fonctionnement general

Tous les utilisateurs arrivent sur la meme page :

```text
public/index.php
```

Ils se connectent avec un login et un mot de passe. Le role n'est pas demande
dans le formulaire, car il est stocke en base dans la table `users`.

Trois roles existent :

- `admin` : gere le projet ;
- `teacher` : suit ses classes ;
- `student` : depose les fichiers de son site.

Apres connexion, l'application charge la vue correspondant au role :

- administrateur : `app/views/administrateur.php` ;
- enseignant : `app/views/enseignant.php` ;
- eleve : `app/views/eleve.php`.

## 4. Structure du projet

```text
ProjetWeb/
  app/
    initialisation.php
    base_de_donnees.php
    fonctions.php
    requetes.php
    traitements.php
    views/
      administrateur.php
      enseignant.php
      eleve.php

  public/
    index.php
    deconnexion.php
    assets/styles.css
    sites/

  scripts/
    creer_administrateur.php
    generer_compose_eleves.php

  docker/
    student-site/Dockerfile

  traefik/
    dynamic.yml

  database.sql
  config.example.php
  docker-compose.yml
  README.md
  docs/
```

## 5. Role des fichiers principaux

### `public/index.php`

C'est le point d'entree principal de l'application.

Il :

- charge l'initialisation du projet ;
- affiche le formulaire de connexion si personne n'est connecte ;
- traite les exports CSV ;
- appelle les traitements des formulaires ;
- affiche la bonne vue selon le role de l'utilisateur.

Il a ete place dans `public/` car ce dossier est la racine web Apache. Les
fichiers internes du projet restent dans `app/` et ne sont pas directement
exposes.

### `public/deconnexion.php`

Ce fichier detruit la session PHP et redirige vers la page de connexion.

Il est separe de `index.php` pour garder une action simple et claire.

### `public/assets/styles.css`

Ce fichier contient le style de l'application.

Il gere :

- l'en-tete ;
- les formulaires ;
- les tableaux ;
- les boutons ;
- les badges de statut ;
- la mise en page responsive.

### `public/sites/`

Ce dossier contient les sites des eleves.

Chaque eleve possede un sous-dossier :

```text
public/sites/<login-eleve>/
```

Quand un compte eleve est cree, l'application genere une page par defaut dans
ce dossier.

## 6. Dossier `app/`

Le dossier `app/` contient le code PHP interne.

### `app/initialisation.php`

Ce fichier est charge au debut de chaque page.

Il :

- demarre la session PHP ;
- charge `config.php` ou `config.example.php` ;
- inclut les fichiers PHP necessaires ;
- configure le fuseau horaire.

Il centralise le demarrage du projet pour eviter de repeter le meme code dans
chaque page.

### `app/base_de_donnees.php`

Ce fichier contient la fonction `db()`.

Cette fonction :

- lit les identifiants MariaDB depuis la configuration ;
- cree une connexion PDO ;
- reutilise la meme connexion pendant la requete ;
- active les erreurs SQL sous forme d'exceptions.

PDO est utilise car c'est l'outil PHP standard pour se connecter proprement a
MariaDB/MySQL.

### `app/fonctions.php`

Ce fichier contient les fonctions utilitaires.

Exemples :

- echappement HTML avec `e()` ;
- redirection avec `redirect()` ;
- messages temporaires avec `flash()` ;
- protection CSRF ;
- verification des roles ;
- creation des dossiers eleves ;
- detection du statut de deploiement ;
- rendu de l'en-tete et du pied de page.

Ce fichier evite de repeter les memes petits traitements dans les vues.

### `app/requetes.php`

Ce fichier contient les fonctions qui dialoguent avec la base de donnees.

Il regroupe :

- la recherche d'un utilisateur ;
- la creation d'un compte ;
- la liste des enseignants ;
- la liste des classes ;
- la creation d'une classe avec ses eleves ;
- l'affectation des enseignants ;
- la suppression des classes et comptes.

Les vues n'executent donc pas directement de SQL. Elles appellent ces fonctions,
ce qui rend le code plus simple a lire.

### `app/traitements.php`

Ce fichier traite les formulaires.

Chaque formulaire envoie un champ cache :

```html
<input type="hidden" name="action" value="...">
```

La fonction `handle_post()` lit cette action et appelle le bon traitement :

- connexion ;
- creation d'un enseignant ;
- creation d'une classe ;
- modification des responsables ;
- upload de fichiers eleves ;
- suppression.

Ce fichier separe la logique de traitement du HTML.

## 7. Les vues

### `app/views/administrateur.php`

Cette vue affiche l'interface administrateur.

Elle permet :

- de creer une classe ;
- de choisir le nombre de comptes eleves ;
- d'affecter des enseignants responsables ;
- de creer des enseignants ;
- de voir les classes ;
- de voir les statuts des sites eleves ;
- d'exporter les identifiants en CSV ;
- de supprimer des comptes ou des classes.

### `app/views/enseignant.php`

Cette vue affiche uniquement les classes de l'enseignant connecte.

Elle permet :

- de consulter les logins des eleves ;
- de voir les mots de passe initiaux ;
- d'exporter le CSV ;
- de verifier si les eleves ont modifie leur page.

L'enseignant ne peut pas creer ou supprimer des comptes.

### `app/views/eleve.php`

Cette vue affiche l'espace personnel de l'eleve.

Elle permet :

- d'ouvrir son site ;
- de voir le statut de deploiement ;
- d'envoyer des fichiers.

L'eleve ne choisit pas le dossier cible. L'application utilise son login pour
deposer les fichiers dans son propre dossier.

## 8. Base de donnees

Le schema SQL est dans :

```text
database.sql
```

Il contient quatre tables.

### `users`

Contient tous les comptes :

- administrateurs ;
- enseignants ;
- eleves.

Le champ `role` determine le type d'utilisateur.

### `classes`

Contient les classes creees par l'administrateur.

### `teacher_classes`

Fait le lien entre enseignants et classes.

Cette table permet :

- plusieurs enseignants pour une classe ;
- plusieurs classes pour un enseignant.

### `student_accounts`

Contient les informations propres aux eleves :

- classe de l'eleve ;
- mot de passe initial ;
- chemin de son site ;
- hash de la page par defaut.

Le hash permet de savoir si la page par defaut a ete modifiee.

## 9. Creation d'une classe

Quand l'administrateur cree une classe :

1. une ligne est ajoutee dans `classes` ;
2. les enseignants responsables sont ajoutes dans `teacher_classes` ;
3. les comptes eleves sont crees dans `users` ;
4. les informations eleves sont ajoutees dans `student_accounts` ;
5. un dossier est cree dans `public/sites/` pour chaque eleve ;
6. une page `index.html` par defaut est generee.

Cette logique se trouve principalement dans :

```text
app/traitements.php
app/requetes.php
app/fonctions.php
```

## 10. Upload d'un site eleve

Quand un eleve envoie des fichiers :

1. l'application verifie que l'utilisateur connecte est bien un eleve ;
2. elle recupere son login ;
3. elle calcule son dossier dans `public/sites/<login>` ;
4. elle nettoie les noms de fichiers ;
5. elle verifie les extensions autorisees ;
6. elle copie les fichiers dans le dossier de l'eleve.

Le dossier cible n'est jamais donne par l'utilisateur. Cela evite qu'un eleve
depose des fichiers dans le dossier d'un autre.

## 11. Export CSV

L'administrateur et les enseignants responsables peuvent exporter les
identifiants d'une classe.

Le CSV contient :

```text
classe, login, mot_de_passe, url_site
```

Cette fonction repond directement avec un fichier telechargeable.

## 12. Traefik et Docker

Le fichier :

```text
docker-compose.yml
```

lance Traefik.

Traefik sert de reverse proxy :

- il ecoute sur le port `80` ;
- il route `projet-web.local` vers Apache ;
- il route les sous-domaines eleves vers leurs conteneurs.

Le fichier :

```text
traefik/dynamic.yml
```

contient la route de l'application principale vers Apache.

Le script :

```text
scripts/generer_compose_eleves.php
```

lit les eleves en base et genere un fichier `docker-compose.students.yml`.

Ce fichier genere un service Docker par eleve. Chaque service possede une image
`projet-web/eleve-<login>:latest`, un conteneur `projetweb-<login>` et les
labels Traefik necessaires pour publier `http://<login>.projet-web.local`.
Chaque conteneur monte uniquement le dossier de son eleve :

```text
public/sites/<login>:/var/www/html:ro
```

Le montage est en lecture seule dans le conteneur. L'eleve modifie son site via
l'application PHP, puis Docker sert le resultat.

## 13. Scripts

### `scripts/creer_administrateur.php`

Ce script cree un administrateur en ligne de commande.

Exemple :

```bash
php scripts/creer_administrateur.php admin2 1234 "Admin 2"
```

Il est utile au premier demarrage, avant d'avoir un compte admin dans
l'application.

### `scripts/generer_compose_eleves.php`

Ce script genere la configuration Docker des sites eleves.

Exemple :

```bash
php scripts/generer_compose_eleves.php projet-web.local
```

Il doit etre relance apres creation ou suppression de comptes eleves.

## 14. Pourquoi cette organisation

L'organisation separe les responsabilites :

- `public/` contient seulement ce qui est accessible depuis le navigateur ;
- `app/` contient la logique PHP interne ;
- `app/views/` contient l'affichage ;
- `scripts/` contient les actions en ligne de commande ;
- `docs/` contient la documentation ;
- `docker/` et `traefik/` contiennent la publication des sites.

Cette separation rend le projet plus facile a comprendre, corriger et presenter.

## 15. Scenario rapide de test

1. Verifier PHP :

```bash
find /var/www/projet-web -name '*.php' -exec php -l {} \;
```

2. Verifier les services :

```bash
systemctl is-active apache2 mariadb docker
```

3. Verifier l'application :

```bash
curl -I -H "Host: projet-web.local" http://127.0.0.1
```

4. Se connecter :

```text
admin2 / 1234
```

5. Creer un enseignant.

6. Creer une classe avec 3 comptes eleves.

7. Exporter le CSV.

8. Se connecter avec un enseignant et verifier la classe.

9. Se connecter avec un eleve et uploader `index.html`.

10. Verifier le site eleve.

11. Generer les conteneurs eleves :

```bash
cd /var/www/projet-web
php scripts/generer_compose_eleves.php projet-web.local
sudo docker-compose -f docker-compose.students.yml up -d --build
```

12. Tester un site eleve via Traefik :

```bash
curl -H "Host: login-eleve.projet-web.local" http://127.0.0.1
```

13. Supprimer la classe et l'enseignant de test.

## 16. Conclusion

ProjetWeb fournit une base simple pour gerer des sites web eleves. La partie PHP
gere les comptes, les classes, les exports et les uploads. Apache sert
l'application principale. Traefik et Docker permettent ensuite de publier les
sites eleves de maniere separee.

Le projet reste volontairement accessible : il privilegie des fichiers courts,
des fonctions explicites et une structure facile a expliquer.
