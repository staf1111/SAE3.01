<?php
require_once __DIR__ . '/BaseDeDonnees.php';


class Rgpd
{
    
    public static function recupererDemande()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query('
            SELECT id_demande, nom, prenom, email, roles, date_demande, jours_attente
            FROM v_demandes_suppression_en_attente
            ORDER BY date_demande
        ');

        return $requete->fetchAll();
    }

    // accepte ('traitée') ou refuse ('rejetée') une demande
    public static function traiterDemande($idDemande, $idAdmin, $decision)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('CALL ps_traiter_demande_suppression(:demande, :admin, :decision)');
        $requete->execute(['demande' => $idDemande, 'admin' => $idAdmin, 'decision' => $decision]);
        $requete->closeCursor();
    }
}