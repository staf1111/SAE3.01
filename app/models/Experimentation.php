<?php

require_once __DIR__ . '/BaseDeDonnees.php';

class Experimentation
{
    // libellé et couleur affichés pour chaque statut de la base
    const STATUTS = [
        'ouverte' => ['libelle' => 'En cours', 'couleur' => 'green'],
        'brouillon' => ['libelle' => 'Brouillon', 'couleur' => 'grey'],
        'clôturée' => ['libelle' => 'Clôturée', 'couleur' => 'yellow'],
        'archivée' => ['libelle' => 'Archivée', 'couleur' => 'grey'],
    ];

    // restrictions possibles (la valeur est celle enregistrée dans la base)
    const GENRES = [
        'femme' => 'Femmes uniquement',
        'homme' => 'Hommes uniquement',
    ];

    const LUNETTES = [
        '1' => 'Porte des lunettes',
        '0' => 'Ne porte pas de lunettes',
    ];

    // expérimentations dont l'utilisateur est responsable, de la plus récente à la plus ancienne
    // pour chacune on calcule aussi :
    // - nb_inscrits : inscriptions en attente ou validées (pas les refusées)
    // - nb_inscriptions : toutes les inscriptions (pour savoir si on peut la supprimer)
    // - capacite : total des places de tous ses créneaux
    // - prochain_creneau : date du premier créneau qui n'a pas encore commencé
    public static function getParResponsable($idResponsable)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare("
            SELECT e.id_experimentation, e.titre, e.statut_experimentation,
                (SELECT COUNT(*) FROM INSCRIPTION i
                 WHERE i.id_experimentation = e.id_experimentation
                 AND i.statut_inscription <> 'refusée') AS nb_inscrits,
                (SELECT COUNT(*) FROM INSCRIPTION i
                 WHERE i.id_experimentation = e.id_experimentation) AS nb_inscriptions,
                (SELECT SUM(c.capacite_maximale) FROM CRENEAU c
                 WHERE c.id_experimentation = e.id_experimentation) AS capacite,
                (SELECT MIN(c.date_heure_debut) FROM CRENEAU c
                 WHERE c.id_experimentation = e.id_experimentation
                 AND c.date_heure_debut > NOW()) AS prochain_creneau
            FROM EXPERIMENTATION e
            WHERE e.id_utilisateur = :id
            ORDER BY e.date_creation DESC
        ");
        $requete->execute(['id' => $idResponsable]);

        return $requete->fetchAll();
    }

    // renvoie toutes les informations d'une expérimentation, si elle appartient bien à ce responsable
    // (false sinon, par exemple si quelqu'un change l'id dans l'URL)
    public static function getParId($idExperimentation, $idResponsable)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            SELECT e.*, tr.libelle_retrib, eq.nom_equipe, m.titre_modele, l.libelle_langue,
                (SELECT COUNT(*) FROM CRENEAU c
                 WHERE c.id_experimentation = e.id_experimentation) AS nb_creneaux,
                (SELECT COUNT(*) FROM INSCRIPTION i
                 WHERE i.id_experimentation = e.id_experimentation) AS nb_inscriptions,
                (SELECT MIN(c.date_heure_debut) FROM CRENEAU c
                 WHERE c.id_experimentation = e.id_experimentation) AS premier_creneau,
                (SELECT MAX(c.date_heure_fin) FROM CRENEAU c
                 WHERE c.id_experimentation = e.id_experimentation) AS dernier_creneau
            FROM EXPERIMENTATION e
            JOIN TYPE_RETRIBUTION tr ON tr.id_type_retrib = e.id_type_retrib
            JOIN EQUIPE eq ON eq.id_equipe = e.id_equipe
            LEFT JOIN MODELE m ON m.id_modele = e.id_modele
            LEFT JOIN LANGUE l ON l.id_langue = e.id_langue_requise
            WHERE e.id_experimentation = :id AND e.id_utilisateur = :responsable
        ');
        $requete->execute(['id' => $idExperimentation, 'responsable' => $idResponsable]);

        return $requete->fetch();
    }

    // id et titre des expérimentations du responsable (pour les listes déroulantes)
    // $seulementModifiables = true : seulement les brouillons et celles en cours
    public static function getListe($idResponsable, $seulementModifiables = false)
    {
        $sql = 'SELECT id_experimentation, titre, statut_experimentation, duree_session
                FROM EXPERIMENTATION
                WHERE id_utilisateur = :id';
        if ($seulementModifiables) {
            $sql .= " AND statut_experimentation IN ('brouillon', 'ouverte')";
        }
        $sql .= ' ORDER BY titre';

        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare($sql);
        $requete->execute(['id' => $idResponsable]);

        return $requete->fetchAll();
    }

    // création par la procédure (elle vérifie l'équipe, les dates, le modèle...)
    // puis on enregistre les restrictions, qui ne sont pas dans la procédure
    // renvoie l'id de la nouvelle expérimentation
    public static function creer($idResponsable, $donnees)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('CALL ps_creer_experimentation(:responsable, :equipe, :titre, :description,
            :debut, :fin, :duree, :sessions, :retribution, :modele)');
        $requete->execute([
            'responsable' => $idResponsable,
            'equipe' => $donnees['id_equipe'],
            'titre' => $donnees['titre'],
            'description' => $donnees['description'],
            'debut' => $donnees['date_debut'],
            'fin' => $donnees['date_fin'],
            'duree' => $donnees['duree_session'],
            'sessions' => $donnees['nombre_sessions'],
            'retribution' => $donnees['id_type_retrib'],
            'modele' => $donnees['id_modele'],
        ]);

        // la procédure renvoie l'id créé : on le lit avant de libérer le résultat
        $resultat = $requete->fetch();
        $requete->closeCursor();

        $idExperimentation = $resultat['id_experimentation'];
        self::modifierRestrictions($idExperimentation, $donnees);

        return $idExperimentation;
    }

    // modification d'une expérimentation existante (brouillon ou en cours)
    // les vérifications sont faites avant, dans le contrôleur
    public static function modifier($idExperimentation, $donnees)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            UPDATE EXPERIMENTATION
            SET titre = :titre, description_experimentation = :description,
                date_debut = :debut, date_fin = :fin,
                duree_session = :duree, nombre_sessions = :sessions,
                id_type_retrib = :retribution, id_equipe = :equipe
            WHERE id_experimentation = :id
        ');
        $requete->execute([
            'titre' => $donnees['titre'],
            'description' => $donnees['description'],
            'debut' => $donnees['date_debut'],
            'fin' => $donnees['date_fin'],
            'duree' => $donnees['duree_session'],
            'sessions' => $donnees['nombre_sessions'],
            'retribution' => $donnees['id_type_retrib'],
            'equipe' => $donnees['id_equipe'],
            'id' => $idExperimentation,
        ]);

        self::modifierRestrictions($idExperimentation, $donnees);
    }

    // null dans une restriction = tout le monde peut s'inscrire
    public static function modifierRestrictions($idExperimentation, $donnees)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            UPDATE EXPERIMENTATION
            SET genre_requis = :genre, lunettes_requises = :lunettes, id_langue_requise = :langue
            WHERE id_experimentation = :id
        ');
        $requete->execute([
            'genre' => $donnees['genre_requis'],
            'lunettes' => $donnees['lunettes_requises'],
            'langue' => $donnees['id_langue_requise'],
            'id' => $idExperimentation,
        ]);
    }

    public static function changerStatut($idExperimentation, $nouveauStatut)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('UPDATE EXPERIMENTATION SET statut_experimentation = :statut WHERE id_experimentation = :id');
        $requete->execute(['statut' => $nouveauStatut, 'id' => $idExperimentation]);
    }

    // suppression d'un brouillon sans inscription (vérifié dans le contrôleur)
    // on supprime d'abord ce qui dépend de l'expérimentation (clés étrangères)
    // transaction : soit tout est supprimé, soit rien
    public static function supprimer($idExperimentation)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $bdd->beginTransaction();
        try {
            $requete = $bdd->prepare('DELETE FROM DOCUMENT WHERE id_experimentation = :id');
            $requete->execute(['id' => $idExperimentation]);

            $requete = $bdd->prepare('DELETE FROM CRENEAU WHERE id_experimentation = :id');
            $requete->execute(['id' => $idExperimentation]);

            $requete = $bdd->prepare('DELETE FROM EXPERIMENTATION WHERE id_experimentation = :id');
            $requete->execute(['id' => $idExperimentation]);

            $bdd->commit();
        } catch (PDOException $e) {
            $bdd->rollBack();
            throw $e;
        }
    }

    // ===== listes pour le formulaire de création / modification =====

    // équipes dont l'enseignant fait partie (il ne peut créer que dans ses équipes)
    public static function getEquipes($idUtilisateur)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            SELECT eq.id_equipe, eq.nom_equipe, l.nom_labo
            FROM FAIRE_PARTIE fp
            JOIN EQUIPE eq ON eq.id_equipe = fp.id_equipe
            JOIN LABORATOIRE l ON l.id_labo = eq.id_labo
            WHERE fp.id_utilisateur = :id
            ORDER BY eq.nom_equipe
        ');
        $requete->execute(['id' => $idUtilisateur]);

        return $requete->fetchAll();
    }

    // modèles utilisables : les globaux + les modèles personnels de l'enseignant
    public static function getModeles($idUtilisateur)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare("
            SELECT id_modele, titre_modele, description_modele, type_modele
            FROM MODELE
            WHERE type_modele = 'global' OR id_utilisateur = :id
            ORDER BY type_modele, titre_modele
        ");
        $requete->execute(['id' => $idUtilisateur]);

        return $requete->fetchAll();
    }

    public static function getTypesRetribution()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query('SELECT id_type_retrib, libelle_retrib FROM TYPE_RETRIBUTION ORDER BY id_type_retrib');

        return $requete->fetchAll();
    }

    public static function getLangues()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query('SELECT id_langue, libelle_langue FROM LANGUE ORDER BY libelle_langue');

        return $requete->fetchAll();
    }
}
