<?php


require_once __DIR__ . '/BaseDeDonnees.php';


class Statistique
{
    public  static function getComptesActifs()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query("SELECT COUNT(*) FROM UTILISATEUR WHERE statut_compte = 'actif'");
        return $requete->fetchColumn();
    }

    public static function getComptesParRole()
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

    public static function getComptesActifsToday()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query("SELECT COUNT(DISTINCT(JOURNAL.id_utilisateur)) FROM JOURNAL INNER JOIN UTILISATEUR on 
        JOURNAL.id_utilisateur = UTILISATEUR.id_utilisateur
        WHERE statut_compte = 'actif' and DATE(date_debut_connexion) = CURDATE()");
        return $requete->fetchColumn();
    }

    public static function getConnexionEchec()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query("SELECT COUNT(*)
        FROM JOURNAL
        WHERE erreurs_connexion IS NOT NULL
        AND date_debut_connexion >= NOW() - INTERVAL 24 HOUR
        ");
        return $requete->fetchColumn();
    }


    public static function getEchecsRecents()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query("
        SELECT u.email AS compte,
               j.adresse_ip AS ip,
               COUNT(*) AS tentatives,
               DATE_FORMAT(MAX(j.date_debut_connexion), '%d/%m/%Y %H:%i') AS derniere_tentative,
               CASE
                   WHEN u.statut_compte = 'désactivé' THEN 'Compte désactivé'
                   WHEN COUNT(*) >= 3 THEN 'À surveiller'
                   ELSE 'OK'
               END AS etat
        FROM JOURNAL j
        LEFT JOIN UTILISATEUR u ON u.id_utilisateur = j.id_utilisateur
        WHERE j.erreurs_connexion IS NOT NULL
        GROUP BY u.email, j.adresse_ip, u.statut_compte
        ORDER BY MAX(j.date_debut_connexion) DESC
        LIMIT 5
    ");
        return $requete->fetchAll();
    }



    public static function getComptesDesactives()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query("SELECT COUNT(*) FROM UTILISATEUR WHERE statut_compte = 'désactivé'");
        return $requete->fetchColumn();
    }


    public static function getMoyenneConnexions()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query('
        SELECT COALESCE(ROUND(COUNT(*) / COUNT(DISTINCT DATE(date_debut_connexion))), 0)
        FROM JOURNAL
        WHERE erreurs_connexion IS NULL
    ');
        return $requete->fetchColumn();
    }

    // connexions réussies des 14 derniers jours
    public static function getConnexionsParJour()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query('
        SELECT DATE(date_debut_connexion) AS jour, COUNT(*) AS nombre
        FROM JOURNAL
        WHERE erreurs_connexion IS NULL
          AND date_debut_connexion >= CURDATE() - INTERVAL 13 DAY
        GROUP BY DATE(date_debut_connexion)
    ');
        $connexions = $requete->fetchAll(PDO::FETCH_KEY_PAIR);

        // on remplit les 14 jours, avec 0 pour les jours sans connexion
        $resultat = [];
        for ($i = 13; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-$i day"));
            $resultat[date('d', strtotime($date))] = $connexions[$date] ?? 0;
        }
        return $resultat;
    }
    public static function getNombreModelesGlobaux()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query("SELECT COUNT(*) FROM MODELE WHERE type_modele = 'global'");
        return $requete->fetchColumn();
    }
}
