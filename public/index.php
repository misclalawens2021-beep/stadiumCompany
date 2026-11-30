<?php 

require_once __DIR__ . '/../config/database.php';
$nb = db()->query('SELECT COUNT(*) FROM evenement')->fetchColumn();
echo "Base OK - nombre d'évenements : $nb";

// echo "<h1>StadiumCompany - ça fonctionne !</h1>";
// echo "<p>PHP version : " . phpversion() . "</p>";