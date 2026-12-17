<?php
require_once __DIR__ . '/BaseDeDonnees.php';

// modèles d'expérimentation globaux, gérés par l'administrateur
class Modele
{

    public static function getGlobaux()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query("
            SELECT m.id_modele, m.titre_modele, m.description_modele,
                   COUNT(e.id_experimentation) AS utilisations
            FROM MODELE m
            LEFT JOIN EXPERIMENTATION e ON e.id_modele = m.id_modele
            WHERE m.type_modele = 'global'
            GROUP BY m.id_modele, m.titre_modele, m.description_modele
            ORDER BY m.titre_modele
        ");
        return $requete->fetchAll();
    }

    public static function creer($titre, $description, $idAdmin)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare("
            INSERT INTO MODELE (titre_modele, description_modele, type_modele, id_utilisateur)
            VALUES (:titre, :description, 'global', :admin)
        ");
        $requete->execute(['titre' => $titre, 'description' => $description, 'admin' => $idAdmin]);
    }


    public static function supprimer($idModele)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare("
            DELETE FROM MODELE
            WHERE id_modele = :id
              AND type_modele = 'global'
              AND id_modele NOT IN (SELECT id_modele FROM EXPERIMENTATION WHERE id_modele IS NOT NULL)
        ");
        $requete->execute(['id' => $idModele]);
        return $requete->rowCount() == 1;   // true si le modèle a bien été supprimé
    }
}
