<?php

require_once __DIR__ . '/BaseDeDonnees.php';

// créneaux (planning) des expérimentations, vus par leur responsable
class Creneau
{
    // créneaux des expérimentations du responsable, avec le remplissage (vue v_remplissage_creneaux)
    // $idExperimentation = 0 : toutes ses expérimentations
    public static function getParResponsable($idResponsable, $idExperimentation = 0)
    {
        $sql = 'SELECT v.id_creneau, v.id_experimentation, v.titre, v.date_heure_debut, v.date_heure_fin,
                       v.capacite_maximale, v.nb_participants, v.places_restantes, e.statut_experimentation
                FROM v_remplissage_creneaux v
                JOIN EXPERIMENTATION e ON e.id_experimentation = v.id_experimentation
                WHERE v.id_responsable = :id';
        $parametres = ['id' => $idResponsable];

        if ($idExperimentation > 0) {
            $sql .= ' AND v.id_experimentation = :exp';
            $parametres['exp'] = $idExperimentation;
        }
        $sql .= ' ORDER BY v.date_heure_debut';

        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    // un créneau, seulement s'il appartient à une expérimentation de ce responsable (false sinon)
    public static function getParId($idCreneau, $idResponsable)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            SELECT v.*, e.statut_experimentation, e.duree_session, e.date_debut, e.date_fin
            FROM v_remplissage_creneaux v
            JOIN EXPERIMENTATION e ON e.id_experimentation = v.id_experimentation
            WHERE v.id_creneau = :id AND v.id_responsable = :responsable
        ');
        $requete->execute(['id' => $idCreneau, 'responsable' => $idResponsable]);

        return $requete->fetch();
    }

    // ajout par la procédure : elle vérifie le responsable, le statut, la période
    // et calcule l'heure de fin avec la durée d'une session
    public static function ajouter($idResponsable, $idExperimentation, $debut, $capacite)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('CALL ps_ajouter_creneau(:responsable, :exp, :debut, :capacite)');
        $requete->execute([
            'responsable' => $idResponsable,
            'exp' => $idExperimentation,
            'debut' => $debut,
            'capacite' => $capacite,
        ]);
        $requete->closeCursor();
    }

    // y a-t-il déjà un autre créneau à cette heure dans la même expérimentation ?
    public static function existeDeja($idExperimentation, $debut, $idCreneauIgnore)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            SELECT COUNT(*) FROM CRENEAU
            WHERE id_experimentation = :exp AND date_heure_debut = :debut AND id_creneau <> :id
        ');
        $requete->execute(['exp' => $idExperimentation, 'debut' => $debut, 'id' => $idCreneauIgnore]);

        return $requete->fetchColumn() > 0;
    }

    public static function modifier($idCreneau, $debut, $fin, $capacite)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            UPDATE CRENEAU
            SET date_heure_debut = :debut, date_heure_fin = :fin, capacite_maximale = :capacite
            WHERE id_creneau = :id
        ');
        $requete->execute(['debut' => $debut, 'fin' => $fin, 'capacite' => $capacite, 'id' => $idCreneau]);
    }

    // id des participants qui ont encore ce créneau (choisi ou validé), pour les prévenir
    public static function getParticipants($idCreneau)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare("
            SELECT i.id_utilisateur
            FROM PART_CRENEAU pc
            JOIN INSCRIPTION i ON i.id_inscription = pc.id_inscription
            WHERE pc.id_creneau = :id AND pc.statut_choix IN ('choisi', 'validé')
        ");
        $requete->execute(['id' => $idCreneau]);

        return $requete->fetchAll(PDO::FETCH_COLUMN);
    }

    // suppression d'un créneau à venir
    // les choix des participants sont supprimés avec (ils sont prévenus avant par le contrôleur)
    public static function supprimer($idCreneau)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $bdd->beginTransaction();
        try {
            $requete = $bdd->prepare('DELETE FROM PART_CRENEAU WHERE id_creneau = :id');
            $requete->execute(['id' => $idCreneau]);

            $requete = $bdd->prepare('DELETE FROM CRENEAU WHERE id_creneau = :id');
            $requete->execute(['id' => $idCreneau]);

            $bdd->commit();
        } catch (PDOException $e) {
            $bdd->rollBack();
            throw $e;
        }
    }
}
