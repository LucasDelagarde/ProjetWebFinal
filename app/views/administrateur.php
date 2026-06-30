<?php

/*
 * Vue administrateur.
 *
 * Cette page regroupe toutes les fonctions de gestion :
 * creation des enseignants, creation des classes, affectation des responsables,
 * export CSV et suppression des comptes/classes.
 *
 * Les formulaires envoient tous vers public/index.php avec un champ cache
 * "action". Le traitement reel est fait dans app/traitements.php. Cette vue garde
 * donc surtout le HTML et les boucles d'affichage.
 */

$tousLesEnseignants = teachers();
$toutesLesClasses = classes();
?>

<!--
  Bloc principal : creation d'une classe et creation d'un enseignant.
  Les deux formulaires sont places cote a cote sur grand ecran pour les actions
  les plus frequentes de l'administrateur.
-->
<div class="grid two">
  <section class="panel">
    <h2>Creer une classe</h2>
    <form method="post" class="form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create_class">
      <label>
        Nom de la classe
        <input name="name" placeholder="Ex. 2A-WEB-G1" required>
      </label>
      <label>
        Nombre de comptes eleves
        <input type="number" name="account_count" value="20" min="1" max="200">
      </label>
      <fieldset>
        <legend>Enseignants responsables</legend>
        <?php foreach ($tousLesEnseignants as $enseignant): ?>
          <label class="check">
            <input type="checkbox" name="teacher_ids[]" value="<?= (int) $enseignant['id'] ?>">
            <?= e($enseignant['full_name'] ?: $enseignant['login']) ?>
          </label>
        <?php endforeach; ?>
        <?php if (!$tousLesEnseignants): ?>
          <!-- Une classe peut etre creee sans enseignant puis affectee plus tard. -->
          <p class="muted">Aucun enseignant cree pour le moment.</p>
        <?php endif; ?>
      </fieldset>
      <button type="submit">Creer la classe et les comptes</button>
    </form>
  </section>

  <section class="panel">
    <h2>Creer un enseignant</h2>
    <form method="post" class="form">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="create_teacher">
      <label>
        Login
        <input name="login" required>
      </label>
      <label>
        Nom complet
        <input name="full_name">
      </label>
      <label>
        Mot de passe initial
        <input name="password" placeholder="Genere automatiquement si vide">
      </label>
      <button type="submit">Creer l'enseignant</button>
    </form>
  </section>
</div>

<section class="panel">
  <h2>Classes</h2>
  <div class="table-wrap">
    <!--
      Tableau central de l'admin :
      - responsables de la classe ;
      - nombre de comptes eleves ;
      - statut de chaque site ;
      - actions de gestion.
    -->
    <table>
      <thead>
        <tr>
          <th>Classe</th>
          <th>Responsables</th>
          <th>Comptes</th>
          <th>Statuts</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($toutesLesClasses as $classe): ?>
          <?php
          /*
           * Pour chaque classe, on recupere les eleves afin d'afficher leur
           * statut de deploiement. Les enseignants affectes sont recuperes a
           * part pour cocher les bonnes cases dans le formulaire.
           */
          ?>
          <?php $eleves = students_for_class((int) $classe['id']); ?>
          <?php $responsables = class_teacher_ids((int) $classe['id']); ?>
          <tr>
            <td><?= e($classe['name']) ?></td>
            <td>
              <!-- Formulaire de modification des enseignants responsables. -->
              <form method="post" class="inline-form">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="update_class_teachers">
                <input type="hidden" name="class_id" value="<?= (int) $classe['id'] ?>">
                <div class="checks-compact">
                  <?php foreach ($tousLesEnseignants as $enseignant): ?>
                    <label class="check">
                      <input type="checkbox" name="teacher_ids[]" value="<?= (int) $enseignant['id'] ?>" <?= in_array((int) $enseignant['id'], $responsables, true) ? 'checked' : '' ?>>
                      <?= e($enseignant['full_name'] ?: $enseignant['login']) ?>
                    </label>
                  <?php endforeach; ?>
                </div>
                <button class="small" type="submit">Mettre a jour</button>
              </form>
            </td>
            <td><?= (int) $classe['student_count'] ?></td>
            <td>
              <?php foreach ($eleves as $eleve): ?>
                <?php // Le badge permet de voir rapidement si un eleve a deploye son site. ?>
                <?php $statut = deployment_status($eleve); ?>
                <div class="student-item">
                  <span class="pill <?= e($statut['class']) ?>"><?= e($eleve['login']) ?> : <?= e($statut['label']) ?></span>
                </div>
              <?php endforeach; ?>
            </td>
            <td class="actions">
              <!-- Export CSV et actions destructives sur la classe. -->
              <a class="button secondary" href="index.php?export=credentials&class_id=<?= (int) $classe['id'] ?>">CSV</a>
              <form method="post" onsubmit="return confirm('Supprimer tous les comptes eleves de cette classe ?')">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_class_students">
                <input type="hidden" name="class_id" value="<?= (int) $classe['id'] ?>">
                <button class="danger" type="submit">Supprimer comptes</button>
              </form>
              <form method="post" onsubmit="return confirm('Supprimer la classe complete ?')">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_class">
                <input type="hidden" name="class_id" value="<?= (int) $classe['id'] ?>">
                <button class="danger" type="submit">Supprimer classe</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="panel">
  <h2>Enseignants</h2>
  <div class="table-wrap">
    <!--
      Liste des enseignants crees. La suppression ne concerne que le compte
      enseignant ; les classes restent en base.
    -->
    <table>
      <thead>
        <tr>
          <th>Login</th>
          <th>Nom</th>
          <th>Classes</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($tousLesEnseignants as $enseignant): ?>
          <tr>
            <td><?= e($enseignant['login']) ?></td>
            <td><?= e($enseignant['full_name']) ?></td>
            <td><?= e($enseignant['classes'] ?: '-') ?></td>
            <td class="actions">
              <form method="post" onsubmit="return confirm('Supprimer cet enseignant ?')">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_teacher">
                <input type="hidden" name="teacher_id" value="<?= (int) $enseignant['id'] ?>">
                <button class="danger" type="submit">Supprimer</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
