<?php

require_once __DIR__ . '/BaseDeDonnees.php';

// documents d'une expérimentation (protocole, questionnaire, fiche de consentement...)
class Document
{
    // valeurs acceptées par la contrainte CHECK de la table DOCUMENT
    const TYPES = [
        'protocole' => 'Protocole',
        'questionnaire' => 'Questionnaire',
        'fiche de consentement' => 'Fiche de consentement',
        'autre' => 'Autre',
    ];

    // extensions de fichier acceptées à l'envoi
    const EXTENSIONS = ['pdf', 'doc', 'docx', 'odt', 'txt', 'png', 'jpg', 'jpeg'];

    public static function getParExperimentation($idExperimentation)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            SELECT id_document, nom_document, type_document, chemin_fichier
            FROM DOCUMENT
            WHERE id_experimentation = :id
            ORDER BY type_document, nom_document
        ');
        $requete->execute(['id' => $idExperimentation]);

        return $requete->fetchAll();
    }

    // un document, seulement s'il appartient à une expérimentation de ce responsable
    public static function getParId($idDocument, $idResponsable)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            SELECT d.*
            FROM DOCUMENT d
            JOIN EXPERIMENTATION e ON e.id_experimentation = d.id_experimentation
            WHERE d.id_document = :id AND e.id_utilisateur = :responsable
        ');
        $requete->execute(['id' => $idDocument, 'responsable' => $idResponsable]);

        return $requete->fetch();
    }

    public static function ajouter($nom, $type, $chemin, $idExperimentation)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('
            INSERT INTO DOCUMENT (nom_document, type_document, chemin_fichier, id_experimentation)
            VALUES (:nom, :type, :chemin, :exp)
        ');
        $requete->execute(['nom' => $nom, 'type' => $type, 'chemin' => $chemin, 'exp' => $idExperimentation]);
    }

    public static function supprimer($idDocument)
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->prepare('DELETE FROM DOCUMENT WHERE id_document = :id');
        $requete->execute(['id' => $idDocument]);
    }

    // taille maximale d'un document en Mo (paramètre de l'administrateur, 10 par défaut)
    public static function getTailleMax()
    {
        $bdd = BaseDeDonnees::getConnexion();
        $requete = $bdd->query("SELECT valeur FROM PARAMETRE WHERE cle = 'taille_max_document_mo'");
        $valeur = $requete->fetchColumn();

        if ($valeur == false || !ctype_digit($valeur)) {
            return 10;
        }
        return (int) $valeur;
    }
}
