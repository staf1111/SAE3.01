<?php
class AdministrateurController
{

    public function statistiques(): void
    {
        require_once __DIR__ . '/../models/Statistique.php';
        require_once __DIR__ . '/../models/Rgpd.php';

        $stats = [
            'comptes_actifs'   => Statistique::getComptesActifs(),
            'connexions_jour'  => Statistique::getComptesActifsToday(),
            'moyenne_jour'     => Statistique::getMoyenneConnexions(),
            'echecs_24h'       => Statistique::getConnexionEchec(),
            'comptes_bloques'  => Statistique::getComptesDesactives(),
            'a_anonymiser' => count(Rgpd::recupererDemande()),
        ];
        $connexionsParJour       = Statistique::getConnexionsParJour();
        $comptesParRole          = Statistique::getComptesParRole();
        $compte_connexion_echoue = Statistique::getEchecsRecents();

        $currentPage = 'statistiques';
        $contentView = __DIR__ . '/../views/administrateur/admin_statistiques.php';
        require __DIR__ . '/../views/layout.php';
    }

    public function journaux(): void
    {
        require_once __DIR__ . '/../models/Journal.php';

        $onglets = [
            'tout'     => 'Tout',
            'reussies' => 'Connexions réussies',
            'echecs'   => 'Échecs',
            'en_cours' => 'Sessions en cours',
        ];
        $rolesPossibles = ['Participant', 'Enseignant-chercheur', 'Administrateur'];

        $filtreActif = $_GET['filtre'] ?? 'tout';
        if (!isset($onglets[$filtreActif])) {
            $filtreActif = 'tout';
        }

        $role = $_GET['role'] ?? '';
        if (!in_array($role, $rolesPossibles)) {
            $role = '';
        }

        $recherche = trim($_GET['q'] ?? '');

        $filtres = [];
        foreach ($onglets as $cle => $libelle) {
            $filtres[$cle] = [
                'label'  => $libelle,
                'nombre' => Journal::compter(['etat' => $cle, 'recherche' => $recherche, 'role' => $role]),
            ];
        }

        $criteres = ['etat' => $filtreActif, 'recherche' => $recherche, 'role' => $role];

        $parPage = 10;
        $total   = $filtres[$filtreActif]['nombre'];
        $nbPages = max(1, (int) ceil($total / $parPage));
        $page    = (int) ($_GET['p'] ?? 1);
        $page    = max(1, min($page, $nbPages));
        $debut   = ($page - 1) * $parPage;

        $journauxPage = Journal::getPage($criteres, $parPage, $debut);

        $currentPage = 'journaux';
        $contentView = __DIR__ . '/../views/administrateur/admin_journaux.php';
        require __DIR__ . '/../views/layout.php';
    }

    public function utilisateurs(): void
    {
        require_once __DIR__ . '/../models/GestionUtilisateurs.php';

        $idAdmin = $_SESSION['id_utilisateur'];
        $rolesBase = GestionUtilisateurs::getRoles();

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $idUtilisateur = (int) ($_POST['id_utilisateur'] ?? 0);

            if (isset($_POST['changer_statut'])) {
                $statut = $_POST['changer_statut'] == 'desactiver' ? 'désactivé' : 'actif';
                if ($idUtilisateur == $idAdmin) {
                    $_SESSION['message'] = ['type' => 'erreur', 'texte' => 'Vous ne pouvez pas désactiver votre propre compte.'];
                } else {
                    GestionUtilisateurs::changerStatut($idUtilisateur, $statut);
                    $_SESSION['message'] = ['type' => 'succes', 'texte' => $statut == 'actif' ? 'Compte réactivé.' : 'Compte désactivé.'];
                }
            }

            if (isset($_POST['action_role'])) {
                try {
                    GestionUtilisateurs::gererRole($idAdmin, $idUtilisateur, (int) $_POST['id_role'], $_POST['action_role']);
                    $_SESSION['message'] = ['type' => 'succes', 'texte' => $_POST['action_role'] == 'ajouter' ? 'Rôle ajouté.' : 'Rôle retiré.'];
                } catch (PDOException $e) {
                    $_SESSION['message'] = ['type' => 'erreur', 'texte' => $e->errorInfo[2] ?? 'Erreur lors du changement de rôle.'];
                }
            }

            if (isset($_POST['creer_utilisateur'])) {
                $nom    = trim($_POST['nom'] ?? '');
                $prenom = trim($_POST['prenom'] ?? '');
                $email  = trim($_POST['email'] ?? '');
                $mdp    = $_POST['mot_de_passe'] ?? '';
                $idRole = (int) ($_POST['id_role'] ?? 0);

                if ($nom == '' || $prenom == '' || mb_strlen($nom) > 50 || mb_strlen($prenom) > 50 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $_SESSION['message'] = ['type' => 'erreur', 'texte' => 'Nom, prénom (50 caractères max) et e-mail valide obligatoires.'];
                } elseif (mb_strlen($mdp) < 8) {
                    $_SESSION['message'] = ['type' => 'erreur', 'texte' => 'Le mot de passe doit faire au moins 8 caractères.'];
                } elseif (!isset($rolesBase[$idRole])) {
                    $_SESSION['message'] = ['type' => 'erreur', 'texte' => 'Rôle invalide.'];
                } else {
                    try {
                        GestionUtilisateurs::creer($nom, $prenom, $email, $mdp, $idRole);
                        $_SESSION['message'] = ['type' => 'succes', 'texte' => 'Compte créé.'];
                    } catch (PDOException $e) {
                        $_SESSION['message'] = ['type' => 'erreur', 'texte' => 'Cette adresse e-mail est déjà utilisée.'];
                    }
                }
            }

            $filtre = urlencode($_GET['filtre'] ?? 'tout');
            $p = (int) ($_GET['p'] ?? 1);
            header('Location: ' . BASE_URL . '/index.php?page=admin-utilisateurs&filtre=' . $filtre . '&p=' . $p);
            exit;
        }

        $message = $_SESSION['message'] ?? null;
        unset($_SESSION['message']);

        $utilisateurs = GestionUtilisateurs::getTous();

        $filtres = [
            'tout'        => ['label' => 'Tous',         'role' => null],
            'participant' => ['label' => 'Participants', 'role' => 'Participant'],
            'enseignant'  => ['label' => 'Enseignants',  'role' => 'Enseignant-chercheur'],
            'admin'       => ['label' => 'Admins',       'role' => 'Administrateur'],
        ];

        $filtreActif = $_GET['filtre'] ?? 'tout';
        if (!isset($filtres[$filtreActif])) {
            $filtreActif = 'tout';
        }

        foreach ($filtres as $cle => $filtre) {
            $filtres[$cle]['nombre'] = 0;
            foreach ($utilisateurs as $u) {
                if ($filtre['role'] === null || in_array($filtre['role'], explode(', ', $u['roles']))) {
                    $filtres[$cle]['nombre']++;
                }
            }
        }

        $roleChoisi = $filtres[$filtreActif]['role'];
        $liste = [];
        foreach ($utilisateurs as $u) {
            if ($roleChoisi === null || in_array($roleChoisi, explode(', ', $u['roles']))) {
                $liste[] = $u;
            }
        }

        $parPage = 8;
        $total   = count($liste);
        $nbPages = max(1, (int) ceil($total / $parPage));
        $page    = (int) ($_GET['p'] ?? 1);
        $page    = max(1, min($page, $nbPages));
        $debut   = ($page - 1) * $parPage;
        $utilisateursPage = array_slice($liste, $debut, $parPage);

        $roles = ['Participant', 'Enseignant-chercheur', 'Administrateur'];
        $permissions = [
            "S'inscrire à une expérimentation"          => [true,  false, false],
            'Créer / modifier ses expérimentations'     => [false, true,  false],
            'Gérer les créneaux et les inscriptions'    => [false, true,  false],
            'Consulter les statistiques'                => [false, true,  true],
            'Gérer les comptes, paramètres et journaux' => [false, false, true],
        ];

        $currentPage = 'utilisateurs';
        $contentView = __DIR__ . '/../views/administrateur/admin_utilisateurs.php';
        require __DIR__ . '/../views/layout.php';
    }

    public function profil(): void
    {
        require_once __DIR__ . '/../models/Participant.php';
        require_once __DIR__ . '/../models/AdministrateurProfil.php';
        require_once __DIR__ . '/../models/Statistique.php';
        require_once __DIR__ . '/../models/Rgpd.php';

        $idAdmin = $_SESSION['id_utilisateur'];
        $genres = [
            'femme'       => 'Femme',
            'homme'       => 'Homme',
            'autre'       => 'Autre',
            'non précisé' => 'Ne souhaite pas répondre',
        ];

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $prenom    = trim($_POST['prenom'] ?? '');
            $nom       = trim($_POST['nom'] ?? '');
            $email     = trim($_POST['email'] ?? '');
            $naissance = $_POST['naissance'] ?? '';
            $genre     = isset($genres[$_POST['genre'] ?? '']) ? $_POST['genre'] : '';

            if ($prenom == '' || $nom == '' || mb_strlen($prenom) > 50 || mb_strlen($nom) > 50 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['message'] = ['type' => 'erreur', 'texte' => 'Prénom, nom (50 caractères max) et e-mail valide obligatoires.'];
            } else {
                try {
                    AdministrateurProfil::modifierProfil($idAdmin, $prenom, $nom, $email, $naissance, $genre);
                    $_SESSION['prenom'] = $prenom;
                    $_SESSION['nom'] = $nom;
                    $_SESSION['message'] = ['type' => 'succes', 'texte' => 'Profil enregistré.'];
                } catch (PDOException $e) {
                    $_SESSION['message'] = ['type' => 'erreur', 'texte' => 'Cette adresse e-mail est déjà utilisée.'];
                }
            }
            header('Location: ' . BASE_URL . '/index.php?page=admin-profil');
            exit;
        }

        $message = $_SESSION['message'] ?? null;
        unset($_SESSION['message']);

        $utilisateur = Participant::getProfil($idAdmin);
        $connexion = AdministrateurProfil::getDerniereConnexion($idAdmin);

        $profil = [
            'prenom'             => $utilisateur['prenom'],
            'nom'                => $utilisateur['nom'],
            'email'              => $utilisateur['email'],
            'naissance'          => $utilisateur['date_naissance'] ?? '',
            'genre'              => $utilisateur['genre'] ?? '',
            'derniere_connexion' => $connexion['date_connexion'] ?? '—',
            'derniere_ip'        => $connexion['adresse_ip'] ?? '—',
        ];

        $resume = [
            'comptes_geres'       => Statistique::getComptesActifs(),
            'demandes_en_attente' => count(Rgpd::recupererDemande()),
        ];

        $alertes = [
            'echecs_connexion' => true,
            'demandes_rgpd'    => true,
            'rapport_hebdo'    => false,
        ];

        $langue = 'Français';

        $currentPage = 'profil';
        $contentView = __DIR__ . '/../views/administrateur/admin_profil.php';
        require __DIR__ . '/../views/layout.php';
    }

    public function dashboard(): void
    {
        require_once __DIR__ . '/../models/Statistique.php';
        require_once __DIR__ . '/../models/Rgpd.php';
        require_once __DIR__ . '/../models/ModelesGlobaux.php';

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            if (isset($_POST['creer_modele']) && trim($_POST['titre'] ?? '') != '') {
                Modele::creer(trim($_POST['titre']), trim($_POST['description'] ?? ''), $_SESSION['id_utilisateur']);
                $_SESSION['message'] = ['type' => 'succes', 'texte' => 'Modèle créé.'];
            }
            if (isset($_POST['supprimer_modele'])) {
                if (Modele::supprimer($_POST['id_modele'])) {
                    $_SESSION['message'] = ['type' => 'succes', 'texte' => 'Modèle supprimé.'];
                } else {
                    $_SESSION['message'] = ['type' => 'erreur', 'texte' => 'Ce modèle est utilisé par une expérimentation : impossible de le supprimer.'];
                }
            }
            if (isset($_POST['decision_rgpd'])) {
                $decision = $_POST['decision_rgpd'] == 'accepter' ? 'traitée' : 'rejetée';
                try {
                    Rgpd::traiterDemande($_POST['id_demande'], $_SESSION['id_utilisateur'], $decision);
                    $texte = $decision == 'traitée' ? 'Demande acceptée : le compte a été anonymisé.' : 'Demande refusée.';
                    $_SESSION['message'] = ['type' => 'succes', 'texte' => $texte];
                } catch (PDOException $e) {
                    $_SESSION['message'] = ['type' => 'erreur', 'texte' => $e->errorInfo[2] ?? 'Erreur lors du traitement.'];
                }
            }
            header('Location: ' . BASE_URL . '/index.php?page=admin-dashboard');
            exit;
        }

        $message = $_SESSION['message'] ?? null;
        unset($_SESSION['message']);

        $demandesRgpd = Rgpd::recupererDemande();

        $chiffres = [
            [
                'valeur'  => Statistique::getComptesActifs(),
                'texte'   => 'Comptes actifs',
                'detail'  => 'comptes en activité',
                'couleur' => 'green',
            ],
            [
                'valeur'  => Statistique::getConnexionEchec(),
                'texte'   => 'Échecs de connexion (24 h)',
                'detail'  => Statistique::getComptesDesactives() . ' comptes désactivés',
                'couleur' => 'red',
            ],
            [
                'valeur'  => count($demandesRgpd),
                'texte'   => 'Demandes RGPD à traiter',
                'detail'  => 'suppression / anonymisation',
                'couleur' => 'red',
            ],
            [
                'valeur'  => Statistique::getNombreModelesGlobaux(),
                'texte'   => 'Modèles globaux',
                'detail'  => "d'expérimentations",
                'couleur' => '',
            ],
        ];

        $raccourcis = [
            ['titre' => 'Comptes utilisateurs',  'texte' => 'Créer, modifier ou supprimer un compte',    'lien' => BASE_URL . '/index.php?page=admin-utilisateurs'],
            ['titre' => 'Rôles et permissions',  'texte' => 'Attribuer les rôles et régler les droits',   'lien' => BASE_URL . '/index.php?page=admin-utilisateurs#permissions'],
            ['titre' => 'Paramètres',            'texte' => "Règles d'inscription, rétributions",         'lien' => BASE_URL . '/index.php?page=admin-parametres'],
            ['titre' => 'Applications externes', 'texte' => 'Connexion à LimeSurvey',                     'lien' => BASE_URL . '/index.php?page=admin-parametres#limesurvey'],
            ['titre' => "Journaux d'activité",   'texte' => 'Consulter les connexions et actions (logs)', 'lien' => BASE_URL . '/index.php?page=admin-journaux'],
            ['titre' => 'Modèles globaux',       'texte' => "Gérer les modèles d'expérimentations",       'lien' => '#modeles'],
            ['titre' => 'Conformité RGPD',       'texte' => 'Consentements, anonymisation, archivage',    'lien' => '#rgpd'],
            ['titre' => 'Statistiques',          'texte' => "Activité de l'application",                  'lien' => BASE_URL . '/index.php?page=admin-statistiques'],
        ];

        $evenements = Statistique::getEchecsRecents();

        $modeles = Modele::getGlobaux();

        $currentPage = 'dashboard';
        $contentView = __DIR__ . '/../views/administrateur/admin_dashboard.php';
        require __DIR__ . '/../views/layout.php';
    }

    public function parametres(): void
    {
        require_once __DIR__ . '/../models/Parametre.php';

        $libelles = [
            'nom_application'                  => "Nom de l'application",
            'email_contact'                    => 'E-mail de contact',
            'langue_defaut'                    => 'Langue par défaut',
            'delai_annulation_heures'          => "Délai d'annulation",
            'nb_max_inscriptions_simultanees'  => 'Inscriptions simultanées max.',
            'duree_session_defaut_minutes'     => 'Durée de session par défaut',
            'validation_inscription_defaut'    => 'Validation des inscriptions',
            'taille_max_document_mo'           => 'Taille max. des documents',
            'duree_conservation_journal_jours' => 'Conservation des journaux',
            'url_limesurvey'                   => 'Adresse LimeSurvey',
        ];

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $actuels = Parametre::getTous();
            $erreurs = [];
            $nbModifies = 0;

            foreach ($libelles as $cle => $libelle) {
                if (!isset($_POST[$cle])) {
                    continue;
                }
                $valeur = trim($_POST[$cle]);
                if ($valeur === ($actuels[$cle] ?? null)) {
                    continue;
                }
                try {
                    Parametre::modifier($_SESSION['id_utilisateur'], $cle, $valeur);
                    $nbModifies++;
                } catch (PDOException $e) {
                    $erreurs[] = $libelle . ' : ' . ($e->errorInfo[2] ?? 'valeur refusée.');
                }
            }

            if (!empty($erreurs)) {
                $_SESSION['message'] = ['type' => 'erreur', 'texte' => implode(' ', $erreurs)];
            } elseif ($nbModifies == 0) {
                $_SESSION['message'] = ['type' => 'succes', 'texte' => 'Aucune modification.'];
            } else {
                $_SESSION['message'] = ['type' => 'succes', 'texte' => 'Paramètres enregistrés.'];
            }

            header('Location: ' . BASE_URL . '/index.php?page=admin-parametres');
            exit;
        }

        $message = $_SESSION['message'] ?? null;
        unset($_SESSION['message']);

        $parametres = Parametre::getTous();

        $currentPage = 'parametres';
        $contentView = __DIR__ . '/../views/administrateur/admin_parametres.php';
        require __DIR__ . '/../views/layout.php';
    }
}
