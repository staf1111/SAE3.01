<?php

require_once __DIR__ . '/BaseDeDonnees.php';

// chiffres de la page Statistiques de l'enseignant-chercheur
// (la classe Statistique est déjà utilisée par l'administrateur)
class StatistiqueEnseignant
{
    // une ligne par expérimentation du responsable avec tous ses chiffres
    // $idExperimentation = 0 : toutes ses expérimentations
    // les présents / absents viennent de la vue v_suivi_presences
    public static function getParExperimentation($idResponsable, $idExperimentation = 0)
    {
        $sql = "SELECT e.id_experimentation, e.titre, e.statut_experimentation,
                    (SELECT COUNT(*) FROM INSCRIPTION i
                     WHERE i.id_experimentation = e.id_experimentation AND i.statut_inscription = 'validée') AS nb_validees,
                    (SELECT COUNT(*) FROM INSCRIPTION i
                     WHERE i.id_experimentation = e.id_experimentation AND i.statut_inscription = 'en attente') AS nb_attente,
                    (SELECT COUNT(*) FROM INSCRIPTION i
                     WHERE i.id_experimentation = e.id_experimentation AND i.statut_inscription = 'refusée') AS nb_refusees,
                    (SELECT COUNT(*) FROM CRENEAU c
                     WHERE c.id_experimentation = e.id_experimentation) AS nb_creneaux,
                    (SELECT COALESCE(SUM(v.capacite_maximale), 0) FROM v_remplissage_creneaux v
                     WHERE v.id_experimentation = e.id_experimentation) AS places,
                    (SELECT COALESCE(SUM(v.nb_participants), 0) FROM v_remplissage_creneaux v
                     WHERE v.id_experimentation = e.id_experimentation) AS places_prises,
                    (SELECT COUNT(*) FROM v_remplissage_creneaux v
                     WHERE v.id_experimentation = e.id_experimentation AND v.places_restantes <= 0) AS creneaux_complets,
                    (SELECT COUNT(*) FROM PART_CRENEAU pc
                     JOIN INSCRIPTION i ON i.id_inscription = pc.id_inscription
                     WHERE i.id_experimentation = e.id_experimentation AND pc.statut_choix = 'annulé') AS nb_annules,
                    (SELECT COUNT(*) FROM INSCRIPTION i
                     WHERE i.id_experimentation = e.id_experimentation AND i.date_retribution IS NOT NULL) AS nb_retributions,
                    s.nb_presents, s.nb_absents, s.taux_presence
                FROM EXPERIMENTATION e
                JOIN v_suivi_presences s ON s.id_experimentation = e.id_experimentation
                WHERE e.id_utilisateur = :id";
        $parametres = ['id' => $idResponsable];

        if ($idExperimentation > 0) {
            $sql .= ' AND e.id_experimentation = :exp';
            $parametres['exp'] = $idExperimentation;
        }
        $sql .= ' ORDER BY e.date_creation DESC';

        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchAll();
    }

    // nombre de participants qui ont fait toutes leurs séances mais pas encore reçu leur rétribution
    public static function nbRetributionsADeclencher($idResponsable, $idExperimentation = 0)
    {
        $sql = "SELECT COUNT(*)
                FROM INSCRIPTION i
                JOIN EXPERIMENTATION e ON e.id_experimentation = i.id_experimentation
                JOIN TYPE_RETRIBUTION tr ON tr.id_type_retrib = e.id_type_retrib
                WHERE e.id_utilisateur = :id
                AND i.statut_inscription = 'validée'
                AND i.date_retribution IS NULL
                AND tr.libelle_retrib <> 'aucune'
                AND (SELECT COUNT(*) FROM PART_CRENEAU pc
                     WHERE pc.id_inscription = i.id_inscription AND pc.statut_choix = 'présent') >= e.nombre_sessions";
        $parametres = ['id' => $idResponsable];

        if ($idExperimentation > 0) {
            $sql .= ' AND e.id_experimentation = :exp';
            $parametres['exp'] = $idExperimentation;
        }

        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare($sql);
        $requete->execute($parametres);

        return $requete->fetchColumn();
    }
}
