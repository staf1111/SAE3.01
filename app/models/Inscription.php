<?php

require_once __DIR__ . '/BaseDeDonnees.php';

// inscriptions des participants et créneaux choisis, vus par le responsable de l'expérimentation
class Inscription
{
    // libellé et couleur de chaque statut de choix de créneau
    const STATUTS_CHOIX = [
        'choisi' => ['libelle' => 'À valider', 'couleur' => 'yellow'],
        'validé' => ['libelle' => 'Validé', 'couleur' => 'green'],
        'présent' => ['libelle' => 'Présent', 'couleur' => 'green'],
        'absent' => ['libelle' => 'Absent', 'couleur' => 'red'],
        'annulé' => ['libelle' => 'Annulé', 'couleur' => 'grey'],
    ];

    // inscriptions aux expérimentations de ce responsable (vue v_inscriptions_experimentation)
    // $statut : 'en attente', 'validée'... ou null pour toutes
    // $idExperimentation = 0 : toutes ses expérimentations
    // en plus : le nombre de séances où le participant était présent et la rétribution
    public static function getParResponsable($idResponsable, $statut = null, $idExperimentation = 0)
    {
        $sql = "SELECT v.id_inscription, v.id_experimentation, v.titre, v.id_participant, v.nom, v.prenom,
                       v.age, v.genre, v.porte_lunettes, v.langues, v.statut_inscription, v.date_inscription,
                       v.date_completion_questionnaire, e.nombre_sessions, tr.libelle_retrib, i.date_retribution,
                       (SELECT COUNT(*) FROM PART_CRENEAU pc
                        WHERE pc.id_inscription = v.id_inscription AND pc.statut_choix = 'présent') AS nb_presences
                FROM v_inscriptions_experimentation v
                JOIN EXPERIMENTATION e ON e.id_experimentation = v.id_experimentation
                JOIN TYPE_RETRIBUTION tr ON tr.id_type_retrib = e.id_type_retrib
                JOIN INSCRIPTION i ON i.id_inscription = v.id_inscription
                WHERE v.id_responsable = :id";
        $parametres = ['id' => $idResponsable];

        if ($statut != null) {
            $sql .= ' AND v.statut_inscription = :statut';
            $parametres['statut'] = $statut;
        }
        if ($idExperimentation > 0) {
            $sql .= ' AND v.id_experimentation = :exp';
            $parametres['exp'] = $idExperimentation;
        }
        $sql .= ' ORDER BY v.date_inscription DESC';

        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    // nombre de demandes en attente (pastille de l'onglet Participants)
    public static function nbEnAttente($idResponsable)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare("
            SELECT COUNT(*) FROM v_inscriptions_experimentation
            WHERE id_responsable = :id AND statut_inscription = 'en attente'
        ");
        $requete->execute(['id' => $idResponsable]);

        return $requete->fetchColumn();
    }

    // une inscription, seulement si elle concerne une expérimentation de ce responsable
    public static function getParId($idInscription, $idResponsable)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare("
            SELECT i.id_inscription, i.id_utilisateur, i.statut_inscription, i.date_retribution,
                   e.titre, e.nombre_sessions, tr.libelle_retrib,
                   (SELECT COUNT(*) FROM PART_CRENEAU pc
                    WHERE pc.id_inscription = i.id_inscription AND pc.statut_choix = 'présent') AS nb_presences
            FROM INSCRIPTION i
            JOIN EXPERIMENTATION e ON e.id_experimentation = i.id_experimentation
            JOIN TYPE_RETRIBUTION tr ON tr.id_type_retrib = e.id_type_retrib
            WHERE i.id_inscription = :id AND e.id_utilisateur = :responsable
        ");
        $requete->execute(['id' => $idInscription, 'responsable' => $idResponsable]);

        return $requete->fetch();
    }

    // $decision vaut 'validée' ou 'refusée'
    // la procédure vérifie que l'utilisateur est le responsable, puis prévient le participant (notification)
    public static function decider($idInscription, $idResponsable, $decision)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('CALL ps_valider_inscription(:inscription, :responsable, :decision)');
        $requete->execute([
            'inscription' => $idInscription,
            'responsable' => $idResponsable,
            'decision' => $decision,
        ]);
        $requete->closeCursor();
    }

    // créneaux choisis par les participants (sans les choix annulés)
    // $idExperimentation = 0 : toutes les expérimentations du responsable
    public static function getChoix($idResponsable, $idExperimentation = 0)
    {
        $sql = "SELECT pc.id_part_creneau, pc.statut_choix, c.date_heure_debut, c.date_heure_fin,
                       e.titre, e.id_experimentation, u.nom, u.prenom
                FROM PART_CRENEAU pc
                JOIN CRENEAU c ON c.id_creneau = pc.id_creneau
                JOIN INSCRIPTION i ON i.id_inscription = pc.id_inscription
                JOIN EXPERIMENTATION e ON e.id_experimentation = i.id_experimentation
                JOIN UTILISATEUR u ON u.id_utilisateur = i.id_utilisateur
                WHERE e.id_utilisateur = :id AND pc.statut_choix <> 'annulé'";
        $parametres = ['id' => $idResponsable];

        if ($idExperimentation > 0) {
            $sql .= ' AND e.id_experimentation = :exp';
            $parametres['exp'] = $idExperimentation;
        }
        $sql .= ' ORDER BY c.date_heure_debut DESC, u.nom';

        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    // un choix de créneau, seulement s'il concerne une expérimentation de ce responsable
    public static function getChoixParId($idPartCreneau, $idResponsable)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            SELECT pc.id_part_creneau, pc.statut_choix, c.date_heure_debut, e.titre, i.id_utilisateur
            FROM PART_CRENEAU pc
            JOIN CRENEAU c ON c.id_creneau = pc.id_creneau
            JOIN INSCRIPTION i ON i.id_inscription = pc.id_inscription
            JOIN EXPERIMENTATION e ON e.id_experimentation = i.id_experimentation
            WHERE pc.id_part_creneau = :id AND e.id_utilisateur = :responsable
        ');
        $requete->execute(['id' => $idPartCreneau, 'responsable' => $idResponsable]);

        return $requete->fetch();
    }

    // validé, annulé (refus), présent ou absent
    public static function changerStatutChoix($idPartCreneau, $statut)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('UPDATE PART_CRENEAU SET statut_choix = :statut WHERE id_part_creneau = :id');
        $requete->execute(['statut' => $statut, 'id' => $idPartCreneau]);
    }

    // la rétribution est envoyée : on note la date
    public static function declencherRetribution($idInscription)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('UPDATE INSCRIPTION SET date_retribution = NOW() WHERE id_inscription = :id');
        $requete->execute(['id' => $idInscription]);
    }
}
