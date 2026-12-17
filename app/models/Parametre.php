<?php
require_once __DIR__ . '/BaseDeDonnees.php';

class Parametre
{
    public static function getTous()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query('SELECT cle, valeur FROM PARAMETRE');
        return $requete->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public static function modifier($idAdmin, $cle, $valeur)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('CALL ps_modifier_parametre(:admin, :cle, :valeur)');
        $requete->execute(['admin' => $idAdmin, 'cle' => $cle, 'valeur' => $valeur]);
        $requete->closeCursor();
    }
}
