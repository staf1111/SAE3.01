<?php

// Connexion à la base de données, partagée par tous les modèles
class BaseDeDonnees
{
    private static $connexion = null;

    public static function getConnexion()
    {
        // on ne se connecte qu'une seule fois par page
        if (self::$connexion == null) {
            // identifiants lus dans config.php, à la racine du projet
            // ce fichier n'est pas envoyé sur GitHub (.gitignore) : le mot de passe de la VM n'est jamais dans le code
            // sans config.php : valeurs par défaut de XAMPP
            if (file_exists(__DIR__ . '/../../config.php')) {
                $config = require __DIR__ . '/../../config.php';
            } else {
                $config = ['host' => 'localhost', 'db' => 'sae', 'user' => 'root', 'pass' => ''];
            }

            try {
                self::$connexion = new PDO('mysql:host=' . $config['host'] . ';dbname=' . $config['db'] . ';charset=utf8mb4', $config['user'], $config['pass']);
            } catch (PDOException $e) {
                // message neutre : on n'affiche ni le compte MySQL ni les chemins des fichiers
                http_response_code(500);
                exit('La base de données est inaccessible pour le moment.');
            }

            // une erreur SQL arrête le script avec un message au lieu d'être ignorée
            self::$connexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // chaque ligne est un tableau avec le nom des colonnes : $ligne['nom']
            self::$connexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        }

        return self::$connexion;
    }
}
