<?php

declare(strict_types=1);

/*
 * Page principale du site.
 *
 * Elle gere trois cas :
 * - utilisateur non connecte : formulaire de connexion ;
 * - administrateur : interface de gestion ;
 * - enseignant ou eleve : interface adaptee a son role.
 *
 * Cette page reste courte volontairement : elle determine le contexte, delegue
 * le traitement des formulaires a traitements.php, puis inclut la vue adaptee.
 */

require dirname(__DIR__) . '/app/initialisation.php';

$utilisateur = current_user();

/*
 * L'export CSV passe par une URL GET afin de declencher directement un
 * telechargement de fichier. La fonction export_credentials() verifie quand
 * meme que l'utilisateur est connecte et autorise a consulter la classe.
 */
if (isset($_GET['export']) && $_GET['export'] === 'credentials') {
    export_credentials(require_login());
}

handle_post();

/*
 * Si aucun utilisateur n'est connecte, on affiche le formulaire commun.
 * Il n'y a pas de choix de role : le role est retrouve apres verification du
 * login et du mot de passe.
 */
if (!$utilisateur) {
    render_header('Connexion', null);
    ?>
    <section class="login-panel">
      <div class="login-kicker">Plateforme web</div>
      <h1>Gestion des sites et comptes eleves</h1>
      <p>Administrateurs, enseignants et eleves utilisent le meme formulaire.</p>
      <form method="post" class="form">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="login">
        <label>
          Login
          <input name="login" autocomplete="username" required>
        </label>
        <label>
          Mot de passe
          <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <button type="submit">Se connecter</button>
      </form>
    </section>
    <?php
    render_footer();
    exit;
}

render_header('Tableau de bord', $utilisateur);
?>
<section class="intro">
  <div>
    <div class="login-kicker">Espace securise</div>
    <h1>Tableau de bord</h1>
    <p>Bienvenue <?= e($utilisateur['full_name'] ?: $utilisateur['login']) ?>.</p>
  </div>
</section>

<?php
/*
 * Chaque role possede sa propre vue pour garder le HTML lisible. Les fonctions
 * is_admin(), is_teacher() et is_student() lisent simplement la colonne role de
 * l'utilisateur connecte.
 */
?>
<?php if (is_admin($utilisateur)): ?>
  <?php include dirname(__DIR__) . '/app/views/administrateur.php'; ?>
<?php elseif (is_teacher($utilisateur)): ?>
  <?php include dirname(__DIR__) . '/app/views/enseignant.php'; ?>
<?php else: ?>
  <?php include dirname(__DIR__) . '/app/views/eleve.php'; ?>
<?php endif; ?>

<?php render_footer(); ?>
