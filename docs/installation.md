# Installation

## Paquets

```bash
sudo apt update
sudo apt install apache2 mariadb-server php php-mysql docker.io docker-compose
sudo systemctl enable --now apache2 mariadb docker
```

## Projet

```bash
sudo mkdir -p /var/www/projet-web
sudo cp -r /home/vboxuser/Documents/ProjetWeb/. /var/www/projet-web/
sudo cp /var/www/projet-web/config.example.php /var/www/projet-web/config.php
```

Modifier ensuite `config.php` si les acces MariaDB sont differents.

## Base de donnees

Creer l'utilisateur MariaDB :

```bash
sudo mysql
```

```sql
CREATE DATABASE IF NOT EXISTS projet_web
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'projet_web'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON projet_web.* TO 'projet_web'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Importer les tables :

```bash
mysql -u projet_web -pchange-me projet_web < /var/www/projet-web/database.sql
```

## Apache

Creer `/etc/apache2/sites-available/projet-web.conf` :

```apache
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
```

Faire ecouter Apache sur `8080`, car Traefik utilisera le port `80`.
Apache ne doit pas etre limite a `127.0.0.1`, sinon le conteneur Traefik ne peut
pas le joindre et renvoie `502 Bad Gateway` :

```bash
sudo tee /etc/apache2/ports.conf > /dev/null <<'EOF'
Listen 8080

<IfModule ssl_module>
    Listen 443
</IfModule>

<IfModule mod_gnutls.c>
    Listen 443
</IfModule>
EOF
```

Activer le site :

```bash
sudo a2ensite projet-web
sudo a2dissite 000-default
sudo systemctl reload apache2
```

Ajouter le nom local :

```bash
echo "127.0.0.1 projet-web.local" | sudo tee -a /etc/hosts
```

Donner les droits au dossier des sites eleves :

```bash
sudo chown -R www-data:www-data /var/www/projet-web/public/sites
sudo chmod -R 775 /var/www/projet-web/public/sites
```

## Administrateur

```bash
php /var/www/projet-web/scripts/creer_administrateur.php admin2 1234 "Admin 2"
```

## Traefik pour les sites eleves

Traefik ecoute sur le port `80`. Il envoie :

- `projet-web.local` vers Apache sur `8080` ;
- `<login-eleve>.projet-web.local` vers le conteneur Docker de l'eleve.

Demarrer Traefik :

```bash
cd /var/www/projet-web
sudo docker-compose up -d traefik
```

Apres creation d'une classe dans l'application, `docker-compose.students.yml`
est regenere automatiquement. Appliquer ensuite les conteneurs eleves :

```bash
php scripts/generer_compose_eleves.php projet-web.local
sudo docker-compose -f docker-compose.students.yml up -d --build
```

Le script cree une image `projet-web/eleve-<login>:latest` et un conteneur
`projetweb-<login>` par eleve. Les labels Traefik sont places sur les
conteneurs, car c'est ce que Traefik lit pour publier les routes.

Verifier :

```bash
sudo docker ps
sudo docker ps --format 'table {{.Names}}\t{{.Image}}' | grep projetweb-
curl -H "Host: projet-web.local" http://127.0.0.1
curl -H "Host: login-eleve.projet-web.local" http://127.0.0.1
```

Remplacer `login-eleve` par un vrai login du CSV.
