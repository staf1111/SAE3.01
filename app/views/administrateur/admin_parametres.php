<?php
$parametres = $parametres ?? [];
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/css/administrateur_css/parametres.css">

<form method="post" action="<?= BASE_URL ?>/index.php?page=admin-parametres">

    <div class="entete-param">
        <h1 class="titre-parametre">Paramètres de l'application</h1>
        <button type="submit" class="bouton-tester bouton-enregistrer">
            <img src="<?= BASE_URL ?>/images/disquette.png" alt="" class="icone-bouton">
            Enregistrer
        </button>
    </div>

    <div class="carte-param">
        <div class="carte-titre">
            <span class="carte-icone">
                <img src="<?= BASE_URL ?>/images/globe.png" alt="">
            </span>
            <h2>Général</h2>
        </div>

        <div class="champ-param">
            <label for="nom_application">Nom de l'application</label>
            <input type="text" id="nom_application" name="nom_application" maxlength="255" required value="<?= htmlspecialchars($parametres['nom_application'] ?? '') ?>">
        </div>

        <div class="deux-colonnes">
            <div class="champ-param">
                <label for="email_contact">E-mail de contact</label>
                <input type="email" id="email_contact" name="email_contact" maxlength="255" required value="<?= htmlspecialchars($parametres['email_contact'] ?? '') ?>">
            </div>

            <div class="champ-param">
                <label for="langue_defaut">Langue par défaut</label>
                <select id="langue_defaut" name="langue_defaut">
                    <option value="fr" <?= ($parametres['langue_defaut'] ?? '') == 'fr' ? 'selected' : '' ?>>Français</option>
                    <option value="en" <?= ($parametres['langue_defaut'] ?? '') == 'en' ? 'selected' : '' ?>>English</option>
                </select>
            </div>
        </div>
    </div>

    <div class="carte-param">
        <div class="carte-titre">
            <span class="carte-icone">
                <img src="<?= BASE_URL ?>/images/calendrier.png" alt="">
            </span>
            <h2>Inscriptions et créneaux</h2>
        </div>

        <div class="deux-colonnes">
            <div class="champ-param">
                <label for="delai_annulation_heures">Délai d'annulation (heures)</label>
                <input type="number" id="delai_annulation_heures" name="delai_annulation_heures" min="1" required value="<?= htmlspecialchars($parametres['delai_annulation_heures'] ?? '') ?>">
            </div>

            <div class="champ-param">
                <label for="nb_max_inscriptions_simultanees">Inscriptions simultanées max. par participant</label>
                <input type="number" id="nb_max_inscriptions_simultanees" name="nb_max_inscriptions_simultanees" min="1" required value="<?= htmlspecialchars($parametres['nb_max_inscriptions_simultanees'] ?? '') ?>">
            </div>
        </div>

        <div class="deux-colonnes">
            <div class="champ-param">
                <label for="duree_session_defaut_minutes">Durée de session par défaut (minutes)</label>
                <input type="number" id="duree_session_defaut_minutes" name="duree_session_defaut_minutes" min="1" required value="<?= htmlspecialchars($parametres['duree_session_defaut_minutes'] ?? '') ?>">
            </div>

            <div class="champ-param">
                <label for="validation_inscription_defaut">Validation des inscriptions par défaut</label>
                <select id="validation_inscription_defaut" name="validation_inscription_defaut">
                    <option value="1" <?= ($parametres['validation_inscription_defaut'] ?? '') == '1' ? 'selected' : '' ?>>Oui, l'enseignant valide chaque inscription</option>
                    <option value="0" <?= ($parametres['validation_inscription_defaut'] ?? '') == '0' ? 'selected' : '' ?>>Non, inscription directe</option>
                </select>
            </div>
        </div>
    </div>

    <div class="carte-param">
        <div class="carte-titre">
            <span class="carte-icone">
                <img src="<?= BASE_URL ?>/images/bdd.png" alt="">
            </span>
            <h2>Documents et RGPD</h2>
        </div>

        <div class="deux-colonnes">
            <div class="champ-param">
                <label for="taille_max_document_mo">Taille maximale d'un document (Mo)</label>
                <input type="number" id="taille_max_document_mo" name="taille_max_document_mo" min="1" required value="<?= htmlspecialchars($parametres['taille_max_document_mo'] ?? '') ?>">
            </div>

            <div class="champ-param">
                <label for="duree_conservation_journal_jours">Conservation des journaux (jours)</label>
                <input type="number" id="duree_conservation_journal_jours" name="duree_conservation_journal_jours" min="1" required value="<?= htmlspecialchars($parametres['duree_conservation_journal_jours'] ?? '') ?>">
            </div>
        </div>
    </div>

    <div class="carte-param" id="limesurvey">
        <div class="carte-titre">
            <span class="carte-icone">
                <img src="<?= BASE_URL ?>/images/prise.png" alt="">
            </span>
            <h2>Applications externes : LimeSurvey</h2>
        </div>

        <div class="champ-param">
            <label for="url_limesurvey">Adresse du serveur LimeSurvey</label>
            <input type="url" id="url_limesurvey" name="url_limesurvey" maxlength="255" required value="<?= htmlspecialchars($parametres['url_limesurvey'] ?? '') ?>">
        </div>

        <?php if (!empty($parametres['url_limesurvey'])): ?>
            <p>
                <a href="<?= htmlspecialchars($parametres['url_limesurvey'] ?? '') ?>" target="_blank" rel="noopener">Ouvrir LimeSurvey</a>
            </p>
        <?php endif; ?>
    </div>

</form>