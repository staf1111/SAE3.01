<?php
// Mon profil (enseignant) : même présentation que le profil participant
// Le contrôleur donne : $profil, $equipes, $nbExperimentations et $nbParticipants
// Nom, prénom et e-mail sont en lecture seule : c'est l'administrateur qui gère le compte

// initiales affichées dans le rond orange (ex : NB)
$initiales = mb_strtoupper(mb_substr($profil['prenom'], 0, 1) . mb_substr($profil['nom'], 0, 1));
?>

<div class="profil-ens">

  <div class="page-head">
    <div>
      <h1>Mon profil</h1>
      <p class="sub">Enseignant-chercheur · <?= htmlspecialchars($profil['prenom'] . ' ' . $profil['nom']) ?></p>
    </div>
    <div class="tools">
      <span class="btn">Français ▾</span>
      <span class="btn">☾</span>
    </div>
  </div>

  <!-- ========== BANDEAU BLEU ========== -->
  <section class="bandeau">
    <div class="avatar"><?= htmlspecialchars($initiales) ?></div>

    <div class="bandeau-identite">
      <h2><?= htmlspecialchars($profil['prenom'] . ' ' . $profil['nom']) ?></h2>
      <p><?= htmlspecialchars($profil['email']) ?></p>
    </div>

    <div class="bandeau-stats">
      <div>
        <strong><?= $nbExperimentations ?></strong>
        <span>expérimentations</span>
      </div>
      <div>
        <strong><?= $nbParticipants ?></strong>
        <span>participants validés</span>
      </div>
    </div>
  </section>

  <div class="profil-layout">

    <!-- ========== INFORMATIONS PERSONNELLES ========== -->
    <section class="carte">
      <h2 class="carte-titre">
        <span class="titre-icone"><img src="<?= BASE_URL ?>/images/personne-rouge.png" alt="" class="icone-titre"></span>
        Informations personnelles
      </h2>

      <div class="grille">
        <div class="groupe">
          <label for="prenom">Prénom</label>
          <div class="champ-profil">
            <input type="text" id="prenom" value="<?= htmlspecialchars($profil['prenom']) ?>" disabled>
          </div>
        </div>

        <div class="groupe">
          <label for="nom">Nom</label>
          <div class="champ-profil">
            <input type="text" id="nom" value="<?= htmlspecialchars($profil['nom']) ?>" disabled>
          </div>
        </div>

        <div class="groupe pleine-largeur">
          <label for="email">Adresse e-mail</label>
          <div class="champ-profil">
            <img src="<?= BASE_URL ?>/images/mail.png" alt="" class="icone-champ">
            <input type="email" id="email" value="<?= htmlspecialchars($profil['email']) ?>" disabled>
          </div>
        </div>

        <div class="groupe pleine-largeur">
          <label for="mdp">Mot de passe</label>
          <div class="ligne-mdp">
            <div class="champ-profil">
              <input type="password" id="mdp" value="••••••••" disabled>
            </div>
            <button type="button" class="btn-modifier" popovertarget="changer-mdp">Modifier</button>
          </div>
        </div>
      </div>

      <p class="aide">Pour modifier votre nom ou votre adresse e-mail, contactez l'administrateur.</p>
    </section>

    <!-- ========== COLONNE DE DROITE ========== -->
    <div class="colonne-droite">
      <section class="carte">
        <h2 class="carte-titre">
          <span class="titre-icone"><img src="<?= BASE_URL ?>/images/lieu.png" alt="" class="icone-titre"></span>
          Mes équipes
        </h2>

        <?php if (count($equipes) == 0): ?>
          <p class="aide">Vous ne faites partie d'aucune équipe : contactez l'administrateur.</p>
        <?php endif; ?>

        <?php foreach ($equipes as $equipe): ?>
          <div class="equipe">
            <strong><?= htmlspecialchars($equipe['nom_equipe']) ?></strong>
            <span><?= htmlspecialchars($equipe['nom_labo']) ?></span>
          </div>
        <?php endforeach; ?>
      </section>
    </div>
  </div>

  <!-- ===== POP-UP : changer le mot de passe (s'ouvre sans JavaScript) ===== -->
  <div popover id="changer-mdp" class="fenetre">
    <h2>Changer de mot de passe</h2>
    <p class="muted">L'administrateur sera prévenu du changement.</p>

    <form class="formulaire" method="post" action="<?= BASE_URL ?>/index.php?page=profil-enseignant">
      <label for="actuel">Mot de passe actuel</label>
      <input id="actuel" name="actuel" type="password" class="champ" required autocomplete="current-password">

      <label for="nouveau">Nouveau mot de passe (8 caractères minimum)</label>
      <input id="nouveau" name="nouveau" type="password" class="champ" minlength="8" required autocomplete="new-password">

      <label for="confirmation">Confirmer le nouveau mot de passe</label>
      <input id="confirmation" name="confirmation" type="password" class="champ" minlength="8" required autocomplete="new-password">

      <div class="boutons-formulaire">
        <button type="button" class="btn" popovertarget="changer-mdp" popovertargetaction="hide">Annuler</button>
        <button class="btn btn-navy">Enregistrer</button>
      </div>
    </form>
  </div>

</div>
