<?php

declare(strict_types=1);

/*
 * Ce fichier traite les formulaires de l'application.
 *
 * Chaque formulaire envoie un champ cache "action". Selon cette action, on
 * connecte l'utilisateur, on cree une classe, on cree un enseignant, on upload
 * des fichiers, etc.
 */

// Role : route les formulaires POST vers la bonne action. Entree : $_POST/$_FILES/session. Sortie : redirection ou affichage.
function handle_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }

    require_csrf();

    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        login_action();
        return;
    }

    $utilisateur = require_login();

    switch ($action) {
        case 'create_teacher':
            if (!is_admin($utilisateur)) forbid();
            create_teacher_action();
            break;

        case 'delete_teacher':
            if (!is_admin($utilisateur)) forbid();
            delete_teacher((int) ($_POST['teacher_id'] ?? 0));
            flash('success', 'Compte enseignant supprime.');
            break;

        case 'create_class':
            if (!is_admin($utilisateur)) forbid();
            create_class_action();
            break;

        case 'update_class_teachers':
            if (!is_admin($utilisateur)) forbid();
            $enseignantIds = $_POST['teacher_ids'] ?? [];
            sync_class_teachers((int) ($_POST['class_id'] ?? 0), is_array($enseignantIds) ? $enseignantIds : []);
            flash('success', 'Responsables mis a jour.');
            break;

        case 'delete_class_students':
            if (!is_admin($utilisateur)) forbid();
            $nombre = delete_class_students((int) ($_POST['class_id'] ?? 0));
            flash('success', $nombre . ' comptes eleves supprimes.');
            refresh_student_compose();
            break;

        case 'delete_class':
            if (!is_admin($utilisateur)) forbid();
            delete_class((int) ($_POST['class_id'] ?? 0));
            flash('success', 'Classe supprimee.');
            refresh_student_compose();
            break;

        case 'upload_student_files':
            if (!is_student($utilisateur)) forbid();
            upload_student_files_action($utilisateur);
            break;

        default:
            flash('error', 'Action inconnue.');
    }

    redirect('index.php');
}

// Role : authentifie un utilisateur. Entree : login et mot de passe POST. Sortie : session connectee ou erreur.
function login_action(): void
{
    $login = trim((string) ($_POST['login'] ?? ''));
    $motDePasse = (string) ($_POST['password'] ?? '');
    $utilisateur = find_user_by_login($login);

    if (!$utilisateur || !password_verify($motDePasse, $utilisateur['password_hash'])) {
        flash('error', 'Identifiants invalides.');
        redirect('index.php');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $utilisateur['id'];
    redirect('index.php');
}

// Role : cree un enseignant depuis le formulaire admin. Entree : champs POST. Sortie : message flash.
function create_teacher_action(): void
{
    $login = trim((string) ($_POST['login'] ?? ''));
    $nomComplet = trim((string) ($_POST['full_name'] ?? ''));
    $motDePasse = trim((string) ($_POST['password'] ?? ''));

    if ($login === '') {
        flash('error', 'Le login enseignant est obligatoire.');
        return;
    }

    if (find_user_by_login($login)) {
        flash('error', 'Ce login existe deja.');
        return;
    }

    if ($motDePasse === '') {
        $motDePasse = random_password();
    }

    create_user($login, $motDePasse, 'teacher', $nomComplet ?: $login);
    flash('success', 'Enseignant cree. Mot de passe initial : ' . $motDePasse);
}

// Role : cree une classe et ses comptes eleves. Entree : champs POST. Sortie : message flash.
function create_class_action(): void
{
    $nom = trim((string) ($_POST['name'] ?? ''));
    $nombreComptes = max(1, min(200, (int) ($_POST['account_count'] ?? 20)));
    $enseignantIds = $_POST['teacher_ids'] ?? [];

    if ($nom === '') {
        flash('error', 'Le nom de la classe est obligatoire.');
        return;
    }

    create_class_with_students($nom, $nombreComptes, is_array($enseignantIds) ? $enseignantIds : []);

    $totalEleves = refresh_student_compose();
    if ($totalEleves !== null) {
        flash('success', 'Classe creee avec ' . $nombreComptes . ' comptes eleves. Compose Docker mis a jour pour ' . $totalEleves . ' eleve(s).');
    } else {
        flash('success', 'Classe creee avec ' . $nombreComptes . ' comptes eleves.');
    }
}

// Role : regenere le fichier Docker Compose des eleves. Entree : configuration globale. Sortie : nombre d'eleves ou null.
function refresh_student_compose(): ?int
{
    global $config;
    $domaine = (string) ($config['docker']['student_domain'] ?? 'projet-web.local');
    $sortie = dirname(__DIR__) . '/docker-compose.students.yml';

    try {
        return generer_compose_eleves($domaine, $sortie);
    } catch (Throwable $erreur) {
        flash('warning', 'Le fichier Docker eleves n\'a pas pu etre genere : ' . $erreur->getMessage());
        return null;
    }
}

// Role : depose les fichiers envoyes par un eleve. Entree : utilisateur connecte et $_FILES. Sortie : message flash.
function upload_student_files_action(array $utilisateur): void
{
    $eleve = student_by_user_id((int) $utilisateur['id']);
    if (!$eleve || empty($_FILES['files'])) {
        flash('error', $eleve ? 'Aucun fichier envoye.' : 'Compte eleve introuvable.');
        return;
    }

    global $config;
    $extensionsAutorisees = array_map('strtolower', $config['app']['allowed_upload_extensions']);
    $dossier = student_site_dir($utilisateur['login']);

    if (!is_dir($dossier)) {
        mkdir($dossier, 0775, true);
    }

    $fichiersEnvoyes = 0;
    foreach ($_FILES['files']['name'] as $i => $nom) {
        if ($_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) {
            continue;
        }

        $nomSur = safe_upload_name((string) $nom);
        $extension = strtolower(pathinfo($nomSur, PATHINFO_EXTENSION));

        if ($extension === '' || !in_array($extension, $extensionsAutorisees, true)) {
            continue;
        }

        $cible = $dossier . DIRECTORY_SEPARATOR . $nomSur;
        if (move_uploaded_file($_FILES['files']['tmp_name'][$i], $cible)) {
            $fichiersEnvoyes++;
        }
    }

    flash($fichiersEnvoyes > 0 ? 'success' : 'error', $fichiersEnvoyes > 0 ? $fichiersEnvoyes . ' fichier(s) deploye(s).' : 'Aucun fichier valide.');
}

// Role : exporte les identifiants d'une classe en CSV. Entree : utilisateur connecte et class_id GET. Sortie : fichier CSV.
function export_credentials(array $utilisateur): void
{
    $classeId = (int) ($_GET['class_id'] ?? 0);
    $classe = class_by_id($classeId);

    if (!$classe) {
        http_response_code(404);
        exit('Classe introuvable.');
    }

    if (!is_admin($utilisateur) && !(is_teacher($utilisateur) && teacher_can_access_class((int) $utilisateur['id'], $classeId))) {
        forbid();
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="identifiants-' . slugify($classe['name']) . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['classe', 'login', 'mot_de_passe', 'url_site']);
    foreach (students_for_class($classeId) as $eleve) {
        fputcsv($out, [
            $classe['name'],
            $eleve['login'],
            $eleve['initial_password'],
            app_url(student_site_url($eleve['login'])),
        ]);
    }
    fclose($out);
    exit;
}
