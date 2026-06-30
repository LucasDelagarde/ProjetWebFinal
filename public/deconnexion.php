<?php

declare(strict_types=1);

/*
 * Page de deconnexion.
 *
 * Elle detruit la session PHP puis redirige vers la page de connexion.
 * Aucune requete SQL n'est necessaire : la connexion depend seulement de
 * l'identifiant utilisateur stocke en session.
 */

require dirname(__DIR__) . '/app/initialisation.php';

$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $parametres = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $parametres['path'],
        'domain' => $parametres['domain'],
        'secure' => (bool) $parametres['secure'],
        'httponly' => (bool) $parametres['httponly'],
        'samesite' => $parametres['samesite'] ?? 'Lax',
    ]);
}

session_destroy();
redirect('index.php');
