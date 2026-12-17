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
        $filtres = [
            'tout'       => ['label' => 'Tout',       'nombre' => 1482],
            'connexions' => ['label' => 'Connexions', 'nombre' => 640],
            'actions'    => ['label' => 'Actions',    'nombre' => 824],
            'erreurs'    => ['label' => 'Erreurs',    'nombre' => 18],
        ];
        $filtreActif = $_GET['filtre'] ?? 'tout';
        $journaux = [
            [
                'heure'    => '14:32',
                'nom'      => 'Claire Martin',
                'role'     => 'Enseignant-chercheur',
                'action'   => "Validation d'une inscription",
                'ip'       => '192.168.4.21',
                'session'  => '08:42 → en cours',
                'resultat' => 'Succès',
                'type'     => 'succes',
            ],
            [
                'heure'    => '14:05',
                'nom'      => 'Marc Leroy',
                'role'     => 'Enseignant-chercheur',
                'action'   => 'Créneau validé — Salle B-104',
                'ip'       => '192.168.4.10',
                'session'  => '08:05 → en cours',
                'resultat' => 'Succès',
                'type'     => 'succes',
            ],
            [
                'heure'    => '12:47',
                'nom'      => 'Léa Bernard',
                'role'     => 'Participant',
                'action'   => "Réservation d'un créneau",
                'ip'       => '92.184.10.7',
                'session'  => '12:40 → 12:52',
                'resultat' => 'Succès',
                'type'     => 'succes',
            ],
            [
                'heure'    => '11:18',
                'nom'      => 'Julie Moreau',
                'role'     => 'Administrateur',
                'action'   => 'Modification des paramètres',
                'ip'       => '192.168.4.2',
                'session'  => '09:00 → en cours',
                'resultat' => 'Succès',
                'type'     => 'succes',
            ],
            [
                'heure'    => '08:31',
                'nom'      => 'tom.nguyen@exemple.fr',
                'role'     => 'Participant',
                'action'   => 'Connexion — mot de passe incorrect ×5',
                'ip'       => '81.250.3.14',
                'session'  => '—',
                'resultat' => 'Compte bloqué',
                'type'     => 'alerte',
            ],
            [
                'heure'    => '03:12',
                'nom'      => 'inconnu',
                'role'     => '—',
                'action'   => '12 tentatives « admin »',
                'ip'       => '185.220.101.7',
                'session'  => '—',
                'resultat' => 'IP bloquée',
                'type'     => 'alerte',
            ],
            [
                'heure'    => '02:00',
                'nom'      => 'Système',
                'role'     => 'Tâche automatique',
                'action'   => 'Anonymisation RGPD — 4 comptes',
                'ip'       => 'localhost',
                'session'  => '02:00 → 02:01',
                'resultat' => 'Succès',
                'type'     => 'info',
            ],
            [
                'heure'    => '01:45',
                'nom'      => 'Nathalie Bouvier',
                'role'     => 'Enseignant-chercheur',
                'action'   => "Création d'une expérimentation",
                'ip'       => '192.168.4.33',
                'session'  => '01:30 → 01:50',
                'resultat' => 'Succès',
                'type'     => 'succes',
            ],
            [
                'heure'    => '00:12',
                'nom'      => 'hugo.bernard@etu.univ-lemans.fr',
                'role'     => 'Participant',
                'action'   => 'Connexion — mot de passe incorrect ×2',
                'ip'       => '78.192.4.55',
                'session'  => '—',
                'resultat' => 'Échec',
                'type'     => 'alerte',
            ],
        ];

        $parPage  = 7;
        $total    = count($journaux);
        $nbPages  = (int) ceil($total / $parPage);
        $page     = (int) ($_GET['page'] ?? 1);
        $page     = max(1, min($page, $nbPages));

        $debut          = ($page - 1) * $parPage;
        $journauxPage   = array_slice($journaux, $debut, $parPage);
        $currentPage = 'journaux';
        $contentView =  __DIR__ . '/../views/administrateur/admin_journaux.php';
        require __DIR__ . '/../views/layout.php';
    }

    public function utilisateurs(): void
    {

        $utilisateurs = [
            ['prenom' => 'Claire',  'nom' => 'Martin',  'email' => 'claire.martin@univ-lemans.fr',   'role' => 'Enseignant-chercheur', 'equipe' => 'LIUM · IEIAH', 'derniere_connexion' => 'Auj. 08:42', 'statut' => 'actif'],
            ['prenom' => 'Antoine', 'nom' => 'Petit',   'email' => 'antoine.petit@univ-lemans.fr',   'role' => 'Enseignant-chercheur', 'equipe' => 'LIUM · LST',   'derniere_connexion' => 'Auj. 09:10', 'statut' => 'actif'],
            ['prenom' => 'Marc',    'nom' => 'Leroy',   'email' => 'marc.leroy@univ-lemans.fr',      'role' => 'Administrateur',       'equipe' => 'LIUM',         'derniere_connexion' => 'Hier 17:10', 'statut' => 'actif'],
            ['prenom' => 'Léa',     'nom' => 'Bernard', 'email' => 'lea.bernard@etu.univ-lemans.fr', 'role' => 'Participant',          'equipe' => '—',            'derniere_connexion' => 'Auj. 12:40', 'statut' => 'actif'],
            ['prenom' => 'Tom',     'nom' => 'Nguyen',  'email' => 'tom.nguyen@exemple.fr',          'role' => 'Participant',          'equipe' => '—',            'derniere_connexion' => '30 sept.',   'statut' => 'bloque'],
            ['prenom' => 'Hugo',    'nom' => 'Bernard', 'email' => 'hugo.bernard@etu.univ-lemans.fr', 'role' => 'Participant',          'equipe' => '—',            'derniere_connexion' => 'Auj. 07:55', 'statut' => 'actif'],
            ['prenom' => 'Nathalie', 'nom' => 'Bouvier', 'email' => 'nathalie.bouvier@univ-lemans.fr', 'role' => 'Enseignant-chercheur', 'equipe' => 'CREN',         'derniere_connexion' => 'Hier 15:02', 'statut' => 'actif'],
        ];

        $filtres = [
            'tout'        => ['label' => 'Tous',        'role' => null],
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
                if ($filtre['role'] === null || $u['role'] === $filtre['role']) {
                    $filtres[$cle]['nombre']++;
                }
            }
        }

        $roleChoisi = $filtres[$filtreActif]['role'];
        $liste = [];
        foreach ($utilisateurs as $u) {
            if ($roleChoisi === null || $u['role'] === $roleChoisi) {
                $liste[] = $u;
            }
        }

        $parPage = 5;
        $total   = count($liste);
        $nbPages = max(1, (int) ceil($total / $parPage));
        $page    = (int) ($_GET['page'] ?? 1);
        $page    = max(1, min($page, $nbPages));
        $debut   = ($page - 1) * $parPage;
        $utilisateursPage = array_slice($liste, $debut, $parPage);

        $roles = ['Participant', 'Enseignant-chercheur', 'Administrateur'];
        $permissions = [
            "S'inscrire à une expérimentation"         => [true,  false, false],
            'Créer / modifier ses expérimentations'    => [false, true,  false],
            'Gérer les créneaux et les inscriptions'   => [false, true,  false],
            'Consulter les statistiques'               => [false, true,  true],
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
        $parametres = [
            'nom_application'                 => 'Gestion des expérimentations',
            'email_contact'                   => 'experimentations@univ-lemans.fr',
            'delai_annulation_heures'         => 24,
            'nb_max_inscriptions_simultanees' => 5,
            'duree_session_defaut_minutes'    => 30,
            'taille_max_document_mo'          => 10,
        ];

        $currentPage = 'parametres';
        $contentView = __DIR__ . '/../views/administrateur/admin_parametres.php';
        require __DIR__ . '/../views/layout.php';
    }
}
