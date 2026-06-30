<?php

declare(strict_types=1);

/*
 * Genere docker-compose.students.yml a partir des comptes eleves en base.
 *
 * Chaque eleve obtient une image et un conteneur Docker dedies. Les images sont
 * construites avec le meme Dockerfile simple, puis chaque conteneur monte
 * uniquement son propre dossier public/sites/<login>. Traefik publie ensuite
 * chaque site sur http://<login>.<domaine>.
 */

require __DIR__ . '/../app/initialisation.php';

if (PHP_SAPI !== 'cli') {
    exit("Ce script doit etre lance en ligne de commande.\n");
}

$domaine = $argv[1] ?? ($config['docker']['student_domain'] ?? 'projet-web.local');
$sortie = dirname(__DIR__) . '/docker-compose.students.yml';
$nombreEleves = generer_compose_eleves($domaine, $sortie);

echo 'Fichier genere : ' . $sortie . "\n";
echo $nombreEleves . " conteneur(s) eleve(s) decrit(s).\n";
echo 'Domaine utilise : *.' . $domaine . "\n";
