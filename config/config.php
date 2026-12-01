<?php

/** 
 * StadiumCompany - configuration générale de l'application 
 */

// Affichage des erreurs pendant le développement (à désactiver en production)
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Nom de l'application 
define('APP_NAME', 'StadiumCompany');
define('APP_SLOGAN', 'Gestion de la billetterie du stade');

/** --- Choix de la base de données --- 
 * 'sqlite' : rien à installer (recommande). 'mysql' : avec xampp. 
 */ 
define('DB_DRIVER', 'sqlite');

// Chemin du fichier SQLite (crée automatiquement)
define('SQLITE_PATH', __DIR__ . '/../data/stadiumCompany.sqlite');

// Paramètres MySQL (utilisés seulement si DB_DRIVER = 'mysql')
define('MYSQL_HOST', 'localhost');
define('MYSQL_PORT', '3306');
define('MYSQL_DB', 'stadiumCompany');
define('MYSQL_USER', 'root');
define('MYSQL_PASS', '');

// Démarrer la session (necessaire pour l'authentification)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Europe/Paris');