<?php

declare(strict_types=1);

/*
 * Acces a la base de donnees.
 *
 * Ce fichier contient uniquement la fonction db(). Elle ouvre une connexion PDO
 * vers MariaDB/MySQL a partir de la configuration et reutilise cette connexion
 * pendant toute la requete.
 *
 * PDO est utilise avec les erreurs en exceptions. Cela rend les problemes SQL
 * plus visibles pendant le developpement et evite de continuer silencieusement
 * avec une requete echouee.
 */

// Role : ouvre et reutilise une connexion PDO. Entree : configuration globale. Sortie : instance PDO.
function db(): PDO
{
    static $pdo = null;
    global $config;

    if ($pdo instanceof PDO) {
        /*
         * Si la connexion existe deja, on la reutilise. Cela evite de creer
         * plusieurs connexions MariaDB pendant le rendu d'une meme page.
         */
        return $pdo;
    }

    $db = $config['db'];
    /*
     * Le DSN indique a PDO quel driver utiliser, sur quel serveur se connecter,
     * quelle base ouvrir et quel encodage utiliser. utf8mb4 permet de stocker
     * correctement les accents et caracteres Unicode.
     */
    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        $db['host'],
        $db['name'],
        $db['charset'] ?? 'utf8mb4'
    );

    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        // Les erreurs SQL deviennent des exceptions PHP faciles a diagnostiquer.
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        // Les resultats sont retournes sous forme de tableaux associatifs.
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        // Les vraies requetes preparees MariaDB sont utilisees.
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
