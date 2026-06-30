# Documentation detaillee du projet

Ce document recapitule le fonctionnement complet de ProjetWeb : objectif,
architecture, installation, roles, base de donnees, reverse proxy Traefik,
generation des conteneurs eleves et scenario de verification.

## 1. Objectif du projet

ProjetWeb est une application web prevue pour gerer les comptes de deploiement
des eleves dans un cours de developpement web.

Le besoin principal est le suivant :

- un administrateur cree des enseignants ;
- un administrateur cree des classes ;
- une classe genere automatiquement des comptes eleves, 20 par defaut ;
- un ou plusieurs enseignants peuvent etre responsables d'une classe ;
- un enseignant recupere un fichier CSV avec les logins et mots de passe de ses
  eleves ;
- chaque eleve dispose d'un espace de fichiers isole ;
- chaque eleve peut uploader son site ;
- l'enseignant peut voir si la page par defaut a ete modifiee ;
- les sites eleves peuvent etre exposes par Traefik avec un conteneur Docker
  dedie par eleve.

Le projet reste volontairement simple pour ressembler a un projet etudiant :
pas de framework, pas d'ORM, pas d'outil de build front-end. Le code est en PHP
procedural, avec MariaDB/MySQL pour les donnees.

## 2. Stack technique

La stack utilisee est :

- Ubuntu ou Debian ;
- Apache 2 pour servir l'application PHP principale ;
- PHP avec l'extension `php-mysql` ;
- MariaDB ou MySQL ;
- Docker ;
- Docker Compose ;
- Traefik comme reverse proxy ;
- HTML/CSS simple pour l'interface.

Architecture reseau retenue :

```text
Navigateur
   |
   | http://projet-web.local
   v
Traefik :80
   |
   | route projet-web.local
   v
Apache :8080
   |
   v
Application PHP

Navigateur
   |
   | http://login-eleve.projet-web.local
   v
Traefik :80
   |
   | route vers le conteneur de l'eleve
   v
Conteneur Docker eleve
   |
   v
public/sites/login-eleve
```

Traefik ecoute sur le port `80`. Apache ecoute sur le port `8080` pour eviter
un conflit de ports.

## 3. Structure des fichiers

```text
ProjetWeb/
  app/
    traitements.php                  traitements des formulaires
    initialisation.php                chargement commun du projet
    base_de_donnees.php                       connexion PDO a MariaDB
    fonctions.php                  fonctions utilitaires
    requetes.php                   fonctions SQL
    views/
      administrateur.php                  vue administrateur
      enseignant.php                vue enseignant
      eleve.php                vue eleve

  public/
    index.php                    point d'entree principal
    deconnexion.php                   deconnexion
    assets/styles.css            style de l'interface
    sites/                       dossiers des sites eleves

  scripts/
    creer_administrateur.php             creation d'un compte administrateur
    generer_compose_eleves.php generation des conteneurs Docker eleves

  docker/
    student-site/Dockerfile      image Apache/PHP pour un site eleve

  traefik/
    dynamic.yml                  route Traefik vers Apache

  docker-compose.yml             service Traefik
  database.sql                   schema SQL
  config.example.php             configuration exemple
  README.md                      presentation courte
  docs/installation.md           installation detaillee
  docs/scenario-tests.md         scenario de test
  docs/projet-detaille.md        ce document
```

## 4. Fonctionnement general

Toutes les categories d'utilisateurs passent par la meme page de connexion :

```text
public/index.php
```

L'utilisateur ne choisit pas son role. Le role est lu dans la base de donnees,
dans la colonne `users.role`.

Les roles possibles sont :

- `admin` ;
- `teacher` ;
- `student`.

Apres connexion :

- un administrateur charge `app/views/administrateur.php` ;
- un enseignant charge `app/views/enseignant.php` ;
- un eleve charge `app/views/eleve.php`.

Le fichier `public/index.php` reste court. Il fait surtout trois choses :

1. charge `app/initialisation.php` ;
2. appelle `handle_post()` pour traiter les formulaires ;
3. inclut la bonne vue selon le role connecte.

## 5. Base de donnees

Le schema SQL est dans :

```text
database.sql
```

### Table `users`

Contient tous les comptes de connexion :

- administrateurs ;
- enseignants ;
- eleves.

Colonnes principales :

- `id` : identifiant interne ;
- `login` : login unique ;
- `password_hash` : mot de passe hashe avec `password_hash()` ;
- `role` : `admin`, `teacher` ou `student` ;
- `full_name` : nom affiche.

Le fait de garder une table `users` commune simplifie l'authentification :
une seule fonction de connexion suffit.

### Table `classes`

Contient les classes creees par l'administrateur.

Colonnes principales :

- `id` ;
- `name` ;
- `account_count`.

### Table `teacher_classes`

Table de liaison entre enseignants et classes.

Elle permet :

- un enseignant responsable de plusieurs classes ;
- une classe suivie par plusieurs enseignants.

### Table `student_accounts`

Contient les informations specifiques aux eleves.

Colonnes principales :

- `user_id` : lien vers `users.id` ;
- `class_id` : classe de l'eleve ;
- `initial_password` : mot de passe initial pour le CSV ;
- `site_path` : chemin du dossier de site ;
- `default_page_hash` : hash de la page par defaut.

Cette table isole les donnees propres aux eleves. Les enseignants, eux, ne sont
pas dans `student_accounts`; ils sont relies aux classes uniquement par
`teacher_classes`.

## 6. Gestion des comptes

### Connexion

Code utilise :

- `public/index.php` ;
- `app/traitements.php`, fonction `login_action()` ;
- `app/requetes.php`, fonction `find_user_by_login()`.

Le mot de passe est verifie avec :

```php
password_verify($password, $user['password_hash'])
```

Apres une connexion reussie, l'identifiant utilisateur est stocke en session :

```php
$_SESSION['user_id'] = (int) $user['id'];
```

### Creation d'un administrateur

La creation d'un admin se fait en ligne de commande :

```bash
php /var/www/projet-web/scripts/creer_administrateur.php admin2 1234 "Admin 2"
```

Ce script appelle `create_user()` avec le role `admin`.

### Creation d'un enseignant

Depuis l'interface administrateur :

- login ;
- nom complet ;
- mot de passe initial, ou generation automatique si le champ est vide.

Code utilise :

- `app/views/administrateur.php` ;
- `app/traitements.php`, fonction `create_teacher_action()` ;
- `app/requetes.php`, fonction `create_user()`.

### Creation d'une classe

Depuis l'interface administrateur :

- nom de la classe ;
- nombre de comptes eleves, 20 par defaut ;
- enseignants responsables.

Code utilise :

- `app/traitements.php`, fonction `create_class_action()` ;
- `app/requetes.php`, fonction `create_class_with_students()` ;
- `app/requetes.php`, fonction `next_student_login()` ;
- `app/fonctions.php`, fonction `ensure_student_site()`.

Pour chaque eleve, le projet cree :

- une ligne dans `users` avec le role `student` ;
- une ligne dans `student_accounts` ;
- un dossier dans `public/sites/<login>` ;
- une page `index.html` par defaut.

## 7. Gestion des sites eleves

Chaque eleve possede son propre dossier :

```text
public/sites/<login-eleve>/
```

Lors de la creation du compte, une page par defaut est generee :

```text
public/sites/<login-eleve>/index.html
```

Le hash de cette page est stocke dans `student_accounts.default_page_hash`.

La fonction `deployment_status()` compare ensuite l'etat du dossier :

- si le dossier est vide : `Aucun deploiement` ;
- si seule la page par defaut est presente et non modifiee : `Page par defaut` ;
- sinon : `Modifie`.

Cela permet a l'enseignant de voir rapidement quels eleves ont commence leur
deploiement.

## 8. Upload par les eleves

Un eleve connecte peut envoyer plusieurs fichiers depuis sa page.

Code utilise :

- `app/views/eleve.php` ;
- `app/traitements.php`, fonction `upload_student_files_action()` ;
- `app/fonctions.php`, fonction `safe_upload_name()` ;
- `app/fonctions.php`, fonction `student_site_dir()`.

Le chemin de destination est calcule a partir du login de l'utilisateur connecte :

```php
$dir = student_site_dir($utilisateur['login']);
```

Un eleve ne choisit donc pas le dossier cible dans le formulaire. Cela limite
l'upload a son propre espace.

Les extensions autorisees sont dans `config.php` :

```php
'allowed_upload_extensions' => [
    'html', 'htm', 'css', 'js', 'json', 'txt', 'md',
    'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico',
    'php', 'inc', 'pdf',
],
```

Le projet accepte PHP pour rester coherent avec une stack LAMP de cours.

## 9. Export CSV

L'administrateur et les enseignants responsables peuvent exporter les
identifiants d'une classe.

Code utilise :

- `app/traitements.php`, fonction `export_credentials()` ;
- `app/requetes.php`, fonction `students_for_class()` ;
- `app/fonctions.php`, fonction `student_site_url()`.

Le CSV contient :

```text
classe, login, mot_de_passe, url_site
```

Pour un enseignant, l'export est autorise seulement s'il est responsable de la
classe :

```php
teacher_can_access_class((int) $user['id'], $classId)
```

## 10. Traefik et Docker

Traefik est le reverse proxy du projet.

Fichier principal :

```text
docker-compose.yml
```

Il lance le conteneur :

```text
projetweb-traefik
```

Traefik ecoute :

- `80` pour les sites ;
- `8081` pour le dashboard Traefik.

Le dashboard est donc accessible localement avec :

```text
http://localhost:8081
```

### Route vers l'application principale

Le fichier suivant configure la route de l'application :

```text
traefik/dynamic.yml
```

Il indique que :

```text
projet-web.local -> http://host.docker.internal:8080
```

Cela signifie que Traefik recoit la requete sur le port `80`, puis la transmet a
Apache sur le port `8080`.

### Generation des conteneurs eleves

Apres creation d'une classe, l'application regenere le compose des eleves.
La commande suivante peut aussi etre lancee manuellement :

```bash
cd /var/www/projet-web
php scripts/generer_compose_eleves.php projet-web.local
```

Le script lit tous les eleves en base avec :

```php
all_students()
```

Puis il genere :

```text
docker-compose.students.yml
```

Ce fichier n'est pas versionne, car il depend des comptes crees sur la VM.

Pour lancer les conteneurs eleves :

```bash
sudo docker-compose -f docker-compose.students.yml up -d --build
```

Chaque eleve obtient :

- une image `projet-web/eleve-<login>:latest` ;
- un conteneur `projetweb-<login>` ;
- une route Traefik `http://<login>.projet-web.local` ;
- un montage Docker en lecture seule vers `public/sites/<login>`.
- des labels de conteneur lus par Traefik ;
- des labels d'image `projetweb.image.*` pour identifier l'eleve et sa classe.

Le montage est en lecture seule dans le conteneur :

```text
./public/sites/<login>:/var/www/html:ro
```

L'eleve modifie son site via l'application PHP principale. Le conteneur sert
uniquement a publier le site.

## 11. Installation complete

### Installer les paquets

```bash
sudo apt update
sudo apt install -y apache2 mariadb-server php php-mysql docker.io docker-compose
sudo systemctl enable --now apache2 mariadb docker
```

### Copier le projet

```bash
sudo mkdir -p /var/www/projet-web
sudo cp -r /home/vboxuser/Documents/ProjetWeb/. /var/www/projet-web/
sudo cp /var/www/projet-web/config.example.php /var/www/projet-web/config.php
```

### Creer la base

```bash
sudo mysql
```

```sql
CREATE DATABASE IF NOT EXISTS projet_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'projet_web'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON projet_web.* TO 'projet_web'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

### Importer le schema

```bash
mysql -u projet_web -pchange-me projet_web < /var/www/projet-web/database.sql
```

### Configurer Apache sur 8080

```bash
sudo tee /etc/apache2/sites-available/projet-web.conf > /dev/null <<'EOF'
<VirtualHost *:8080>
    ServerName projet-web.local
    DocumentRoot /var/www/projet-web/public

    <Directory /var/www/projet-web/public>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/projet-web-error.log
    CustomLog ${APACHE_LOG_DIR}/projet-web-access.log combined
</VirtualHost>
EOF

sudo tee /etc/apache2/ports.conf > /dev/null <<'EOF'
Listen 8080

<IfModule ssl_module>
    Listen 443
</IfModule>

<IfModule mod_gnutls.c>
    Listen 443
</IfModule>
EOF
sudo a2ensite projet-web
sudo a2dissite 000-default
sudo systemctl reload apache2
```

### Ajouter le nom local

Sur la VM :

```bash
echo "127.0.0.1 projet-web.local" | sudo tee -a /etc/hosts
```

Pour tester depuis une autre machine du reseau, ajouter dans le fichier `hosts`
de cette machine :

```text
IP_DE_LA_VM projet-web.local
IP_DE_LA_VM login-eleve.projet-web.local
```

Pour plusieurs eleves, il faut soit ajouter les noms un par un, soit utiliser
un DNS local capable de gerer `*.projet-web.local`.

### Donner les droits au dossier des sites

```bash
sudo chown -R www-data:www-data /var/www/projet-web/public/sites
sudo chmod -R 775 /var/www/projet-web/public/sites
```

### Creer l'administrateur

```bash
php /var/www/projet-web/scripts/creer_administrateur.php admin2 1234 "Admin 2"
```

Identifiants :

```text
login: admin2
mot de passe: 1234
```

### Lancer Traefik

```bash
cd /var/www/projet-web
sudo docker-compose up -d traefik
```

### Tester l'application

```bash
curl -H "Host: projet-web.local" http://127.0.0.1
```

Puis ouvrir :

```text
http://projet-web.local
```

## 12. Commandes utiles

Verifier les services :

```bash
systemctl is-active apache2 mariadb docker
```

Voir les ports ouverts :

```bash
ss -ltnp
```

Voir seulement les ports du projet :

```bash
ss -ltnp | grep -E ':80|:8080|:8081|:3306'
```

Verifier les conteneurs :

```bash
sudo docker ps
```

Verifier les images eleves :

```bash
sudo docker images | grep projet-web/eleve
```

Verifier la syntaxe PHP :

```bash
find /var/www/projet-web -name '*.php' -exec php -l {} \;
```

Verifier les tables :

```bash
mysql -u projet_web -pchange-me -e "SHOW TABLES;" projet_web
```

Voir les logs Apache :

```bash
sudo tail -f /var/log/apache2/projet-web-error.log
```

Voir les logs Traefik :

```bash
sudo docker logs -f projetweb-traefik
```

Arreter les conteneurs eleves :

```bash
cd /var/www/projet-web
sudo docker-compose -f docker-compose.students.yml down
```

Arreter Traefik :

```bash
cd /var/www/projet-web
sudo docker-compose down
```

## 13. Scenario de test complet

### Etape 1 : verifier les services

```bash
systemctl is-active apache2 mariadb docker
find /var/www/projet-web -name '*.php' -exec php -l {} \;
```

Resultat attendu :

- les services sont actifs ;
- aucun fichier PHP ne remonte d'erreur.

### Etape 2 : connexion administrateur

Ouvrir :

```text
http://projet-web.local
```

Se connecter avec :

```text
admin2 / 1234
```

Resultat attendu :

- le tableau de bord administrateur apparait ;
- les formulaires de creation enseignant/classe sont visibles.

### Etape 3 : creer un enseignant

Creer :

```text
login: prof.test
nom: Professeur Test
mot de passe: test1234
```

Resultat attendu :

- l'enseignant apparait dans le tableau.

### Etape 4 : creer une classe

Creer :

```text
classe: TEST-WEB
nombre de comptes: 3
responsable: Professeur Test
```

Resultat attendu :

- 3 comptes eleves sont crees ;
- 3 dossiers apparaissent dans `public/sites/` ;
- chaque eleve est en statut `Page par defaut`.

### Etape 5 : exporter les identifiants

Cliquer sur le bouton CSV de la classe.

Resultat attendu :

- le fichier contient les logins ;
- le fichier contient les mots de passe initiaux ;
- le fichier contient les URLs des sites.

### Etape 6 : tester l'enseignant

Se connecter avec :

```text
prof.test / test1234
```

Resultat attendu :

- l'enseignant voit uniquement sa classe ;
- il peut telecharger le CSV ;
- il voit le statut de deploiement des eleves.

### Etape 7 : tester un eleve

Se connecter avec un login du CSV.

Uploader un fichier :

```text
index.html
```

Resultat attendu :

- le fichier remplace la page d'accueil ;
- le statut passe a `Modifie`.

### Etape 8 : generer les conteneurs eleves

```bash
cd /var/www/projet-web
sudo docker-compose up -d traefik
php scripts/generer_compose_eleves.php projet-web.local
sudo docker-compose -f docker-compose.students.yml up -d --build
```

Resultat attendu :

- Traefik tourne ;
- un conteneur existe pour chaque eleve ;
- une image existe pour chaque eleve.

Verifier :

```bash
sudo docker ps
sudo docker images | grep projet-web/eleve
sudo docker inspect projetweb-test-web-01 --format '{{json .Config.Labels}}'
```

### Etape 9 : tester une URL eleve

Avec un login reel du CSV :

```bash
curl -H "Host: test-web-01.projet-web.local" http://127.0.0.1
```

Resultat attendu :

- le HTML du site eleve est retourne.

### Etape 10 : tester la suppression

Depuis l'admin :

1. supprimer les comptes eleves de la classe ;
2. supprimer la classe ;
3. supprimer l'enseignant.

Resultat attendu :

- les comptes disparaissent ;
- les dossiers eleves sont supprimes ;
- l'enseignant disparait de la liste.

Apres suppression, regenerer les conteneurs eleves :

```bash
cd /var/www/projet-web
php scripts/generer_compose_eleves.php projet-web.local
sudo docker-compose -f docker-compose.students.yml up -d --build --remove-orphans
```

## 14. Points de coherence verifies

### Syntaxe PHP

Tous les fichiers PHP ont ete verifies avec :

```bash
find . -name '*.php' -exec php -l {} \;
```

Aucune erreur de syntaxe n'a ete detectee.

### Documentation

Les references obsoletes a l'ancien reverse proxy et aux anciennes fonctions
retirees ont ete supprimees.

### Ports

La configuration evite maintenant le conflit suivant :

```text
Apache :80
Traefik :80
```

La configuration correcte est :

```text
Traefik :80
Apache :8080
Dashboard Traefik :8081
MariaDB :3306
```

### Conteneurs eleves

Le projet contient bien une mecanique Traefik/Docker :

- Traefik dans `docker-compose.yml` ;
- image eleve dans `docker/student-site/Dockerfile` ;
- generation dynamique dans `scripts/generer_compose_eleves.php` ;
- route par eleve via labels Traefik.

## 15. Limites connues

Le projet est volontairement simple. Les limites principales sont :

- pas d'interface graphique pour regenerer les conteneurs Docker ;
- pas de wildcard DNS automatique pour `*.projet-web.local` ;
- pas de quotas disque par eleve ;
- pas de SFTP/FileZilla configure directement dans le code ;
- pas de systeme avance de renouvellement de mot de passe ;
- pas de journalisation detaillee des actions administrateur.

Ces choix gardent le projet lisible et presentable comme un projet etudiant,
tout en couvrant les demandes principales du sujet.

## 16. Avis sur l'architecture

L'architecture est coherente pour un projet pedagogique :

- la partie LAMP gere l'administration et les uploads ;
- la base MariaDB separe les roles et les informations specifiques ;
- les dossiers eleves isolent les fichiers par login ;
- Traefik publie les sites eleves avec un nom de domaine par eleve ;
- Docker permet de presenter chaque site eleve comme un hebergement separe.

Le point le plus important etait d'eviter le conflit entre Apache et Traefik sur
le port `80`. La configuration actuelle corrige ce probleme en mettant Apache
sur `8080` et Traefik en frontal sur `80`.
