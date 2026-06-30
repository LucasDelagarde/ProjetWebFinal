<?php

declare(strict_types=1);

/*
 * Initialisation commune de l'application.
 *
 * Toutes les pages publiques chargent ce fichier en premier. Il demarre la
 * session, charge la configuration et inclut les fichiers contenant la
 * connexion SQL, les fonctions utilitaires, les requetes et les actions.
 *
 * Le fichier config.php est prioritaire. Si config.php n'existe pas, le projet
 * utilise config.example.php afin de pouvoir demarrer plus facilement pendant
 * le developpement.
 */

if (PHP_SAPI === 'cli') {
    /*
     * En ligne de commande, le dossier de sessions PHP du systeme peut ne pas
     * etre accessible a l'utilisateur courant. On utilise donc /tmp pour les
     * tests CLI afin d'eviter les warnings sans impacter Apache.
     */
    session_save_path(sys_get_temp_dir());
}

// La session doit etre demarree avant d'utiliser $_SESSION dans les helpers.
session_start();

// En production, config.php doit exister. L'exemple sert seulement de secours.
$configPath = dirname(__DIR__) . '/config.php';
if (!is_file($configPath)) {
    $configPath = dirname(__DIR__) . '/config.example.php';
}

$config = require $configPath;

require __DIR__ . '/base_de_donnees.php';
require __DIR__ . '/fonctions.php';
require __DIR__ . '/requetes.php';
require __DIR__ . '/traitements.php';

date_default_timezone_set('Europe/Paris');
