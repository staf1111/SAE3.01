<?php
require_once __DIR__ . '/BaseDeDonnees.php';

class GestionUtilisateurs
{
    public static function getTous()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query("
            SELECT v.id_utilisateur, v.nom, v.prenom, v.email, v.statut_compte, v.anonymise,
                   COALESCE(v.roles, '') AS roles,
                   COALESCE(DATE_FORMAT(v.derniere_connexion, '%d/%m/%Y %H:%i'), 'Jamais') AS derniere_connexion,
                   COALESCE((SELECT GROUP_CONCAT(e.nom_equipe SEPARATOR ', ')
                             FROM FAIRE_PARTIE f
                             JOIN EQUIPE e ON e.id_equipe = f.id_equipe
                             WHERE f.id_utilisateur = v.id_utilisateur), '—') AS equipe
            FROM v_utilisateurs_roles v
            ORDER BY v.nom, v.prenom
        ");
        return $requete->fetchAll();
    }

    public static function getRoles()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query('SELECT id_role, libelle_role FROM ROLE ORDER BY id_role');
        return $requete->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public static function changerStatut($idUtilisateur, $statut)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            UPDATE UTILISATEUR SET statut_compte = :statut
            WHERE id_utilisateur = :id AND date_anonymisation IS NULL
        ');
        $requete->execute(['statut' => $statut, 'id' => $idUtilisateur]);
    }

    public static function gererRole($idAdmin, $idUtilisateur, $idRole, $action)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('CALL ps_gerer_role(:admin, :utilisateur, :role, :action)');
        $requete->execute(['admin' => $idAdmin, 'utilisateur' => $idUtilisateur, 'role' => $idRole, 'action' => $action]);
        $requete->closeCursor();
    }

    public static function creer($nom, $prenom, $email, $motDePasse, $idRole)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $bdd->beginTransaction();
        try {
            $requete = $bdd->prepare('
                INSERT INTO UTILISATEUR (nom, prenom, email, mot_de_passe)
                VALUES (:nom, :prenom, :email, :mdp)
            ');
            $requete->execute([
                'nom'    => $nom,
                'prenom' => $prenom,
                'email'  => $email,
                'mdp'    => password_hash($motDePasse, PASSWORD_DEFAULT),
            ]);
            $idUtilisateur = $bdd->lastInsertId();

            $requete = $bdd->prepare('INSERT INTO POSSEDER (id_utilisateur, id_role) VALUES (:id, :role)');
            $requete->execute(['id' => $idUtilisateur, 'role' => $idRole]);

            $bdd->commit();
        } catch (PDOException $e) {
            $bdd->rollBack();
            throw $e;
        }
    }
}
