# Scenario de tests

Ce scenario verifie les demandes principales du sujet.

## 1. Demarrage

Commandes :

```bash
systemctl is-active apache2 mariadb docker
find /var/www/projet-web -name '*.php' -exec php -l {} \;
```

Resultat attendu :

- Apache, MariaDB et Docker sont actifs ;
- aucun fichier PHP ne contient d'erreur de syntaxe ;
- `http://projet-web.local` affiche le formulaire de connexion.
- Traefik peut publier l'application sur le port `80` pendant qu'Apache ecoute sur `8080`.

Code utilise :

- `public/index.php` affiche la page ;
- `app/initialisation.php` charge la configuration ;
- `app/base_de_donnees.php` ouvre la connexion MariaDB.

## 2. Connexion administrateur

1. Ouvrir `http://projet-web.local`.
2. Se connecter avec `admin2` / `1234`.

Resultat attendu :

- le tableau de bord administrateur apparait ;
- les formulaires enseignants/classes sont visibles.

Code utilise :

- `app/traitements.php`, fonction `login_action()` ;
- `app/requetes.php`, fonction `find_user_by_login()` ;
- `app/views/administrateur.php`.

## 3. Creation d'un enseignant

1. Creer `prof.test`.
2. Nom : `Professeur Test`.
3. Mot de passe : `test1234`.

Resultat attendu :

- le compte apparait dans la liste des enseignants.

Code utilise :

- `app/views/administrateur.php`, formulaire enseignant ;
- `app/traitements.php`, fonction `create_teacher_action()` ;
- `app/requetes.php`, fonction `create_user()`.

## 4. Creation d'une classe

1. Creer la classe `TEST-WEB`.
2. Mettre `3` comptes eleves.
3. Cocher `Professeur Test`.

Resultat attendu :

- 3 comptes eleves sont crees ;
- 3 dossiers existent dans `public/sites/` ;
- les statuts sont `Page par defaut`.

Code utilise :

- `app/traitements.php`, fonction `create_class_action()` ;
- `app/requetes.php`, fonctions `create_class_with_students()` et `next_student_login()` ;
- `app/fonctions.php`, fonction `ensure_student_site()`.

## 5. Export CSV

1. Cliquer sur le bouton CSV de la classe.
2. Ouvrir le fichier telecharge.

Resultat attendu :

- le fichier contient `classe`, `login`, `mot_de_passe`, `url_site` ;
- les 3 eleves de `TEST-WEB` sont presents.

Code utilise :

- `app/traitements.php`, fonction `export_credentials()` ;
- `app/requetes.php`, fonction `students_for_class()`.

## 6. Connexion enseignant

1. Se deconnecter.
2. Se connecter avec `prof.test` / `test1234`.

Resultat attendu :

- l'enseignant voit uniquement ses classes ;
- il peut exporter le CSV ;
- il voit le statut de chaque site eleve.

Code utilise :

- `app/views/enseignant.php` ;
- `app/requetes.php`, fonctions `teacher_class_ids()` et `students_for_class()` ;
- `app/fonctions.php`, fonction `deployment_status()`.

## 7. Connexion eleve et upload

1. Se connecter avec un login eleve du CSV.
2. Envoyer un fichier `index.html`.
3. Ouvrir l'URL du site eleve.

Resultat attendu :

- le fichier est copie dans le dossier de l'eleve ;
- le site affiche la page envoyee ;
- le statut passe a `Modifie` dans la vue enseignant.

Code utilise :

- `app/views/eleve.php` ;
- `app/traitements.php`, fonction `upload_student_files_action()` ;
- `app/fonctions.php`, fonctions `safe_upload_name()`, `student_site_dir()` et `deployment_status()`.

## 8. Isolation des comptes

1. Se connecter avec un premier eleve.
2. Uploader `index.html`.
3. Se connecter avec un deuxieme eleve.
4. Verifier que le deuxieme eleve ne voit pas les fichiers du premier.

Resultat attendu :

- chaque eleve ecrit uniquement dans `public/sites/<son-login>` ;
- aucun eleve ne peut acceder a la page de gestion d'un autre compte.

Code utilise :

- `student_by_user_id()` retrouve le compte depuis la session ;
- `student_site_dir($utilisateur['login'])` limite l'upload au login connecte.

## 9. Traefik et conteneurs eleves

Apres creation de la classe :

```bash
cd /var/www/projet-web
sudo docker-compose up -d traefik
php scripts/generer_compose_eleves.php projet-web.local
sudo docker-compose -f docker-compose.students.yml up -d --build
sudo docker ps
```

Resultat attendu :

- le conteneur `projetweb-traefik` tourne ;
- une image `projet-web/eleve-<login>:latest` existe pour chaque eleve ;
- un conteneur `projetweb-<login>` existe pour chaque eleve ;
- chaque conteneur contient les labels `traefik.enable=true`,
  `projetweb.role=eleve`, `projetweb.login=<login>` et
  `projetweb.classe=<classe>` ;
- `curl -H "Host: projet-web.local" http://127.0.0.1` renvoie l'application ;
- `curl -H "Host: <login>.projet-web.local" http://127.0.0.1` renvoie le site de cet eleve.

Commandes de verification detaillees :

```bash
sudo docker ps --format 'table {{.Names}}\t{{.Image}}' | grep projetweb-
sudo docker inspect projetweb-test-web-01 --format '{{json .Config.Labels}}'
sudo docker image inspect projet-web/eleve-test-web-01:latest --format '{{json .Config.Labels}}'
curl -s http://127.0.0.1:8081/api/http/routers | grep test-web-01
curl -H "Host: test-web-01.projet-web.local" http://127.0.0.1
```

Code utilise :

- `docker-compose.yml` lance Traefik ;
- `traefik/dynamic.yml` route `projet-web.local` vers Apache ;
- `docker/student-site/Dockerfile` definit l'image Apache/PHP eleve ;
- `scripts/generer_compose_eleves.php` genere un service Docker par eleve ;
- `app/fonctions.php`, fonction `generer_compose_eleves()`, ajoute les images,
  labels et routes Traefik ;
- `app/requetes.php`, fonction `all_students()`.

## 10. Suppression

1. Revenir en administrateur.
2. Supprimer les comptes eleves de `TEST-WEB`.
3. Supprimer la classe.
4. Supprimer `prof.test`.

Resultat attendu :

- les comptes eleves disparaissent ;
- les dossiers eleves sont supprimes ;
- la classe et l'enseignant n'apparaissent plus.

Code utilise :

- `app/traitements.php`, actions `delete_class_students`, `delete_class`, `delete_teacher` ;
- `app/requetes.php`, fonctions `delete_class_students()`, `delete_class()`, `delete_teacher()` ;
- `app/fonctions.php`, fonction `remove_directory()`.
