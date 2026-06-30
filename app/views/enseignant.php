<?php

/*
 * Vue enseignant.
 *
 * L'enseignant voit seulement les classes dont il est responsable. Il peut
 * telecharger les identifiants CSV et verifier si les eleves ont modifie leur
 * page par defaut.
 *
 * Cette vue ne propose pas de creation ou suppression : ces operations restent
 * reservees a l'administrateur. L'enseignant est ici dans un role de suivi.
 */

$classeIds = teacher_class_ids((int) $utilisateur['id']);
?>

<?php if (!$classeIds): ?>
  <section class="panel">
    <h2>Mes classes</h2>
    <p class="muted">Aucune classe ne vous est encore affectee.</p>
  </section>
<?php endif; ?>

<?php foreach ($classeIds as $classeId): ?>
  <?php $classe = class_by_id($classeId); ?>
  <?php if (!$classe) continue; ?>
  <?php $eleves = students_for_class($classeId); ?>
  <section class="panel">
    <div class="section-head">
      <h2><?= e($classe['name']) ?></h2>
      <a class="button secondary" href="index.php?export=credentials&class_id=<?= (int) $classe['id'] ?>">Telecharger les identifiants CSV</a>
    </div>
    <div class="table-wrap">
      <!--
        L'enseignant voit les mots de passe initiaux car il doit pouvoir les
        transmettre aux eleves. Il ne peut toutefois voir que ses classes.
      -->
      <table>
        <thead>
          <tr>
            <th>Login</th>
            <th>Mot de passe initial</th>
            <th>Site</th>
            <th>Etat du deploiement</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($eleves as $eleve): ?>
            <?php
            /*
             * Le statut compare le contenu du dossier eleve avec la page par
             * defaut creee au moment de la generation du compte.
             */
            ?>
            <?php $statut = deployment_status($eleve); ?>
            <tr>
              <td><?= e($eleve['login']) ?></td>
              <td><code><?= e($eleve['initial_password']) ?></code></td>
              <td><a href="<?= e(student_site_url($eleve['login'])) ?>" target="_blank" rel="noopener">Ouvrir</a></td>
              <td><span class="pill <?= e($statut['class']) ?>"><?= e($statut['label']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endforeach; ?>
