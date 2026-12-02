<?php 


require_once __DIR__ . '/BaseDeDonnees.php';


class Statistique
{
    public  function getComptesActifs()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query("SELECT COUNT(*) FROM UTILISATEUR WHERE statut_compte = 'actif'");
        return $requete->fetchColumn();
    }

    public function getComptesParRole()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query('
            SELECT r.libelle_role, COUNT(*) AS nombre
            FROM POSSEDER p
            JOIN ROLE r ON r.id_role = p.id_role
            GROUP BY r.libelle_role
        ');
        return $requete->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function getComptesActifsToday(){
        $bdd= BaseDeDonnees::getConnexion();
        $requete=$bdd->query("SELECT COUNT(DISTINCT(JOURNAL.id_utilisateur)) FROM JOURNAL INNER JOIN UTILISATEUR on 
        JOURNAL.id_utilisateur = UTILISATEUR.id_utilisateur
        WHERE statut_compte = 'actif' and DATE(date_debut_connexion) = CURDATE()");
        return $requete->fetchColumn(PDO::FETCH_KEY_PAIR)
            
        ;
    }

    public function getConnexionEchec(){
        $bdd=BaseDeDonnees::getConnexion();
    

    }
}
?>