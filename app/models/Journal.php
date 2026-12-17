<?php

require_once __DIR__ . '/BaseDeDonnees.php';

class Journal
{
    public static function ajouter($adresseIp, $idUtilisateur, $erreur)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            INSERT INTO JOURNAL (adresse_ip, id_utilisateur, erreurs_connexion)
            VALUES (:ip, :utilisateur, :erreur)
        ');
        $requete->execute(['ip' => $adresseIp, 'utilisateur' => $idUtilisateur, 'erreur' => $erreur]);

        return $bdd->lastInsertId();
    }

    public static function terminer($idLog)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('UPDATE JOURNAL SET date_fin_connexion = NOW() WHERE id_log = :id');
        $requete->execute(['id' => $idLog]);
    }

    public static function nbEchecsRecents($idUtilisateur)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            SELECT COUNT(*) FROM JOURNAL
            WHERE id_utilisateur = :id
            AND erreurs_connexion IS NOT NULL
            AND date_debut_connexion > NOW() - INTERVAL 15 MINUTE
        ');
        $requete->execute(['id' => $idUtilisateur]);

        return $requete->fetchColumn();
    }

    private static function construireFiltres($filtres)
    {
        $conditions = [];
        $parametres = [];

        if ($filtres['etat'] == 'reussies') {
            $conditions[] = "v.etat <> 'échec'";
        } elseif ($filtres['etat'] == 'echecs') {
            $conditions[] = "v.etat = 'échec'";
        } elseif ($filtres['etat'] == 'en_cours') {
            $conditions[] = "v.etat = 'en cours'";
        }

        if ($filtres['recherche'] != '') {
            $conditions[] = '(v.utilisateur LIKE :recherche1 OR v.adresse_ip LIKE :recherche2 OR u.email LIKE :recherche3)';
            $parametres['recherche1'] = '%' . $filtres['recherche'] . '%';
            $parametres['recherche2'] = '%' . $filtres['recherche'] . '%';
            $parametres['recherche3'] = '%' . $filtres['recherche'] . '%';
        }

        if ($filtres['role'] != '') {
            $conditions[] = 'EXISTS (SELECT 1 FROM POSSEDER p JOIN ROLE r ON r.id_role = p.id_role
                                     WHERE p.id_utilisateur = v.id_utilisateur AND r.libelle_role = :role)';
            $parametres['role'] = $filtres['role'];
        }

        $where = empty($conditions) ? '' : 'WHERE ' . implode(' AND ', $conditions);
        return [$where, $parametres];
    }

    public static function compter($filtres)
    {
        [$where, $parametres] = self::construireFiltres($filtres);
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare("
            SELECT COUNT(*)
            FROM v_journal_connexions v
            LEFT JOIN UTILISATEUR u ON u.id_utilisateur = v.id_utilisateur
            $where
        ");
        $requete->execute($parametres);
        return (int) $requete->fetchColumn();
    }

    public static function getPage($filtres, $limite, $decalage)
    {
        [$where, $parametres] = self::construireFiltres($filtres);
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare("
            SELECT v.id_log, v.adresse_ip, v.utilisateur, v.etat, v.erreurs_connexion, v.duree_minutes,
                   DATE_FORMAT(v.date_debut_connexion, '%d/%m/%Y') AS jour,
                   DATE_FORMAT(v.date_debut_connexion, '%H:%i') AS heure_debut,
                   DATE_FORMAT(v.date_fin_connexion, '%H:%i') AS heure_fin,
                   COALESCE(u.email, '') AS email,
                   COALESCE((SELECT GROUP_CONCAT(r.libelle_role SEPARATOR ', ')
                             FROM POSSEDER p JOIN ROLE r ON r.id_role = p.id_role
                             WHERE p.id_utilisateur = v.id_utilisateur), '—') AS roles
            FROM v_journal_connexions v
            LEFT JOIN UTILISATEUR u ON u.id_utilisateur = v.id_utilisateur
            $where
            ORDER BY v.date_debut_connexion DESC
            LIMIT " . (int) $limite . ' OFFSET ' . (int) $decalage);
        $requete->execute($parametres);
        return $requete->fetchAll();
    }
}
