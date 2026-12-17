<?php
// Page Participants : demandes d'inscription, créneaux choisis (validation et présence), rétributions
// Le contrôleur donne : $demandes, $choix, $valides, $idFiltre et $toutesExp

$lienPage = BASE_URL . '/index.php?page=participants';
if ($idFiltre > 0) {
    $lienPage .= '&exp=' . $idFiltre;
}

// "oui" / "non" pour les lunettes (null = pas renseigné)
function texteLunettes($valeur)
{
    if ($valeur === null) {
        return '—';
    }
    if ($valeur == 1) {
        return 'lunettes';
    }
    return 'sans lunettes';
}
?>

<div class="page-head">
  <div>
    <h1>Participants</h1>
    <p class="sub">Inscriptions, créneaux, présences et rétributions de vos expérimentations.</p>
  </div>

  <form class="tools" method="get" action="<?= BASE_URL ?>/index.php">
    <input type="hidden" name="page" value="participants">
    <label for="exp" class="cache">Expérimentation</label>
    <select id="exp" name="exp" class="champ champ-petit">
      <option value="0">Toutes mes expérimentations</option>
      <?php foreach ($toutesExp as $e): ?>
        <option value="<?= $e['id_experimentation'] ?>" <?= $e['id_experimentation'] == $idFiltre ? 'selected' : '' ?>><?= htmlspecialchars($e['titre']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn">Filtrer</button>
  </form>
</div>

<!-- ===== 1. Demandes d'inscription en attente ===== -->
<div class="card bloc">
  <h2>Demandes d'inscription (<?= count($demandes) ?>)</h2>
  <?php if (count($demandes) == 0): ?>
    <p class="muted">Aucune demande en attente.</p>
  <?php else: ?>
    <table>
      <tr>
        <th>Participant</th>
        <th>Expérimentation</th>
        <th>Profil</th>
        <th>Demande le</th>
        <th>Décision</th>
      </tr>
      <?php foreach ($demandes as $demande): ?>
        <?php
        // un compte anonymisé n'a plus de date de naissance
        if ($demande['age'] === null) {
            $age = '—';
        } else {
            $age = $demande['age'] . ' ans';
        }
        ?>
        <tr>
          <td><?= htmlspecialchars($demande['prenom'] . ' ' . $demande['nom']) ?></td>
          <td><?= htmlspecialchars($demande['titre']) ?></td>
          <td class="petit">
            <?= $age ?> · <?= htmlspecialchars($demande['genre'] ?? '—') ?> · <?= texteLunettes($demande['porte_lunettes']) ?>
            <br><span class="muted"><?= htmlspecialchars($demande['langues'] ?? 'aucune langue') ?></span>
          </td>
          <td><?= date('d/m/Y', strtotime($demande['date_inscription'])) ?></td>
          <td>
            <form class="boutons-ligne" method="post" action="<?= $lienPage ?>">
              <input type="hidden" name="action" value="decider">
              <input type="hidden" name="filtre" value="<?= $idFiltre ?>">
              <input type="hidden" name="id_inscription" value="<?= $demande['id_inscription'] ?>">
              <button class="btn btn-petit btn-vert" name="decision" value="validée">Valider</button>
              <button class="btn btn-petit btn-danger" name="decision" value="refusée">Refuser</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>

<!-- ===== 2. Créneaux choisis : validation avant la séance, présence après ===== -->
<div class="card bloc">
  <h2>Créneaux choisis (<?= count($choix) ?>)</h2>
  <p class="aide">Avant la séance : validez ou refusez le créneau choisi. Une fois la séance commencée : notez la présence.</p>
  <?php if (count($choix) == 0): ?>
    <p class="muted">Aucun créneau choisi pour le moment.</p>
  <?php else: ?>
    <table>
      <tr>
        <th>Séance</th>
        <th>Participant</th>
        <th>Expérimentation</th>
        <th>Statut</th>
        <th>Action</th>
      </tr>
      <?php foreach ($choix as $ligne): ?>
        <?php $statut = Inscription::STATUTS_CHOIX[$ligne['statut_choix']]; ?>
        <tr>
          <td><?= $ligne['date'] ?></td>
          <td><?= htmlspecialchars($ligne['prenom'] . ' ' . $ligne['nom']) ?></td>
          <td><?= htmlspecialchars($ligne['titre']) ?></td>
          <td><span class="tag tag-<?= $statut['couleur'] ?>"><?= $statut['libelle'] ?></span></td>
          <td>
            <?php if ($ligne['peut_valider'] || $ligne['peut_pointer']): ?>
              <form class="boutons-ligne" method="post" action="<?= $lienPage ?>">
                <input type="hidden" name="filtre" value="<?= $idFiltre ?>">
                <input type="hidden" name="id_part_creneau" value="<?= $ligne['id_part_creneau'] ?>">
                <?php if ($ligne['peut_valider']): ?>
                  <button class="btn btn-petit btn-vert" name="action" value="valider_creneau">Valider</button>
                  <button class="btn btn-petit btn-danger" name="action" value="refuser_creneau">Refuser</button>
                <?php endif; ?>
                <?php if ($ligne['peut_pointer'] && $ligne['statut_choix'] != 'présent'): ?>
                  <button class="btn btn-petit btn-vert" name="action" value="present">Présent</button>
                <?php endif; ?>
                <?php if ($ligne['peut_pointer'] && $ligne['statut_choix'] != 'absent'): ?>
                  <button class="btn btn-petit btn-danger" name="action" value="absent">Absent</button>
                <?php endif; ?>
              </form>
            <?php else: ?>
              <span class="muted">—</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>

<!-- ===== 3. Participants validés : séances faites et rétribution ===== -->
<div class="card">
  <h2>Participants validés (<?= count($valides) ?>)</h2>
  <?php if (count($valides) == 0): ?>
    <p class="muted">Aucun participant validé pour le moment.</p>
  <?php else: ?>
    <table>
      <tr>
        <th>Participant</th>
        <th>Expérimentation</th>
        <th>Séances faites</th>
        <th>Questionnaire</th>
        <th>Rétribution</th>
      </tr>
      <?php foreach ($valides as $ligne): ?>
        <tr>
          <td><?= htmlspecialchars($ligne['prenom'] . ' ' . $ligne['nom']) ?></td>
          <td><?= htmlspecialchars($ligne['titre']) ?></td>
          <td><?= $ligne['nb_presences'] ?> / <?= $ligne['nombre_sessions'] ?></td>
          <td>
            <?php if ($ligne['date_completion_questionnaire'] == null): ?>
              <span class="muted">À remplir</span>
            <?php else: ?>
              Rempli le <?= date('d/m/Y', strtotime($ligne['date_completion_questionnaire'])) ?>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($ligne['retribution'] == 'aucune'): ?>
              <span class="muted">Pas de rétribution</span>
            <?php elseif ($ligne['retribution'] == 'envoyee'): ?>
              <span class="tag tag-green">Envoyée le <?= date('d/m/Y', strtotime($ligne['date_retribution'])) ?></span>
            <?php elseif ($ligne['retribution'] == 'a_declencher'): ?>
              <form method="post" action="<?= $lienPage ?>">
                <input type="hidden" name="action" value="retribution">
                <input type="hidden" name="filtre" value="<?= $idFiltre ?>">
                <input type="hidden" name="id_inscription" value="<?= $ligne['id_inscription'] ?>">
                <button class="btn btn-petit btn-accent" onclick="return confirm('Déclencher l\'envoi de la rétribution ? Le participant sera prévenu.')">Déclencher (<?= htmlspecialchars($ligne['libelle_retrib']) ?>)</button>
              </form>
            <?php else: ?>
              <span class="muted">Après toutes les séances</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>
