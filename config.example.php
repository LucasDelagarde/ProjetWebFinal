<?php

/*
 * Configuration exemple de l'application.
 *
 * En production ou sur la VM, ce fichier doit etre copie en config.php.
 * Le fichier config.php permet de modifier les acces MariaDB, le chemin des
 * sites eleves, les extensions autorisees et la taille maximale des uploads
 * sans toucher au code PHP.
 *
 * Important :
 * - db.host/name/user/pass doivent correspondre a l'utilisateur MariaDB ;
 * - student_site_root doit pointer vers le dossier physique des sites eleves ;
 * - student_site_base_url est l'URL publique correspondant a ce dossier ;
 * - allowed_upload_extensions limite les types de fichiers envoyes par eleve.
 */

return [
    'db' => [
        'host' => 'localhost',
        'name' => 'projet_web',
        'user' => 'projet_web',
        'pass' => 'change-me',
        'charset' => 'utf8mb4',
    ],
    'app' => [
        'name' => 'Gestion des sites web',
        'base_url' => '',
        /*
         * Les sites eleves sont stockes dans public/sites. Chaque login
         * possede ensuite son propre sous-dossier.
         */
        'student_site_root' => __DIR__ . '/public/sites',
        'student_site_base_url' => '/sites',
        'max_upload_bytes' => 10 * 1024 * 1024,
        'allowed_upload_extensions' => [
            'html', 'htm', 'css', 'js', 'json', 'txt', 'md',
            'png', 'jpg', 'jpeg', 'gif', 'svg', 'webp', 'ico',
            'php', 'inc', 'pdf',
        ],
    ],
    'docker' => [
        /*
         * Domaine utilise par Traefik pour publier les sites eleves.
         * Exemple : eleve-01.projet-web.local
         */
        'student_domain' => 'projet-web.local',
        /*
         * false : les liens dans l'application utilisent /sites/login/,
         * ce qui fonctionne directement avec Apache.
         * true : les liens utilisent http://login.projet-web.local/,
         * ce qui necessite les conteneurs eleves Traefik/Docker actifs.
         */
        'use_student_subdomains' => false,
    ],
];
