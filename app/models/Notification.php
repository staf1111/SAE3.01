<?php

require_once __DIR__ . '/BaseDeDonnees.php';

// notifications (messagerie) : NOTIFICATION contient le message, RECEVOIR dit qui le reçoit et s'il est lu
class Notification
{
    // envoie le même message à plusieurs utilisateurs
    // transaction : le message n'existe pas sans ses destinataires
    public static function envoyer($message, $idsUtilisateurs)
    {
        if (count($idsUtilisateurs) == 0) {
            return;
        }

        $bdd = BaseDeDonnees::getConnexion();
        $bdd->beginTransaction();
        try {
            $requete = $bdd->prepare('INSERT INTO NOTIFICATION (message) VALUES (:message)');
            $requete->execute(['message' => $message]);
            $idNotification = $bdd->lastInsertId();

            $requete = $bdd->prepare('INSERT INTO RECEVOIR (id_utilisateur, id_notification, est_lu) VALUES (:utilisateur, :notification, 0)');
            foreach ($idsUtilisateurs as $idUtilisateur) {
                $requete->execute(['utilisateur' => $idUtilisateur, 'notification' => $idNotification]);
            }

            $bdd->commit();
        } catch (PDOException $e) {
            $bdd->rollBack();
            throw $e;
        }
    }

    // messages reçus par un utilisateur, du plus récent au plus ancien
    public static function getRecues($idUtilisateur)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            SELECT n.id_notification, n.message, n.date_envoi, r.est_lu
            FROM RECEVOIR r
            JOIN NOTIFICATION n ON n.id_notification = r.id_notification
            WHERE r.id_utilisateur = :id
            ORDER BY n.date_envoi DESC, n.id_notification DESC
        ');
        $requete->execute(['id' => $idUtilisateur]);

        return $requete->fetchAll();
    }

    // pour la pastille dans la barre de navigation (vue v_notifications_non_lues)
    public static function nbNonLues($idUtilisateur)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('SELECT COUNT(*) FROM v_notifications_non_lues WHERE id_utilisateur = :id');
        $requete->execute(['id' => $idUtilisateur]);

        return $requete->fetchColumn();
    }

    // $idNotification = 0 : on marque tous les messages de l'utilisateur
    public static function marquerLue($idUtilisateur, $idNotification)
    {
        $sql = 'UPDATE RECEVOIR SET est_lu = 1, date_lecture = NOW() WHERE id_utilisateur = :id AND est_lu = 0';
        $parametres = ['id' => $idUtilisateur];

        if ($idNotification > 0) {
            $sql .= ' AND id_notification = :notification';
            $parametres['notification'] = $idNotification;
        }

        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare($sql);
        $requete->execute($parametres);
    }
}
