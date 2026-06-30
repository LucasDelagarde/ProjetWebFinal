# ProjetWeb

ProjetWeb est une petite application LAMP pour gerer les comptes web des
eleves d'un cours. Le code reste volontairement simple : PHP procedural,
MariaDB, quelques vues HTML et un peu de CSS.

## Fonctionnalites

- Connexion unique pour admin, enseignant et eleve.
- Creation des enseignants par l'administrateur.
- Creation des classes avec 20 comptes eleves par defaut.
- Affectation d'un ou plusieurs enseignants a une classe.
- Export CSV des logins et mots de passe initiaux.
- Upload de fichiers par les eleves dans leur propre dossier.
- Suivi du statut du site eleve : page par defaut ou site modifie.
- Suppression des enseignants, classes et comptes eleves.
- Reverse proxy Traefik avec une image et un conteneur Docker par site eleve.

## Structure

```text
ProjetWeb/
  app/                         code PHP principal
  app/views/                   pages admin, enseignant, eleve
  public/                      racine web Apache
  public/assets/styles.css     style de l'interface
  public/sites/                dossiers des sites eleves
  scripts/creer_administrateur.php     creation d'un admin en CLI
  scripts/generer_compose_eleves.php
                               genere les conteneurs eleves
  docker-compose.yml           Traefik
  traefik/dynamic.yml          route projet-web.local vers Apache
  docker/student-site/         image Apache/PHP des sites eleves
  database.sql                 schema MariaDB
  config.example.php           configuration exemple
  docs/                        installation et scenario de test
```

## Installation rapide

```bash
sudo apt update
sudo apt install apache2 mariadb-server php php-mysql docker.io docker-compose
sudo systemctl enable --now apache2 mariadb docker
```

```bash
sudo mkdir -p /var/www/projet-web
sudo cp -r /home/vboxuser/Documents/ProjetWeb/. /var/www/projet-web/
sudo cp /var/www/projet-web/config.example.php /var/www/projet-web/config.php
```

Creer la base puis importer les tables :

```bash
sudo mysql
```

```sql
CREATE DATABASE projet_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'projet_web'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON projet_web.* TO 'projet_web'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

```bash
mysql -u projet_web -pchange-me projet_web < /var/www/projet-web/database.sql
php /var/www/projet-web/scripts/creer_administrateur.php admin2 1234 "Admin 2"
```

La configuration Apache detaillee est dans [docs/installation.md](docs/installation.md).

## Traefik et sites eleves

Traefik est configure dans `docker-compose.yml`. Quand une classe est creee,
l'application regenere `docker-compose.students.yml` avec un service par eleve.
Chaque service possede :

- une image dediee `projet-web/eleve-<login>:latest` ;
- un conteneur dedie `projetweb-<login>` ;
- des labels Traefik pour publier `http://<login>.projet-web.local` ;
- des labels pedagogiques `projetweb.login`, `projetweb.classe` et
  `projetweb.role`.

Le serveur web PHP ne lance pas Docker directement. Apres creation ou
suppression d'une classe, il faut appliquer le compose genere :

```bash
cd /var/www/projet-web
sudo docker-compose up -d traefik
php scripts/generer_compose_eleves.php projet-web.local
sudo docker-compose -f docker-compose.students.yml up -d --build
```

Dans cette configuration, Traefik ecoute sur le port `80`, Apache ecoute sur
`8080`, et le dashboard Traefik est disponible sur `http://localhost:8081`.

Chaque eleve obtient alors une image et un conteneur dedies, par exemple :

```text
http://test-web-01.projet-web.local
```

Pour voir les routes dans Traefik :

```bash
curl -s http://127.0.0.1:8081/api/http/routers
sudo docker ps --format 'table {{.Names}}\t{{.Image}}'
sudo docker image inspect projet-web/eleve-test-web-01:latest
```

Pour tester depuis la VM ou le reseau local, il faut que les noms
`*.projet-web.local` pointent vers l'adresse IP de la VM.

## Verification

```bash
find /var/www/projet-web -name '*.php' -exec php -l {} \;
systemctl is-active apache2 mariadb docker
sudo docker ps
```

Le scenario complet est dans [docs/scenario-tests.md](docs/scenario-tests.md).
La documentation detaillee est dans [docs/projet-detaille.md](docs/projet-detaille.md).
