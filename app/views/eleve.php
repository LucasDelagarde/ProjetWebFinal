<?php

/*
 * Vue eleve.
 *
 * L'eleve peut ouvrir son site personnel et deposer des fichiers dans son
 * propre dossier. Il ne voit pas les classes ni les comptes des autres eleves.
 *
 * Le formulaire utilise enctype="multipart/form-data", obligatoire pour envoyer
 * des fichiers avec PHP. Les controles de securite se trouvent dans traitements.php.
 */

$eleve = student_by_user_id((int) $utilisateur['id']);
$statut = $eleve ? deployment_status($eleve) : ['label' => 'Compte incomplet', 'class' => 'error'];
?>

<section class="panel">
  <div class="section-head">
    <div>
      <h2>Mon site</h2>
      <?php if ($eleve): ?>
        <p class="muted">Classe <?= e($eleve['class_name']) ?> · <span class="pill <?= e($statut['class']) ?>"><?= e($statut['label']) ?></span></p>
      <?php endif; ?>
    </div>
    <a class="button secondary" href="<?= e(student_site_url($utilisateur['login'])) ?>" target="_blank" rel="noopener">Ouvrir mon site</a>
  </div>

  <form method="post" enctype="multipart/form-data" class="form">
    <!--
      Upload multiple : l'eleve peut envoyer index.html, CSS, images, etc.
      Les fichiers arrivent a la racine de son dossier public.
    -->
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="upload_student_files">
    <label>
      Fichiers a deployer
      <input type="file" name="files[]" multiple required>
    </label>
    <p class="muted">Les fichiers sont places a la racine de votre site. Pour remplacer la page d'accueil, envoyez un fichier nomme <code>index.html</code>.</p>
    <button type="submit">Deployez les fichiers</button>
  </form>
</section>
