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

function require_admin(): void{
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

/** Génère un reçu PDF autonome, sans dépendance externe. */
function envoyer_pdf(string $nomFichier, array $lignes): void {
    $contenu = "BT\n/F1 20 Tf\n50 790 Td\n";
    foreach ($lignes as $index => $ligne) {
        $texte = iconv('UTF-8', 'Windows-1252//TRANSLIT', (string)$ligne);
        if ($texte === false) {
            throw new RuntimeException('Impossible d’encoder le texte du reçu PDF.');
        }
        $texte = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $texte);
        if ($index > 0) {
            $contenu .= "/F1 12 Tf\n0 -28 Td\n";
        }
        $contenu .= '(' . $texte . ") Tj\n";
    }
    $contenu .= "ET";

    $objets = [
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [4 0 R] /Count 1 >>',
        '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R >> >> /Contents 5 0 R >>',
        '<< /Length ' . strlen($contenu) . " >>\nstream\n" . $contenu . "\nendstream",
    ];

    $pdf = "%PDF-1.4\n";
    $positions = [0];
    foreach ($objets as $index => $objet) {
        $positions[] = strlen($pdf);
        $pdf .= ($index + 1) . " 0 obj\n" . $objet . "\nendobj\n";
    }
    $debutXref = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objets) + 1) . "\n0000000000 65535 f \n";
    foreach (array_slice($positions, 1) as $position) {
        $pdf .= sprintf("%010d 00000 n \n", $position);
    }
    $pdf .= "trailer\n<< /Size " . (count($objets) + 1) . " /Root 1 0 R >>\nstartxref\n" . $debutXref . "\n%%EOF";

    $nomFichier = preg_replace('/[^A-Za-z0-9._-]/', '-', $nomFichier);
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $nomFichier . '"');
    header('Content-Length: ' . strlen($pdf));
    header('X-Content-Type-Options: nosniff');
    echo $pdf;
    exit;
}