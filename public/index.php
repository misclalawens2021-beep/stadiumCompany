<?php 

echo "<h1>StadiumCompany - ça fonctionne !</h1>";
echo "<p>PHP version : " . phpversion() . "</p>";

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$nb = db()->query('SELECT COUNT(*) FROM evenement')->fetchColumn();
echo "Base OK - nombre d'évenements : $nb";

/** Controleur frontal : point d'entrée unique. 
 * Pages autorisées : nom => fichier
*/

$routes = [
    'login'         => 'login.php',
    'logout'        => 'logout.php',
    'dashboard'     => 'dashboard.php',
    'evenements'    => 'evenements.php',
    'clients'       => 'clients.php',
    'ventes'        => 'ventes.php',
];

$page = $_GET['page'] ?? (is_logged_in() ? 'dashboard' : 'login');
if (!isset($routes[$page])) { // page inconnue : 404
    http_response_code(404);
    $page = is_logged_in() ? 'dashboard' : 'login';
    set_flash('error', 'Page introuvable.');
}

require __DIR__ .'/../pages/' . $routes[$page];