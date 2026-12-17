<?php

// Connexion à la base de données, partagée par tous les modèles
class BaseDeDonnees
{
    private static $connexion = null;

    public static function getConnexion()
    {
        // on ne se connecte qu'une seule fois par page
        if (self::$connexion == null) {
            // identifiants lus dans config.php (aucune valeur en dur dans le code)
            $config = require __DIR__ . '/../../config.php';

            self::$connexion = new PDO(
                'mysql:host=' . $config['host'] . ';dbname=' . $config['db'] . ';charset=utf8mb4',
                $config['user'],
                $config['pass']
            );

            // une erreur SQL arrête le script avec un message au lieu d'être ignorée
            self::$connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // chaque ligne est un tableau avec le nom des colonnes : $ligne['nom']
            self::$connexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        }

        return self::$connexion;
    }
}