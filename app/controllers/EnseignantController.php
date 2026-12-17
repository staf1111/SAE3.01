<?php
require_once __DIR__ . '/../models/Utilisateur.php';
require_once __DIR__ . '/../models/Experimentation.php';
require_once __DIR__ . '/../models/Creneau.php';
require_once __DIR__ . '/../models/Inscription.php';
require_once __DIR__ . '/../models/Document.php';
require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../models/StatistiqueEnseignant.php';

class EnseignantController
{
    // mois écrits dans la petite case des dates
    const MOIS = ['JANV.', 'FÉVR.', 'MARS', 'AVR.', 'MAI', 'JUIN', 'JUIL.', 'AOÛT', 'SEPT.', 'OCT.', 'NOV.', 'DÉC.'];

    // tranches d'âge de la page Statistiques : libellé => âge maximum de la tranche
    const TRANCHES_AGE = ['18 – 25 ans' => 25, '26 – 35 ans' => 35, '36 – 50 ans' => 50, '+ 50 ans' => 200];

    const GENRES = ['femme' => 'Femme', 'homme' => 'Homme', 'autre' => 'Autre', 'non précisé' => 'Non précisé'];

    // ======================================================================
    // Tableau de bord
    // ======================================================================

    public function dashboard()
    {
        $idResponsable = $_SESSION['id_utilisateur'];
        $toutes = Experimentation::getParResponsable($idResponsable);

        // chiffres du haut de la page
        $nbEnCours = 0;
        foreach ($toutes as $exp) {
            if ($exp['statut_experimentation'] == 'ouverte') {
                $nbEnCours++;
            }
        }
        $validees = Inscription::getParResponsable($idResponsable, 'validée');
        $enAttente = Inscription::getParResponsable($idResponsable, 'en attente');

        // les 5 dernières expérimentations qui ne sont pas archivées
        $dernieres = [];
        foreach ($toutes as $exp) {
            if ($exp['statut_experimentation'] != 'archivée' && count($dernieres) < 5) {
                $dernieres[] = $exp;
            }
        }

        $this->afficher('dashboard', 'TableauDeBord', [
            'nbEnCours' => $nbEnCours,
            'nbValidees' => count($validees),
            'nbEnAttente' => count($enAttente),
            'dernieres' => $dernieres,
            'demandes' => array_slice($enAttente, 0, 5),
        ]);
    }

    // ======================================================================
    // Expérimentations : liste, détail, création, modification, statut, suppression
    // ======================================================================

    public function mesExperimentations()
    {
        $toutes = Experimentation::getParResponsable($_SESSION['id_utilisateur']);

        // nombre d'expérimentations pour chaque statut (pour les boutons de filtre)
        $compteurs = ['ouverte' => 0, 'brouillon' => 0, 'clôturée' => 0, 'archivée' => 0];
        foreach ($toutes as $exp) {
            $compteurs[$exp['statut_experimentation']]++;
        }

        // statut choisi dans l'URL (?statut=ouverte), null = toutes les expérimentations
        // on vérifie qu'il fait partie des statuts connus
        $filtre = null;
        if (isset($_GET['statut']) && isset($compteurs[$_GET['statut']])) {
            $filtre = $_GET['statut'];
        }

        // on garde seulement les expérimentations du statut choisi
        $experimentations = [];
        foreach ($toutes as $exp) {
            if ($filtre == null || $exp['statut_experimentation'] == $filtre) {
                $experimentations[] = $exp;
            }
        }

        $this->afficher('experimentations', 'MesExperimentations', [
            'experimentations' => $experimentations,
            'compteurs' => $compteurs,
            'total' => count($toutes),
            'filtre' => $filtre,
        ]);
    }

    // page de détail d'une expérimentation (bouton Gérer)
    // formulaires de la page : ajout / suppression d'un document, message aux inscrits
    public function gererExperimentation()
    {
        $idExperimentation = (int) ($_GET['id'] ?? 0);
        $exp = Experimentation::getParId($idExperimentation, $_SESSION['id_utilisateur']);

        if ($exp == false) {
            $this->rediriger('experimentations', 'erreur', 'Expérimentation introuvable.');
        }

        $pageRetour = 'experimentation&id=' . $exp['id_experimentation'];

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action == 'ajouter_document') {
                $erreur = $this->enregistrerDocument($exp);
                if ($erreur != null) {
                    $this->rediriger($pageRetour, 'erreur', $erreur);
                }
                $this->rediriger($pageRetour, 'succes', 'Le document a été ajouté.');
            }

            if ($action == 'supprimer_document') {
                $document = Document::getParId((int) ($_POST['id_document'] ?? 0), $_SESSION['id_utilisateur']);
                if ($document == false || $document['id_experimentation'] != $exp['id_experimentation']) {
                    $this->rediriger($pageRetour, 'erreur', 'Document introuvable.');
                }
                $this->supprimerFichier($document['chemin_fichier']);
                Document::supprimer($document['id_document']);
                $this->rediriger($pageRetour, 'succes', 'Le document a été supprimé.');
            }

            if ($action == 'message') {
                $erreur = $this->envoyerMessageAuxInscrits($exp);
                if ($erreur != null) {
                    $this->rediriger($pageRetour, 'erreur', $erreur);
                }
                $this->rediriger($pageRetour, 'succes', 'Le message a été envoyé aux participants.');
            }

            $this->rediriger($pageRetour);
        }

        // nombre de participants validés : ce sont eux qui reçoivent le message
        $nbValidees = count(Inscription::getParResponsable($_SESSION['id_utilisateur'], 'validée', $exp['id_experimentation']));

        $this->afficher('experimentations', 'GererExperimentation', [
            'exp' => $exp,
            'documents' => Document::getParExperimentation($exp['id_experimentation']),
            'typesDocument' => Document::TYPES,
            'tailleMax' => Document::getTailleMax(),
            'nbValidees' => $nbValidees,
        ]);
    }

    // formulaire "Nouvelle expérimentation"
    // ?modele=3 dans l'adresse : titre et description pré-remplis avec ceux du modèle
    public function nouvelleExperimentation()
    {
        $idUtilisateur = $_SESSION['id_utilisateur'];
        $erreur = null;
        $modeles = Experimentation::getModeles($idUtilisateur);

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $donnees = $this->lireFormulaireExperimentation();
            $erreur = $this->verifierExperimentation($donnees, null);

            if ($erreur == null) {
                try {
                    $id = Experimentation::creer($idUtilisateur, $donnees);
                    $this->rediriger('experimentation&id=' . $id, 'succes', 'Expérimentation créée en brouillon. Ajoutez ses créneaux puis publiez-la.');
                } catch (PDOException $e) {
                    $erreur = $this->messageErreur($e);
                }
            }
        } else {
            // valeurs par défaut du formulaire vide
            $donnees = [
                'titre' => '',
                'description' => '',
                'date_debut' => '',
                'date_fin' => '',
                'duree_session' => 30,
                'nombre_sessions' => 1,
                'id_type_retrib' => 1,
                'id_equipe' => 0,
                'id_modele' => null,
                'genre_requis' => null,
                'lunettes_requises' => null,
                'id_langue_requise' => null,
            ];

            // on part d'un modèle : on reprend son titre et sa description
            $idModele = (int) ($_GET['modele'] ?? 0);
            foreach ($modeles as $modele) {
                if ($modele['id_modele'] == $idModele) {
                    $donnees['id_modele'] = $idModele;
                    $donnees['titre'] = $modele['titre_modele'];
                    $donnees['description'] = $modele['description_modele'] ?? '';
                }
            }
        }

        $this->afficherFormulaire($donnees, $erreur, null, $modeles);
    }

    // formulaire "Modifier" : même formulaire, pré-rempli
    public function modifierExperimentation()
    {
        $idUtilisateur = $_SESSION['id_utilisateur'];
        $exp = Experimentation::getParId((int) ($_GET['id'] ?? 0), $idUtilisateur);

        if ($exp == false) {
            $this->rediriger('experimentations', 'erreur', 'Expérimentation introuvable.');
        }
        if ($exp['statut_experimentation'] != 'brouillon' && $exp['statut_experimentation'] != 'ouverte') {
            $this->rediriger('experimentation&id=' . $exp['id_experimentation'], 'erreur', 'Une expérimentation clôturée ou archivée ne peut plus être modifiée.');
        }

        $erreur = null;

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $donnees = $this->lireFormulaireExperimentation();

            // la durée ne change plus quand des créneaux existent (leur heure de fin en dépend)
            if ($exp['nb_creneaux'] > 0) {
                $donnees['duree_session'] = $exp['duree_session'];
            }

            $erreur = $this->verifierExperimentation($donnees, $exp);

            if ($erreur == null) {
                Experimentation::modifier($exp['id_experimentation'], $donnees);
                $this->rediriger('experimentation&id=' . $exp['id_experimentation'], 'succes', 'Les modifications sont enregistrées.');
            }
        } else {
            $donnees = [
                'titre' => $exp['titre'],
                'description' => $exp['description_experimentation'] ?? '',
                'date_debut' => $exp['date_debut'],
                'date_fin' => $exp['date_fin'],
                'duree_session' => $exp['duree_session'],
                'nombre_sessions' => $exp['nombre_sessions'],
                'id_type_retrib' => $exp['id_type_retrib'],
                'id_equipe' => $exp['id_equipe'],
                'id_modele' => $exp['id_modele'],
                'genre_requis' => $exp['genre_requis'],
                'lunettes_requises' => $exp['lunettes_requises'],
                'id_langue_requise' => $exp['id_langue_requise'],
            ];
        }

        $this->afficherFormulaire($donnees, $erreur, $exp, []);
    }

    // boutons Publier, Clôturer ou Archiver (formulaire en POST)
    public function changerStatut()
    {
        // on refuse un accès direct par l'URL : seul le formulaire peut modifier la base
        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            $this->rediriger('experimentations');
        }

        $exp = Experimentation::getParId((int) ($_POST['id_experimentation'] ?? 0), $_SESSION['id_utilisateur']);
        if ($exp == false) {
            $this->rediriger('experimentations', 'erreur', 'Expérimentation introuvable.');
        }

        // le bouton peut être sur la liste ou sur la page Gérer : on revient au même endroit
        if (($_POST['retour'] ?? '') == 'gerer') {
            $pageRetour = 'experimentation&id=' . $exp['id_experimentation'];
        } else {
            $pageRetour = 'experimentations';
        }

        $action = $_POST['action'] ?? '';
        $statut = $exp['statut_experimentation'];

        // publier un brouillon : les participants peuvent alors s'inscrire
        if ($action == 'publier' && $statut == 'brouillon') {
            if ($exp['nb_creneaux'] == 0) {
                $this->rediriger($pageRetour, 'erreur', 'Ajoutez au moins un créneau avant de publier l\'expérimentation.');
            }
            Experimentation::changerStatut($exp['id_experimentation'], 'ouverte');
            $this->rediriger($pageRetour, 'succes', '« ' . $exp['titre'] . ' » est publiée : les participants peuvent s\'inscrire.');
        }

        // une expérimentation en cours doit être clôturée avant d'être archivée
        if ($action == 'cloturer' && $statut == 'ouverte') {
            Experimentation::changerStatut($exp['id_experimentation'], 'clôturée');
            $this->rediriger($pageRetour, 'succes', '« ' . $exp['titre'] . ' » est clôturée.');
        }

        if ($action == 'archiver' && ($statut == 'brouillon' || $statut == 'clôturée')) {
            Experimentation::changerStatut($exp['id_experimentation'], 'archivée');
            $this->rediriger($pageRetour, 'succes', '« ' . $exp['titre'] . ' » est archivée.');
        }

        $this->rediriger($pageRetour, 'erreur', 'Cette action n\'est pas possible pour cette expérimentation.');
    }

    // suppression : seulement un brouillon sans aucune inscription
    // (sinon on archive, pour garder l'historique des participants)
    public function supprimerExperimentation()
    {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            $this->rediriger('experimentations');
        }

        $exp = Experimentation::getParId((int) ($_POST['id_experimentation'] ?? 0), $_SESSION['id_utilisateur']);
        if ($exp == false) {
            $this->rediriger('experimentations', 'erreur', 'Expérimentation introuvable.');
        }
        if ($exp['statut_experimentation'] != 'brouillon' || $exp['nb_inscriptions'] > 0) {
            $this->rediriger('experimentation&id=' . $exp['id_experimentation'], 'erreur', 'Seul un brouillon sans inscription peut être supprimé. Archivez-la plutôt.');
        }

        // les fichiers des documents sont supprimés du disque, les lignes par le modèle
        foreach (Document::getParExperimentation($exp['id_experimentation']) as $document) {
            $this->supprimerFichier($document['chemin_fichier']);
        }
        Experimentation::supprimer($exp['id_experimentation']);

        $this->rediriger('experimentations', 'succes', '« ' . $exp['titre'] . ' » a été supprimée.');
    }

    // ======================================================================
    // Créneaux (planning)
    // ======================================================================

    public function mesCreneaux()
    {
        $idResponsable = $_SESSION['id_utilisateur'];

        // filtre sur une expérimentation (?exp=3), 0 = toutes
        $idFiltre = (int) ($_GET['exp'] ?? $_POST['filtre'] ?? 0);
        $pageRetour = 'creneaux';
        if ($idFiltre > 0) {
            $pageRetour .= '&exp=' . $idFiltre;
        }

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $action = $_POST['action'] ?? '';

            if ($action == 'ajouter') {
                $erreur = $this->ajouterCreneau();
                if ($erreur != null) {
                    $this->rediriger($pageRetour, 'erreur', $erreur);
                }
                $this->rediriger($pageRetour, 'succes', 'Le créneau a été ajouté.');
            }

            if ($action == 'modifier') {
                $erreur = $this->modifierCreneau();
                if ($erreur != null) {
                    $this->rediriger($pageRetour, 'erreur', $erreur);
                }
                $this->rediriger($pageRetour, 'succes', 'Le créneau a été modifié.');
            }

            if ($action == 'supprimer') {
                $erreur = $this->supprimerCreneau();
                if ($erreur != null) {
                    $this->rediriger($pageRetour, 'erreur', $erreur);
                }
                $this->rediriger($pageRetour, 'succes', 'Le créneau a été supprimé.');
            }

            $this->rediriger($pageRetour);
        }

        // on sépare les créneaux à venir de ceux déjà passés
        $aVenir = [];
        $passes = [];
        foreach (Creneau::getParResponsable($idResponsable, $idFiltre) as $creneau) {
            $debut = strtotime($creneau['date_heure_debut']);
            $creneau['jour'] = date('d', $debut);
            $creneau['mois'] = self::MOIS[date('n', $debut) - 1];
            $creneau['annee'] = date('Y', $debut);
            $creneau['heure'] = date('H:i', $debut) . ' – ' . date('H:i', strtotime($creneau['date_heure_fin']));

            // on peut le changer seulement s'il n'a pas commencé et que l'expérimentation n'est pas finie
            $creneau['modifiable'] = $debut > time()
                && ($creneau['statut_experimentation'] == 'brouillon' || $creneau['statut_experimentation'] == 'ouverte');

            if ($debut > time()) {
                $aVenir[] = $creneau;
            } else {
                $passes[] = $creneau;
            }
        }

        // les passés du plus récent au plus ancien
        $passes = array_reverse($passes);

        $this->afficher('creneaux', 'MesCreneaux', [
            'aVenir' => $aVenir,
            'passes' => $passes,
            'idFiltre' => $idFiltre,
            'toutesExp' => Experimentation::getListe($idResponsable),
            'expModifiables' => Experimentation::getListe($idResponsable, true),
        ]);
    }

    // ======================================================================
    // Participants : inscriptions, créneaux choisis, présences, rétributions
    // ======================================================================

    public function participants()
    {
        $idResponsable = $_SESSION['id_utilisateur'];
        $idFiltre = (int) ($_GET['exp'] ?? $_POST['filtre'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // les boutons du tableau de bord renvoient au tableau de bord
            if (($_POST['retour'] ?? '') == 'dashboard') {
                $pageRetour = 'dashboard';
            } elseif ($idFiltre > 0) {
                $pageRetour = 'participants&exp=' . $idFiltre;
            } else {
                $pageRetour = 'participants';
            }

            $action = $_POST['action'] ?? '';

            if ($action == 'decider') {
                $decision = $_POST['decision'] ?? '';
                try {
                    Inscription::decider((int) ($_POST['id_inscription'] ?? 0), $idResponsable, $decision);
                    $this->rediriger($pageRetour, 'succes', 'Inscription ' . $decision . ' : le participant a été prévenu.');
                } catch (PDOException $e) {
                    $this->rediriger($pageRetour, 'erreur', $this->messageErreur($e));
                }
            }

            if ($action == 'retribution') {
                $erreur = $this->declencherRetribution();
                if ($erreur != null) {
                    $this->rediriger($pageRetour, 'erreur', $erreur);
                }
                $this->rediriger($pageRetour, 'succes', 'La rétribution est déclenchée : le participant a été prévenu.');
            }

            // les autres actions concernent un créneau choisi par un participant
            $erreur = $this->traiterChoix($action);
            if ($erreur != null) {
                $this->rediriger($pageRetour, 'erreur', $erreur);
            }
            $this->rediriger($pageRetour, 'succes', 'C\'est enregistré.');
        }

        // on prépare l'affichage de chaque choix de créneau : quels boutons montrer
        $choix = [];
        foreach (Inscription::getChoix($idResponsable, $idFiltre) as $ligne) {
            $commence = strtotime($ligne['date_heure_debut']) <= time();
            $ligne['date'] = date('d/m/Y H:i', strtotime($ligne['date_heure_debut']));
            $ligne['peut_valider'] = !$commence && $ligne['statut_choix'] == 'choisi';
            $ligne['peut_pointer'] = $commence;
            $choix[] = $ligne;
        }

        // participants validés : séances faites et rétribution
        $valides = [];
        foreach (Inscription::getParResponsable($idResponsable, 'validée', $idFiltre) as $ligne) {
            if ($ligne['libelle_retrib'] == 'aucune') {
                $ligne['retribution'] = 'aucune';
            } elseif ($ligne['date_retribution'] != null) {
                $ligne['retribution'] = 'envoyee';
            } elseif ($ligne['nb_presences'] >= $ligne['nombre_sessions']) {
                $ligne['retribution'] = 'a_declencher';
            } else {
                $ligne['retribution'] = 'en_attente';
            }
            $valides[] = $ligne;
        }

        $this->afficher('participants', 'Participants', [
            'demandes' => Inscription::getParResponsable($idResponsable, 'en attente', $idFiltre),
            'choix' => $choix,
            'valides' => $valides,
            'idFiltre' => $idFiltre,
            'toutesExp' => Experimentation::getListe($idResponsable),
        ]);
    }

    // ======================================================================
    // Statistiques
    // ======================================================================

    public function statistiques()
    {
        $idResponsable = $_SESSION['id_utilisateur'];
        $idFiltre = (int) ($_GET['exp'] ?? 0);

        $details = StatistiqueEnseignant::getParExperimentation($idResponsable, $idFiltre);

        // totaux de toutes les lignes pour les chiffres du haut
        $total = ['validees' => 0, 'attente' => 0, 'refusees' => 0, 'presents' => 0, 'absents' => 0, 'annules' => 0, 'retributions' => 0];
        foreach ($details as $ligne) {
            $total['validees'] += $ligne['nb_validees'];
            $total['attente'] += $ligne['nb_attente'];
            $total['refusees'] += $ligne['nb_refusees'];
            $total['presents'] += $ligne['nb_presents'];
            $total['absents'] += $ligne['nb_absents'];
            $total['annules'] += $ligne['nb_annules'];
            $total['retributions'] += $ligne['nb_retributions'];
        }

        // taux de présence = présents / (présents + absents), null si aucune séance n'a eu lieu
        $nbPointes = $total['presents'] + $total['absents'];
        if ($nbPointes > 0) {
            $tauxPresence = round($total['presents'] / $nbPointes * 100);
        } else {
            $tauxPresence = null;
        }

        $this->afficher('statistiques', 'Statistiques', [
            'details' => $details,
            'total' => $total,
            'tauxPresence' => $tauxPresence,
            'aDeclencher' => StatistiqueEnseignant::nbRetributionsADeclencher($idResponsable, $idFiltre),
            'profils' => $this->calculerProfils(Inscription::getParResponsable($idResponsable, 'validée', $idFiltre)),
            'idFiltre' => $idFiltre,
            'toutesExp' => Experimentation::getListe($idResponsable),
        ]);
    }

    // ======================================================================
    // Messagerie et profil
    // ======================================================================

    public function messagerie()
    {
        $idUtilisateur = $_SESSION['id_utilisateur'];

        // bouton "Marquer comme lu" (id du message) ou "Tout marquer comme lu" (0)
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            Notification::marquerLue($idUtilisateur, (int) ($_POST['id_notification'] ?? 0));
            $this->rediriger('messagerie-enseignant');
        }

        $this->afficher('messagerie', 'Messagerie', [
            'notifications' => Notification::getRecues($idUtilisateur),
        ]);
    }

    // Mon profil : pas dans le cahier des charges pour l'enseignant, page simple sur le modèle du participant
    // nom, prénom et e-mail en lecture seule (c'est l'administrateur qui gère le compte)
    public function profil()
    {
        $idUtilisateur = $_SESSION['id_utilisateur'];
        $profil = Utilisateur::getProfil($idUtilisateur);

        // pop-up "Modifier" le mot de passe
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $actuel = $_POST['actuel'] ?? '';
            $nouveau = $_POST['nouveau'] ?? '';
            $confirmation = $_POST['confirmation'] ?? '';

            if (!password_verify($actuel, $profil['mot_de_passe'])) {
                $this->rediriger('profil-enseignant', 'erreur', 'Le mot de passe actuel est incorrect.');
            }
            if (strlen($nouveau) < 8) {
                $this->rediriger('profil-enseignant', 'erreur', 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
            }
            if ($nouveau != $confirmation) {
                $this->rediriger('profil-enseignant', 'erreur', 'Les deux nouveaux mots de passe ne sont pas identiques.');
            }

            Utilisateur::changerMotDePasse($idUtilisateur, password_hash($nouveau, PASSWORD_DEFAULT));

            // même règle que le profil participant (cahier des charges) : l'administrateur est prévenu
            Notification::envoyer(
                $profil['prenom'] . ' ' . $profil['nom'] . ' (' . $profil['email'] . ') a changé son mot de passe le '
                . $this->dateCourte(date('Y-m-d H:i:s')) . '.',
                Utilisateur::getAdministrateurs()
            );

            $this->rediriger('profil-enseignant', 'succes', 'Votre mot de passe a été changé.');
        }

        // chiffres du bandeau : expérimentations et participants validés (une seule fois chacun)
        $participants = [];
        foreach (Inscription::getParResponsable($idUtilisateur, 'validée') as $inscription) {
            $participants[$inscription['id_participant']] = true;
        }

        $this->afficher('profil', 'Profil', [
            'profil' => $profil,
            'equipes' => Experimentation::getEquipes($idUtilisateur),
            'nbExperimentations' => count(Experimentation::getParResponsable($idUtilisateur)),
            'nbParticipants' => count($participants),
        ]);
    }

    // ======================================================================
    // Fonctions utilisées par les pages ci-dessus
    // ======================================================================

    // récupère les champs du formulaire d'expérimentation
    // une restriction vide ou inconnue devient null (= pas de restriction)
    private function lireFormulaireExperimentation()
    {
        $donnees = [
            'titre' => trim($_POST['titre'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'date_debut' => $_POST['date_debut'] ?? '',
            'date_fin' => $_POST['date_fin'] ?? '',
            'duree_session' => (int) ($_POST['duree_session'] ?? 0),
            'nombre_sessions' => (int) ($_POST['nombre_sessions'] ?? 0),
            'id_type_retrib' => (int) ($_POST['id_type_retrib'] ?? 0),
            'id_equipe' => (int) ($_POST['id_equipe'] ?? 0),
            'id_modele' => (int) ($_POST['id_modele'] ?? 0),
            'genre_requis' => $_POST['genre_requis'] ?? '',
            'lunettes_requises' => $_POST['lunettes_requises'] ?? '',
            'id_langue_requise' => (int) ($_POST['id_langue_requise'] ?? 0),
        ];

        if ($donnees['description'] == '') {
            $donnees['description'] = null;
        }
        if ($donnees['id_modele'] == 0) {
            $donnees['id_modele'] = null;
        }
        if (!isset(Experimentation::GENRES[$donnees['genre_requis']])) {
            $donnees['genre_requis'] = null;
        }
        if (!isset(Experimentation::LUNETTES[$donnees['lunettes_requises']])) {
            $donnees['lunettes_requises'] = null;
        } else {
            $donnees['lunettes_requises'] = (int) $donnees['lunettes_requises'];
        }
        if ($donnees['id_langue_requise'] == 0) {
            $donnees['id_langue_requise'] = null;
        }

        return $donnees;
    }

    // vérifie le formulaire, renvoie le message d'erreur ou null si tout va bien
    // $exp = l'expérimentation modifiée (null pour une création)
    private function verifierExperimentation($donnees, $exp)
    {
        if ($donnees['titre'] == '') {
            return 'Le titre est obligatoire.';
        }
        if (mb_strlen($donnees['titre']) > 150) {
            return 'Le titre ne doit pas dépasser 150 caractères.';
        }
        if (!$this->dateValide($donnees['date_debut'], 'Y-m-d') || !$this->dateValide($donnees['date_fin'], 'Y-m-d')) {
            return 'Les dates de début et de fin sont obligatoires.';
        }
        if ($donnees['date_fin'] < $donnees['date_debut']) {
            return 'La date de fin doit être après la date de début.';
        }
        if ($donnees['duree_session'] < 1 || $donnees['duree_session'] > 480) {
            return 'La durée d\'une session doit être comprise entre 1 et 480 minutes.';
        }
        if ($donnees['nombre_sessions'] < 1 || $donnees['nombre_sessions'] > 20) {
            return 'Le nombre de sessions doit être compris entre 1 et 20.';
        }

        // l'équipe doit être une des siennes
        $equipeTrouvee = false;
        foreach (Experimentation::getEquipes($_SESSION['id_utilisateur']) as $equipe) {
            if ($equipe['id_equipe'] == $donnees['id_equipe']) {
                $equipeTrouvee = true;
            }
        }
        if (!$equipeTrouvee) {
            return 'Choisissez une de vos équipes.';
        }

        // la langue demandée doit exister
        if ($donnees['id_langue_requise'] != null) {
            $langueTrouvee = false;
            foreach (Experimentation::getLangues() as $langue) {
                if ($langue['id_langue'] == $donnees['id_langue_requise']) {
                    $langueTrouvee = true;
                }
            }
            if (!$langueTrouvee) {
                return 'Langue inconnue.';
            }
        }

        // pour une modification : les créneaux déjà créés doivent rester dans la nouvelle période
        if ($exp != null && $exp['nb_creneaux'] > 0) {
            if (substr($exp['premier_creneau'], 0, 10) < $donnees['date_debut']
                || substr($exp['dernier_creneau'], 0, 10) > $donnees['date_fin']) {
                return 'Des créneaux existent entre le ' . date('d/m/Y', strtotime($exp['premier_creneau']))
                    . ' et le ' . date('d/m/Y', strtotime($exp['dernier_creneau'])) . ' : la période doit les contenir.';
            }
        }

        return null;
    }

    // affiche le formulaire de création ou de modification ($exp = null pour une création)
    private function afficherFormulaire($donnees, $erreur, $exp, $modeles)
    {
        $message = null;
        if ($erreur != null) {
            $message = ['type' => 'erreur', 'texte' => $erreur];
        }

        $this->afficher('experimentations', 'FormulaireExperimentation', [
            'donnees' => $donnees,
            'exp' => $exp,
            'modeles' => $modeles,
            'equipes' => Experimentation::getEquipes($_SESSION['id_utilisateur']),
            'retributions' => Experimentation::getTypesRetribution(),
            'langues' => Experimentation::getLangues(),
        ], $message);
    }

    // enregistre le fichier envoyé dans public/documents/expN/ puis la ligne dans DOCUMENT
    // renvoie le message d'erreur ou null si tout va bien
    private function enregistrerDocument($exp)
    {
        $type = $_POST['type_document'] ?? '';
        if (!isset(Document::TYPES[$type])) {
            return 'Choisissez le type du document.';
        }

        if (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] == UPLOAD_ERR_NO_FILE) {
            return 'Choisissez un fichier.';
        }

        $fichier = $_FILES['fichier'];
        $tailleMax = Document::getTailleMax();

        // fichier refusé par PHP car trop gros (upload_max_filesize dans php.ini)
        if ($fichier['error'] == UPLOAD_ERR_INI_SIZE || $fichier['error'] == UPLOAD_ERR_FORM_SIZE) {
            return 'Le fichier est trop volumineux (' . $tailleMax . ' Mo maximum).';
        }
        if ($fichier['error'] != UPLOAD_ERR_OK) {
            return 'Le fichier n\'a pas pu être envoyé.';
        }
        if ($fichier['size'] > $tailleMax * 1024 * 1024) {
            return 'Le fichier est trop volumineux (' . $tailleMax . ' Mo maximum).';
        }

        // on vérifie l'extension : jamais de .php envoyé sur le serveur
        $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
        if (!in_array($extension, Document::EXTENSIONS)) {
            return 'Format refusé. Formats acceptés : ' . implode(', ', Document::EXTENSIONS) . '.';
        }

        // nom affiché : celui saisi, sinon le nom du fichier
        $nom = trim($_POST['nom_document'] ?? '');
        if ($nom == '') {
            $nom = pathinfo($fichier['name'], PATHINFO_FILENAME);
        }
        $nom = mb_substr($nom, 0, 150);

        // nouveau nom de fichier sur le serveur : pas d'espace, pas d'accent, pas de doublon
        $dossier = __DIR__ . '/../../public/documents/exp' . $exp['id_experimentation'];
        if (!is_dir($dossier)) {
            mkdir($dossier, 0755, true);
        }
        $nomFichier = date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;

        if (!move_uploaded_file($fichier['tmp_name'], $dossier . '/' . $nomFichier)) {
            return 'Le fichier n\'a pas pu être enregistré sur le serveur.';
        }

        Document::ajouter($nom, $type, '/documents/exp' . $exp['id_experimentation'] . '/' . $nomFichier, $exp['id_experimentation']);
        return null;
    }

    // supprime le fichier d'un document du dossier public (s'il existe)
    private function supprimerFichier($chemin)
    {
        // sécurité : on ne supprime que dans le dossier documents
        if (strpos($chemin, '/documents/') !== 0 || strpos($chemin, '..') !== false) {
            return;
        }
        $fichier = __DIR__ . '/../../public' . $chemin;
        if (is_file($fichier)) {
            unlink($fichier);
        }
    }

    // message de l'enseignant envoyé à tous les participants validés de l'expérimentation
    private function envoyerMessageAuxInscrits($exp)
    {
        $texte = trim($_POST['message'] ?? '');
        if ($texte == '') {
            return 'Le message est vide.';
        }

        $destinataires = [];
        foreach (Inscription::getParResponsable($_SESSION['id_utilisateur'], 'validée', $exp['id_experimentation']) as $inscription) {
            $destinataires[] = $inscription['id_participant'];
        }
        if (count($destinataires) == 0) {
            return 'Aucun participant validé pour le moment.';
        }

        $message = $_SESSION['prenom'] . ' ' . $_SESSION['nom'] . ' (« ' . $exp['titre'] . ' ») : ' . $texte;
        // la colonne message de NOTIFICATION fait 500 caractères
        if (mb_strlen($message) > 500) {
            return 'Le message est trop long.';
        }

        Notification::envoyer($message, $destinataires);
        return null;
    }

    // formulaire "Ajouter un créneau" de la page Créneaux
    private function ajouterCreneau()
    {
        $idExperimentation = (int) ($_POST['id_experimentation'] ?? 0);
        $debut = ($_POST['date'] ?? '') . ' ' . ($_POST['heure'] ?? '');
        $capacite = (int) ($_POST['capacite'] ?? 0);

        if (!$this->dateValide($debut, 'Y-m-d H:i')) {
            return 'Indiquez la date et l\'heure du créneau.';
        }
        if (strtotime($debut) <= time()) {
            return 'Le créneau doit être dans le futur.';
        }
        if ($capacite < 1) {
            return 'La capacité doit être d\'au moins 1 participant.';
        }

        // la procédure vérifie le responsable, le statut, la période et les doublons
        try {
            Creneau::ajouter($_SESSION['id_utilisateur'], $idExperimentation, $debut . ':00', $capacite);
        } catch (PDOException $e) {
            return $this->messageErreur($e);
        }
        return null;
    }

    // changer la date, l'heure ou la capacité d'un créneau à venir
    // si des participants l'ont choisi et que l'heure change, ils sont prévenus
    private function modifierCreneau()
    {
        $creneau = Creneau::getParId((int) ($_POST['id_creneau'] ?? 0), $_SESSION['id_utilisateur']);
        if ($creneau == false) {
            return 'Créneau introuvable.';
        }

        $erreur = $this->verifierCreneauModifiable($creneau);
        if ($erreur != null) {
            return $erreur;
        }

        $debut = ($_POST['date'] ?? '') . ' ' . ($_POST['heure'] ?? '');
        $capacite = (int) ($_POST['capacite'] ?? 0);

        if (!$this->dateValide($debut, 'Y-m-d H:i')) {
            return 'Indiquez la date et l\'heure du créneau.';
        }
        $debut .= ':00';
        if (strtotime($debut) <= time()) {
            return 'Le créneau doit être dans le futur.';
        }

        // même règle que la procédure ps_ajouter_creneau : fin = début + durée d'une session
        $fin = date('Y-m-d H:i:s', strtotime($debut) + $creneau['duree_session'] * 60);

        if (substr($debut, 0, 10) < $creneau['date_debut'] || substr($fin, 0, 10) > $creneau['date_fin']) {
            return 'Le créneau doit être compris dans la période de l\'expérimentation (du '
                . date('d/m/Y', strtotime($creneau['date_debut'])) . ' au ' . date('d/m/Y', strtotime($creneau['date_fin'])) . ').';
        }
        if ($capacite < $creneau['nb_participants']) {
            return 'Déjà ' . $creneau['nb_participants'] . ' participant(s) sur ce créneau : la capacité ne peut pas être plus petite.';
        }
        if ($capacite < 1) {
            return 'La capacité doit être d\'au moins 1 participant.';
        }
        if (Creneau::existeDeja($creneau['id_experimentation'], $debut, $creneau['id_creneau'])) {
            return 'Un autre créneau existe déjà à cette heure pour cette expérimentation.';
        }

        Creneau::modifier($creneau['id_creneau'], $debut, $fin, $capacite);

        if ($debut != $creneau['date_heure_debut']) {
            Notification::envoyer(
                'Votre créneau du ' . $this->dateCourte($creneau['date_heure_debut']) . ' pour « ' . $creneau['titre']
                . ' » est déplacé au ' . $this->dateCourte($debut) . '.',
                Creneau::getParticipants($creneau['id_creneau'])
            );
        }
        return null;
    }

    // supprimer un créneau à venir
    // s'il a des participants (incident, annulation) : motif obligatoire, envoyé aux participants
    private function supprimerCreneau()
    {
        $creneau = Creneau::getParId((int) ($_POST['id_creneau'] ?? 0), $_SESSION['id_utilisateur']);
        if ($creneau == false) {
            return 'Créneau introuvable.';
        }

        $erreur = $this->verifierCreneauModifiable($creneau);
        if ($erreur != null) {
            return $erreur;
        }

        $participants = Creneau::getParticipants($creneau['id_creneau']);
        $motif = trim($_POST['motif'] ?? '');

        if (count($participants) > 0) {
            if ($motif == '') {
                return 'Des participants ont choisi ce créneau : indiquez le motif de l\'annulation.';
            }
            $message = 'Le créneau du ' . $this->dateCourte($creneau['date_heure_debut']) . ' pour « ' . $creneau['titre']
                . ' » est annulé : ' . $motif . '. Vous pouvez choisir un autre créneau.';
            if (mb_strlen($message) > 500) {
                return 'Le motif est trop long.';
            }
            Notification::envoyer($message, $participants);
        }

        Creneau::supprimer($creneau['id_creneau']);
        return null;
    }

    // un créneau passé, ou d'une expérimentation clôturée / archivée, ne change plus
    private function verifierCreneauModifiable($creneau)
    {
        if (strtotime($creneau['date_heure_debut']) <= time()) {
            return 'Ce créneau a déjà commencé : il ne peut plus être modifié.';
        }
        if ($creneau['statut_experimentation'] != 'brouillon' && $creneau['statut_experimentation'] != 'ouverte') {
            return 'L\'expérimentation est clôturée ou archivée : ses créneaux ne peuvent plus être modifiés.';
        }
        return null;
    }

    // boutons d'une ligne "créneau choisi" : valider, refuser, présent, absent
    private function traiterChoix($action)
    {
        $choix = Inscription::getChoixParId((int) ($_POST['id_part_creneau'] ?? 0), $_SESSION['id_utilisateur']);
        if ($choix == false) {
            return 'Choix de créneau introuvable.';
        }

        $commence = strtotime($choix['date_heure_debut']) <= time();
        $date = $this->dateCourte($choix['date_heure_debut']);

        // valider ou refuser un créneau choisi qui n'a pas encore commencé
        if ($action == 'valider_creneau' || $action == 'refuser_creneau') {
            if ($commence || $choix['statut_choix'] != 'choisi') {
                return 'Ce créneau ne peut plus être validé ou refusé.';
            }

            if ($action == 'valider_creneau') {
                Inscription::changerStatutChoix($choix['id_part_creneau'], 'validé');
                $message = 'Votre créneau du ' . $date . ' pour « ' . $choix['titre'] . ' » est confirmé.';
            } else {
                Inscription::changerStatutChoix($choix['id_part_creneau'], 'annulé');
                $message = 'Votre créneau du ' . $date . ' pour « ' . $choix['titre'] . ' » n\'a pas pu être retenu. Choisissez un autre créneau.';
            }
            Notification::envoyer($message, [$choix['id_utilisateur']]);
            return null;
        }

        // présence : seulement quand la séance a commencé
        if ($action == 'present' || $action == 'absent') {
            if (!$commence) {
                return 'La présence se note une fois la séance commencée.';
            }
            if ($action == 'present') {
                Inscription::changerStatutChoix($choix['id_part_creneau'], 'présent');
            } else {
                Inscription::changerStatutChoix($choix['id_part_creneau'], 'absent');
            }
            return null;
        }

        return 'Action inconnue.';
    }

    // bouton "Déclencher" : le participant a fait toutes ses séances
    private function declencherRetribution()
    {
        $inscription = Inscription::getParId((int) ($_POST['id_inscription'] ?? 0), $_SESSION['id_utilisateur']);
        if ($inscription == false) {
            return 'Inscription introuvable.';
        }
        if ($inscription['libelle_retrib'] == 'aucune') {
            return 'Cette expérimentation ne prévoit pas de rétribution.';
        }
        if ($inscription['date_retribution'] != null) {
            return 'La rétribution a déjà été envoyée.';
        }
        if ($inscription['statut_inscription'] != 'validée' || $inscription['nb_presences'] < $inscription['nombre_sessions']) {
            return 'Le participant n\'a pas encore été présent à toutes ses séances.';
        }

        Inscription::declencherRetribution($inscription['id_inscription']);
        Notification::envoyer(
            'Votre rétribution (' . $inscription['libelle_retrib'] . ') pour « ' . $inscription['titre'] . ' » a été envoyée. Merci pour votre participation !',
            [$inscription['id_utilisateur']]
        );
        return null;
    }

    // pourcentages d'âge, de genre, de lunettes et de langues des participants validés
    // un participant inscrit à 2 expérimentations n'est compté qu'une fois
    private function calculerProfils($inscriptions)
    {
        $participants = [];
        foreach ($inscriptions as $inscription) {
            $participants[$inscription['id_participant']] = $inscription;
        }
        $nb = count($participants);

        $ages = [];
        foreach (self::TRANCHES_AGE as $libelle => $max) {
            $ages[$libelle] = 0;
        }
        $genres = [];
        $lunettes = ['Avec lunettes' => 0, 'Sans lunettes' => 0];
        $langues = [];

        foreach ($participants as $p) {
            // âge null = compte anonymisé, il n'entre dans aucune tranche
            if ($p['age'] !== null) {
                foreach (self::TRANCHES_AGE as $libelle => $max) {
                    if ($p['age'] <= $max) {
                        $ages[$libelle]++;
                        break;
                    }
                }
            }

            $genre = self::GENRES[$p['genre']] ?? 'Non précisé';
            $genres[$genre] = ($genres[$genre] ?? 0) + 1;

            if ($p['porte_lunettes'] === 1 || $p['porte_lunettes'] === '1') {
                $lunettes['Avec lunettes']++;
            } elseif ($p['porte_lunettes'] !== null) {
                $lunettes['Sans lunettes']++;
            }

            // langues = "français, anglais" (GROUP_CONCAT de la vue)
            if ($p['langues'] != null) {
                foreach (explode(', ', $p['langues']) as $langue) {
                    $langue = ucfirst($langue);
                    $langues[$langue] = ($langues[$langue] ?? 0) + 1;
                }
            }
        }

        // les langues les plus parlées d'abord, 5 au maximum
        arsort($langues);
        $langues = array_slice($langues, 0, 5, true);

        // on transforme les nombres en pourcentages du nombre de participants
        $profils = ['Âge' => $ages, 'Genre' => $genres, 'Lunettes' => $lunettes, 'Langues parlées' => $langues];
        foreach ($profils as $categorie => $valeurs) {
            foreach ($valeurs as $libelle => $nombre) {
                if ($nb > 0) {
                    $profils[$categorie][$libelle] = round($nombre / $nb * 100);
                } else {
                    $profils[$categorie][$libelle] = 0;
                }
            }
        }

        return ['nb' => $nb, 'categories' => $profils];
    }

    // vrai si $texte est une date qui respecte le format (ex : 'Y-m-d')
    private function dateValide($texte, $format)
    {
        $date = DateTime::createFromFormat($format, $texte);
        return $date != false && $date->format($format) == $texte;
    }

    // '2026-12-03 10:00:00' => '03/12/2026 à 10h00'
    private function dateCourte($date)
    {
        $temps = strtotime($date);
        return date('d/m/Y', $temps) . ' à ' . date('H\hi', $temps);
    }

    // 45000 = erreur prévue par une procédure, son message peut être affiché tel quel
    private function messageErreur($e)
    {
        if ($e->getCode() == '45000') {
            return $e->errorInfo[2];
        }
        return 'L\'action n\'a pas pu être effectuée.';
    }

    // affiche une vue de l'enseignant à l'intérieur du layout
    // $donnees contient les variables à envoyer à la vue
    // $message : message à afficher sans redirection (formulaire avec une erreur)
    private function afficher($page, $vue, $donnees = [], $message = null)
    {
        // transforme ['experimentations' => ...] en variable $experimentations
        extract($donnees);

        // message laissé par la page précédente (après un formulaire), affiché une seule fois
        if (isset($_SESSION['message'])) {
            $message = $_SESSION['message'];
            unset($_SESSION['message']);
        }

        $utilisateur = Utilisateur::getParId($_SESSION['id_utilisateur']);
        $currentPage = $page; // onglet en rouge dans la navbar

        // pastilles : messages non lus et demandes d'inscription à traiter
        $badges = [
            'messagerie' => Notification::nbNonLues($_SESSION['id_utilisateur']),
            'participants' => Inscription::nbEnAttente($_SESSION['id_utilisateur']),
        ];

        $contentView = __DIR__ . '/../views/enseignant/' . $vue . '.php';

        require __DIR__ . '/../views/layout.php';
    }

    // renvoie vers une page, avec un message à afficher ($type = succes ou erreur)
    private function rediriger($page, $type = null, $texte = null)
    {
        if ($texte != null) {
            $_SESSION['message'] = ['type' => $type, 'texte' => $texte];
        }

        header('Location: ' . BASE_URL . '/index.php?page=' . $page);
        exit;
    }
}
