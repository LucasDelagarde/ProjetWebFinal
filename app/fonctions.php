<?php

declare(strict_types=1);

/*
 * Fonctions communes utilisees dans tout le projet.
 * Le but est d'eviter de repeter le meme code dans les vues.
 */

// Role : securise une valeur avant affichage HTML. Entree : texte ou null. Sortie : texte echappe.
function e(?string $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Role : redirige le navigateur puis arrete le script. Entree : chemin cible. Sortie : aucune.
function redirect(string $chemin = 'index.php'): never
{
    header('Location: ' . $chemin);
    exit;
}

// Role : stocke un message temporaire en session. Entree : type et message. Sortie : aucune.
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

// Role : lit puis supprime les messages temporaires. Entree : aucune. Sortie : liste des messages.
function consume_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// Role : fournit le jeton CSRF de session. Entree : aucune. Sortie : jeton sous forme de chaine.
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Role : bloque les formulaires sans jeton CSRF valide. Entree : donnees POST. Sortie : aucune.
function require_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Jeton CSRF invalide.');
    }
}

// Role : retrouve l'utilisateur connecte depuis la session. Entree : session courante. Sortie : utilisateur ou null.
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return find_user_by_id((int) $_SESSION['user_id']);
}

// Role : impose une authentification avant de continuer. Entree : session courante. Sortie : utilisateur connecte.
function require_login(): array
{
    $utilisateur = current_user();
    if (!$utilisateur) {
        redirect('index.php');
    }
    return $utilisateur;
}

// Role : renvoie une erreur 403 et stoppe la page. Entree : aucune. Sortie : aucune.
function forbid(): never
{
    http_response_code(403);
    exit('Acces refuse.');
}

// Role : teste si l'utilisateur est administrateur. Entree : tableau utilisateur. Sortie : booleen.
function is_admin(array $utilisateur): bool
{
    return $utilisateur['role'] === 'admin';
}

// Role : teste si l'utilisateur est enseignant. Entree : tableau utilisateur. Sortie : booleen.
function is_teacher(array $utilisateur): bool
{
    return $utilisateur['role'] === 'teacher';
}

// Role : teste si l'utilisateur est eleve. Entree : tableau utilisateur. Sortie : booleen.
function is_student(array $utilisateur): bool
{
    return $utilisateur['role'] === 'student';
}

// Role : construit une URL d'application. Entree : chemin relatif ou URL absolue. Sortie : URL utilisable.
function app_url(string $chemin): string
{
    if (preg_match('/^https?:\/\//', $chemin)) {
        return $chemin;
    }

    global $config;
    $base = rtrim((string) ($config['app']['base_url'] ?? ''), '/');
    return $base . '/' . ltrim($chemin, '/');
}

// Role : construit l'URL publique du site d'un eleve. Entree : login eleve. Sortie : URL du site.
function student_site_url(string $login): string
{
    global $config;

    if (!empty($config['docker']['use_student_subdomains']) && !empty($config['docker']['student_domain'])) {
        return 'http://' . $login . '.' . $config['docker']['student_domain'] . '/';
    }

    return rtrim((string) $config['app']['student_site_base_url'], '/') . '/' . rawurlencode($login) . '/';
}

// Role : transforme un libelle en identifiant simple. Entree : texte libre. Sortie : slug ASCII.
function slugify(string $valeur): string
{
    $valeur = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $valeur) ?: $valeur;
    $valeur = strtolower($valeur);
    $valeur = preg_replace('/[^a-z0-9]+/', '-', $valeur) ?? '';
    return trim($valeur, '-') ?: 'classe';
}

// Role : genere un mot de passe initial lisible. Entree : longueur voulue. Sortie : mot de passe.
function random_password(int $longueur = 10): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $motDePasse = '';
    for ($i = 0; $i < $longueur; $i++) {
        $motDePasse .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $motDePasse;
}

// Role : cree le HTML de depart d'un site eleve. Entree : login et classe. Sortie : page HTML.
function default_student_page(string $login, string $nomClasse): string
{
    $login = e($login);
    $nomClasse = e($nomClasse);

    return <<<HTML
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Site de {$login}</title>
</head>
<body>
  <h1>Site de {$login}</h1>
  <p>Page par defaut pour la classe {$nomClasse}.</p>
  <p>Remplacez ce fichier par votre propre site.</p>
</body>
</html>
HTML;
}

// Role : calcule le dossier disque d'un site eleve. Entree : login eleve. Sortie : chemin absolu.
function student_site_dir(string $login): string
{
    global $config;
    return rtrim((string) $config['app']['student_site_root'], DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $login;
}

// Role : cree le dossier et la page par defaut si besoin. Entree : login et classe. Sortie : hash de la page.
function ensure_student_site(string $login, string $nomClasse): string
{
    $dossier = student_site_dir($login);
    if (!is_dir($dossier)) {
        mkdir($dossier, 0775, true);
    }

    $page = default_student_page($login, $nomClasse);
    $index = $dossier . DIRECTORY_SEPARATOR . 'index.html';
    if (!is_file($index)) {
        file_put_contents($index, $page);
    }

    return hash('sha256', $page);
}

// Role : compte les fichiers d'un dossier de site. Entree : chemin dossier. Sortie : nombre de fichiers.
function count_site_files(string $dossier): int
{
    if (!is_dir($dossier)) {
        return 0;
    }

    $nombre = 0;
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if ($file->isFile()) {
            $nombre++;
        }
    }
    return $nombre;
}

// Role : supprime recursivement un dossier de site. Entree : chemin dossier. Sortie : aucune.
function remove_directory(string $dossier): void
{
    if (!is_dir($dossier)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($dossier, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }

    rmdir($dossier);
}

// Role : determine si un eleve a modifie son site. Entree : compte eleve. Sortie : libelle et classe CSS.
function deployment_status(array $eleve): array
{
    $dossier = student_site_dir($eleve['login']);
    $index = $dossier . DIRECTORY_SEPARATOR . 'index.html';

    if (!is_dir($dossier) || count_site_files($dossier) === 0) {
        return ['label' => 'Aucun deploiement', 'class' => 'muted'];
    }

    if (count_site_files($dossier) === 1 && is_file($index) && hash_file('sha256', $index) === ($eleve['default_page_hash'] ?? '')) {
        return ['label' => 'Page par defaut', 'class' => 'warning'];
    }

    return ['label' => 'Modifie', 'class' => 'success'];
}

// Role : nettoie un nom de fichier envoye. Entree : nom original. Sortie : nom sans chemin dangereux.
function safe_upload_name(string $nom): string
{
    $nom = basename(str_replace('\\', '/', $nom));
    $nom = preg_replace('/[^A-Za-z0-9._-]/', '_', $nom) ?? '';
    return trim($nom, '._') ?: 'fichier';
}

// Role : affiche l'en-tete HTML commun. Entree : titre et utilisateur optionnel. Sortie : HTML envoye.
function render_header(string $titre, ?array $utilisateur): void
{
    global $config;
    $libellesRoles = ['admin' => 'Administrateur', 'teacher' => 'Enseignant', 'student' => 'Eleve'];
    ?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> - <?= e($config['app']['name']) ?></title>
  <link rel="stylesheet" href="assets/styles.css">
</head>
<body>
  <header class="topbar">
    <div class="top-strip">
      <span>Rouen</span>
      <span>Poitiers</span>
      <span>Plateforme pedagogique</span>
    </div>
    <div class="main-header">
      <a class="brand" href="index.php">
        <span class="brand-mark">E</span>
        <span class="brand-copy"><strong>ESIGELEC</strong><small>Gestion des sites web</small></span>
      </a>
      <?php if ($utilisateur): ?>
        <nav class="nav">
          <span><?= e($utilisateur['login']) ?> - <?= e($libellesRoles[$utilisateur['role']] ?? $utilisateur['role']) ?></span>
          <a class="nav-link" href="deconnexion.php">Deconnexion</a>
        </nav>
      <?php endif; ?>
    </div>
  </header>
  <main class="page">
    <?php foreach (consume_flash() as $message): ?>
      <div class="flash <?= e($message['type']) ?>"><?= e($message['message']) ?></div>
    <?php endforeach; ?>
<?php
}

// Role : ferme la structure HTML commune. Entree : aucune. Sortie : HTML envoye.
function render_footer(): void
{
    ?>
  </main>
</body>
</html>
<?php
}

// Role : protege une valeur pour l'ecrire dans YAML. Entree : chaine brute. Sortie : chaine entre guillemets.
function valeur_yaml(string $valeur): string
{
    return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $valeur) . '"';
}

// Role : transforme un texte en nom Docker simple. Entree : login ou libelle. Sortie : nom compatible Docker.
function nom_docker(string $valeur): string
{
    $valeur = strtolower($valeur);
    $valeur = preg_replace('/[^a-z0-9_-]+/', '-', $valeur) ?? '';
    return trim($valeur, '-') ?: 'eleve';
}

// Role : genere le compose Docker des sites eleves. Entree : domaine et fichier cible. Sortie : nombre d'eleves.
function generer_compose_eleves(string $domaine, string $sortie): int
{
    $eleves = all_students();
    $yaml = [];

    if (!$eleves) {
        $yaml[] = 'services: {}';
    } else {
        $yaml[] = 'services:';

        foreach ($eleves as $eleve) {
            $login = (string) $eleve['login'];
            $classe = (string) $eleve['class_name'];
            $service = 'eleve_' . str_replace('-', '_', nom_docker($login));
            $conteneur = 'projetweb-' . nom_docker($login);
            $image = 'projet-web/eleve-' . nom_docker($login) . ':latest';
            $hote = $login . '.' . $domaine;
            $cheminSite = './public/sites/' . $login;

            $yaml[] = '  ' . $service . ':';
            $yaml[] = '    image: ' . valeur_yaml($image);
            $yaml[] = '    build:';
            $yaml[] = '      context: ./docker/student-site';
            $yaml[] = '      labels:';
            $yaml[] = '        - ' . valeur_yaml('projetweb.image.role=eleve');
            $yaml[] = '        - ' . valeur_yaml('projetweb.image.login=' . $login);
            $yaml[] = '        - ' . valeur_yaml('projetweb.image.classe=' . $classe);
            $yaml[] = '    container_name: ' . valeur_yaml($conteneur);
            $yaml[] = '    restart: unless-stopped';
            $yaml[] = '    volumes:';
            $yaml[] = '      - ' . valeur_yaml($cheminSite . ':/var/www/html:ro');
            $yaml[] = '    labels:';
            $yaml[] = '      - ' . valeur_yaml('traefik.enable=true');
            $yaml[] = '      - ' . valeur_yaml('traefik.http.routers.' . $service . '.rule=Host(`' . $hote . '`)');
            $yaml[] = '      - ' . valeur_yaml('traefik.http.routers.' . $service . '.entrypoints=web');
            $yaml[] = '      - ' . valeur_yaml('traefik.http.services.' . $service . '.loadbalancer.server.port=80');
            $yaml[] = '      - ' . valeur_yaml('projetweb.role=eleve');
            $yaml[] = '      - ' . valeur_yaml('projetweb.login=' . $login);
            $yaml[] = '      - ' . valeur_yaml('projetweb.classe=' . $classe);
            $yaml[] = '    networks:';
            $yaml[] = '      - traefik';
        }
    }

    $yaml[] = '';
    $yaml[] = 'networks:';
    $yaml[] = '  traefik:';
    $yaml[] = '    name: projetweb_traefik';
    $yaml[] = '    external: true';
    $yaml[] = '';

    if (file_put_contents($sortie, implode("\n", $yaml)) === false) {
        throw new RuntimeException('Impossible de generer ' . $sortie);
    }

    return count($eleves);
}
