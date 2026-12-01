<?php 
/** Deconnexion : détruit la session. */
$_SESSION = [];
session_destroy();
session_start();
set_flash('success', 'Vous avez été déconnecté.');
redirect('login');