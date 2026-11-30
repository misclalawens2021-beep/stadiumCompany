<?php
/** StadiumCompany - Fonctions utilitaires partagées */

require_once __DIR__ .'/../config/config.php';
require_once __DIR__ .'/../config/database.php';

/** Echappe une valeur avant affichage (protection XSS). */
function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Redirige vers une page interne puis stoppe le script. */
function redirect(string $page): void{
    header('Location: index.php?page=' .urlencode($page));
    exit;
}

/** Construit l'URL d'une page (avec paramètres optionnels). */
function url(string $page, array $params = []): string{
    $params = array_merge(['page' => $page], $params);
    return 'index.php?' . http_build_query($params);
}

/** --- Authentification / roles --- */
function is_logged_in(): bool {
    return isset($_SESSION['user']);
}
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}
function is_admin(): bool {
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function require_login(): void{
    if(!is_logged_in()){
        set_flash('error', 'Veuillez vous connecter.');
        redirect('login');
    }
}

function required_admin(): void{
    require_login();
    if(!is_admin()){
        set_flash('error', "Accès refusé : action reservée aux administrateurs.");
        redirect('dashboard');
    }
}

/** --- Messages flash (affiches une seule fois) --- */
function set_flash(string $type, string $message):void{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}
function get_flashes(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']); 
    return $f;
}

/** --- Formatage d'affichage --- */
function euros($montant): string {
    return number_format((float) $montant, 2, ',', ' ') . ' €';
}
function date_fr(?string $date): string{
    if(!$date) return  '';
    $ts = strtotime($date);
    return $ts ? date('d/m/Y H:i', $ts) : e($date);
}

function libelle_type(string $type) : string{
    return ['match' => 'Match', 'concert' => 'Concert', 'salon' => 'Salon'][$type] ?? ucfirst($type);
}
function libelle_statut(string $statut): string{
    return ['a_venir' => 'A venir', 'en_cours' => 'En cours', 'termine' => 'Terminé', 'annule' => 'Annule'][$statut] ?? ucfirst($statut);
}