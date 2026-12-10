<?php
/** Contrôleur frontal : point d'entrée unique.
 * Pages autorisées : nom => fichier
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$routes = [
    'login'         => 'login.php',
    'logout'        => 'logout.php',
    'dashboard'     => 'dashboard.php',
    'evenements'    => 'evenements.php',
    'clients'       => 'clients.php',
    'ventes'        => 'ventes.php',
    'boutique'      => 'boutique.php',
];

$page = $_GET['page'] ?? (is_logged_in() ? 'dashboard' : 'login');
if (!isset($routes[$page])) { // page inconnue : 404
    http_response_code(404);
    $page = is_logged_in() ? 'dashboard' : 'login';
    set_flash('error', 'Page introuvable.');
}

require __DIR__ . '/../pages/' . $routes[$page];