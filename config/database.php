<?php
/**
 * StadiumCompany - Connexion à la base de données (PDO) + création automatique (SQLite)
 */
require_once __DIR__ . '/config.php';

/** Renvoie la connexion PDO partagée. */
function db(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        if (DB_DRIVER === 'mysql') {
            $dsn = 'mysql:host=' . MYSQL_HOST . ';port=' . MYSQL_PORT . ';dbname=' . MYSQL_DB . ';charset=utf8mb4';
            $pdo = new PDO($dsn, MYSQL_USER, MYSQL_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } else {
            $dir = dirname(SQLITE_PATH);
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $firstRun = !file_exists(SQLITE_PATH);

            $pdo = new PDO('sqlite:' . SQLITE_PATH, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON');

            if ($firstRun) {
                try {
                    init_database($pdo);
                } catch (PDOException $e) {
                    $pdo = null;
                    @unlink(SQLITE_PATH); // évite de garder une base vide/incomplète
                    throw $e;
                }
            }
        }
        ensure_shop_schema($pdo);
    } catch (PDOException $e) {
        die('Erreur de connexion : ' . $e->getMessage());
    }
    return $pdo;
}

/** Crée les tables de la boutique pour les bases neuves et existantes. */
function ensure_shop_schema(PDO $pdo): void {
    if (DB_DRIVER === 'mysql') {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS boutique_produit (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                nom VARCHAR(150) NOT NULL,
                description TEXT NOT NULL,
                prix DECIMAL(8,2) NOT NULL DEFAULT 0,
                stock INT UNSIGNED NOT NULL DEFAULT 0,
                actif TINYINT(1) NOT NULL DEFAULT 1
            ) ENGINE=InnoDB
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS boutique_vente (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                produit_id INT UNSIGNED NOT NULL,
                client_id INT UNSIGNED NOT NULL,
                utilisateur_id INT UNSIGNED NOT NULL,
                quantite INT UNSIGNED NOT NULL,
                prix_unitaire DECIMAL(8,2) NOT NULL,
                montant_total DECIMAL(10,2) NOT NULL,
                mode_paiement VARCHAR(20) NOT NULL,
                date_vente DATETIME NOT NULL
            ) ENGINE=InnoDB
        ");
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS boutique_produit (
            id          INTEGER PRIMARY KEY AUTOINCREMENT,
            nom         TEXT NOT NULL,
            description TEXT NOT NULL DEFAULT '',
            prix        REAL NOT NULL DEFAULT 0,
            stock       INTEGER NOT NULL DEFAULT 0,
            actif       INTEGER NOT NULL DEFAULT 1
        )
    ");
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS boutique_vente (
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            produit_id     INTEGER NOT NULL,
            client_id      INTEGER NOT NULL,
            utilisateur_id INTEGER NOT NULL,
            quantite       INTEGER NOT NULL,
            prix_unitaire  REAL NOT NULL,
            montant_total  REAL NOT NULL,
            mode_paiement  TEXT NOT NULL,
            date_vente     TEXT NOT NULL,
            FOREIGN KEY (produit_id) REFERENCES boutique_produit(id),
            FOREIGN KEY (client_id) REFERENCES client(id),
            FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id)
        )
    ");
}

/** Crée les tables et insère les données de démonstration (SQLite). */
function init_database(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE utilisateur(
            id           INTEGER PRIMARY KEY AUTOINCREMENT,
            nom          TEXT NOT NULL,
            email        TEXT NOT NULL UNIQUE,
            mot_de_passe TEXT NOT NULL,
            role         TEXT NOT NULL DEFAULT 'agent'
        );
    ");
    $pdo->exec("
        CREATE TABLE evenement(
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            nom            TEXT NOT NULL,
            type           TEXT NOT NULL,
            date_evenement TEXT NOT NULL,
            lieu           TEXT NOT NULL,
            capacite       INTEGER NOT NULL DEFAULT 0,
            prix_place     REAL NOT NULL DEFAULT 0,
            statut         TEXT NOT NULL DEFAULT 'a_venir'
        );
    ");
    $pdo->exec("
        CREATE TABLE client(
            id        INTEGER PRIMARY KEY AUTOINCREMENT,
            nom       TEXT NOT NULL,
            prenom    TEXT NOT NULL,
            email     TEXT NOT NULL,
            telephone TEXT
        );
    ");
    $pdo->exec("
        CREATE TABLE vente(
            id             INTEGER PRIMARY KEY AUTOINCREMENT,
            evenement_id   INTEGER NOT NULL,
            client_id      INTEGER NOT NULL,
            utilisateur_id INTEGER NOT NULL,
            quantite       INTEGER NOT NULL DEFAULT 1,
            prix_unitaire  REAL NOT NULL DEFAULT 0,
            montant_total  REAL NOT NULL DEFAULT 0,
            mode_paiement  TEXT NOT NULL DEFAULT 'CB',
            date_vente     TEXT NOT NULL,
            FOREIGN KEY (evenement_id)   REFERENCES evenement(id),
            FOREIGN KEY (client_id)      REFERENCES client(id),
            FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id)
        );
    ");
    // Utilisateurs (mots de passe hachés)
    $u = $pdo->prepare('INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES(?,?,?,?)');
    $u->execute(['Admin StadiumCompany', 'admin@stadiumcompany.fr', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
    $u->execute(['Agent Billeterie', 'agent@stadiumcompany.fr', password_hash('agent123', PASSWORD_DEFAULT), 'agent']);

    // Evenements
    $e = $pdo->prepare('INSERT INTO evenement(nom, type, date_evenement, lieu, capacite, prix_place, statut) VALUES(?,?,?,?,?,?,?)');
    $e->execute(['Match d\'ouverture - SC vs Olympique', 'match', '2026-09-12 20:45', 'Stade principal', 42000, 35.00, 'a_venir']);
    $e->execute(['Concert Live Stadium Tour', 'concert', '2026-07-05 21:00', 'Stade principal', 50000, 59.00, 'a_venir']);
    $e->execute(['Salon des métiers du sport', 'salon', '2026-06-20 09:00', 'Hall Nord', 8000, 12.00, 'a_venir']);
    $e->execute(['Match amical - SC vs Racing', 'match', '2026-05-10 18:00', 'Stade principal', 42000, 25.00, 'termine']);

    // Clients
    $c = $pdo->prepare('INSERT INTO client(nom, prenom, email, telephone) VALUES(?,?,?,?)');
    $c->execute(['Dupont', 'Marie', 'marie.dupont@email.fr', '0611223344']);
    $c->execute(['Martin', 'Lucas', 'lucas.martin@email.fr', '0655667788']);
    $c->execute(['Bernard', 'Sophie', 'sophie.bernard@email.fr', '0699001122']);
    $c->execute(['Petit', 'Karim', 'karim.petit@email.fr', '0744556677']);

    // Ventes
    $v = $pdo->prepare('INSERT INTO vente (evenement_id, client_id, utilisateur_id, quantite, prix_unitaire, montant_total, mode_paiement, date_vente) VALUES(?,?,?,?,?,?,?,?)');
    $v->execute([1, 1, 2, 2, 35.00, 70.00, 'CB', '2026-05-02 14:30']);
    $v->execute([2, 2, 2, 4, 59.00, 236.00, 'CB', '2026-05-03 10:15']);
    $v->execute([1, 3, 1, 1, 35.00, 35.00, 'Espèces', '2026-05-04 16:45']);
    $v->execute([3, 4, 2, 3, 12.00, 36.00, 'CB', '2026-05-05 11:00']);
    $v->execute([2, 1, 2, 2, 59.00, 118.00, 'Chèque', '2026-05-06 09:20']);
}