<?php

declare(strict_types=1);

/*
 * Cree un compte administrateur depuis la ligne de commande.
 *
 * Usage :
 * php scripts/creer_administrateur.php admin Admin2026 "Administrateur"
 */

if (PHP_SAPI !== 'cli') {
    exit("Ce script doit etre lance en ligne de commande.\n");
}

require dirname(__DIR__) . '/app/initialisation.php';

$login = trim((string) ($argv[1] ?? ''));
$motDePasse = (string) ($argv[2] ?? '');
$nomComplet = trim((string) ($argv[3] ?? 'Administrateur'));

if ($login === '' || $motDePasse === '') {
    exit("Usage : php scripts/creer_administrateur.php <login> <mot_de_passe> [nom_complet]\n");
}

if (!preg_match('/^[A-Za-z0-9._-]{3,80}$/', $login)) {
    echo "Le login doit contenir entre 3 et 80 caracteres simples.\n";
    exit(1);
}

if (find_user_by_login($login)) {
    exit("Le compte existe deja : {$login}\n");
}

create_user($login, $motDePasse, 'admin', $nomComplet ?: $login);

echo "Administrateur cree : {$login}\n";
