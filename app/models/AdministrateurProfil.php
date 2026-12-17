<?php
require_once __DIR__ . '/BaseDeDonnees.php';

class AdministrateurProfil
{
    public static function getDerniereConnexion($idAdmin)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare("
            SELECT DATE_FORMAT(date_debut_connexion, '%d/%m/%Y à %H:%i') AS date_connexion, adresse_ip
            FROM JOURNAL
            WHERE id_utilisateur = :id AND erreurs_connexion IS NULL
            ORDER BY date_debut_connexion DESC
            LIMIT 1
        ");
        $requete->execute(['id' => $idAdmin]);
        return $requete->fetch();
    }

    public static function modifierProfil($idAdmin, $prenom, $nom, $email, $naissance, $genre)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            UPDATE UTILISATEUR
            SET prenom = :prenom, nom = :nom, email = :email, date_naissance = :naissance, genre = :genre
            WHERE id_utilisateur = :id
        ');
        $requete->execute([
            'prenom'    => $prenom,
            'nom'       => $nom,
            'email'     => $email,
            'naissance' => $naissance == '' ? null : $naissance,
            'genre'     => $genre == '' ? null : $genre,
            'id'        => $idAdmin,
        ]);
    }
}
