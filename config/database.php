<?php 
/** 
 * StadiumCompany - Connextion à la base de données (PDO) + création automatique(SQLite)
 */

require_once __DIR__ . '/config.php';

/** Renvoie la connexion PDO partagée. */
function db(): PDO {
    static $pdo = null; // garde la connexion en mémoire
    if($pdo !== null) {
        return $pdo; // déjà connecté : on réutilise
    }

    try {
        if(DB_DRIVER === 'mysql') {
            $dsn = 'mysql:host=' . MYSQL_HOST . ';port=' . MYSQL_PORT . ';dbname=' . MYSQL_DB . ';charset=utf8mb4';
            $pdo = new PDO($dsn, MYSQL_USER, MYSQL_PASS, [
                PDO::ATTR_ERRMODE               => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE    => PDO::FETCH_ASSOC,
            ]);
        } else {
            $dir = dirname(SQLITE_PATH);
            if(!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
            $firstRun = !file_exists(SQLITE_PATH); // vrai au premier lancement

            $pdo = new PDO('sqlite:' . SQLITE_PATH, null, null, [
                PDO::ATTR_ERRMODE               => PDO::ERRMODE_EXCEPTION, 
                PDO::ATTR_DEFAULT_FETCH_MODE    => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON');

            if($firstRun) {
                init_database($pdo);
            }
        } 
    } catch (PDOException $e) {
            die('Erreur de connexion : ' . $e->getMessage());
        }
        return $pdo;

    /** Crée les tables et insère les données de démonstration (SQLite). */

    function init_database(PDO $pdo): void{
        $pdo->exec("
            CREATE TABLE utilisateur (
                id              INTEGER PRIMARY KEY AUTO_INCREMENT, 
                nom             TEXT NOT NULL, 
                email           TEXT NOT NULL UNIQUE, 
                mot_de_passe    TEXT NOT NULL,
                role            TEXT NOT NULL DEFAULT 'agent'
            ); 
        ");
        $pdo->exec("
            CREATE TABLE evenement (
                id                      INTEGER PRIMARY KEY AUTO_INCREMENT,
                nom                     TEXT NOT NULL, 
                type                    TEXT NOT NULL,
                date_evenement          TEXT NOT NULL,
                lieu                    TEXT NOT NULL, 
                capacite                INTEGER NOT NULL DEFAULT 0, 
                prix_place              REAL NOT NULL DEFAULT 0,
                statut                  TEXT NOT NULL DEFAULT 'a_venir'
            );
        ");
        $pdo->exec("
            CREATE TABLE client(
                id              INTEGER PRIMARY KEY AUTO_INCREMENT,
                nom             TEXT NOT NULL,
                prenom          TEXT NOT NULL, 
                email           TEXT NOT NULL, 
                telephone       TEXT
            );
        ");
        $pdo->exec("
            CREATE TABLE vente(
                id              INTEGER PRIMARY KEY AUTO_INCREMENT, 
                evenement_id    INTEGER NOT NULL, 
                client_id       INTEGER NOT NULL, 
                utilisateur_id  INTEGER NOT NULL, 
                quantite        INTEGER NOT NULL DEFAULT 1,
                prix_unitaire   REAL NOT NULL DEFAULT 0,
                montant_total   REAL NOT NULL DEFAULT 0,
                mode_paiement   TEXT NOT NULL DEFAULT CB, 
                date_vente      TEXT NOT NULL,
                FOREIGN KEY (evenement_id)      REFERENCES evenement(id), 
                FOREIGN KEY (client_id)         REFERENCES client(id),
                FOREIGN KEY (utilisateur_id)    REFERENCES utilisateur(id)   
            );
        ");

        // Utilisateurs (mots de passe HACHES, jamais en clair)
        $u = $pdo->prepare('INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES(?,?,?,?)');
        $u->execute(['Admin StadiumCompany', 'admin@stadiumcompany.fr',
        password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
        $u->execute(['Agent Billeterie', 'agent@stadiumcompany.fr', 
        password_hash('agent123', PASSWORD_DEFAULT), 'agent']);

        // Evenements
        $e = $pdo->prepare('INSERT INTO evenements(nom, type, date_evenement, lieu, capacite, prix_place, statut) VALUES(?,?,?,?,?,?,?)');
        $e->execute(['Match d\'ouverture - SC vs Olympique', 'match', '2026-09-12 20:45', 'Stade principal', 42000, 35.00, 'a_venir']);
        $e->execute(['Concert Live Stadium Tour', 'concert', '2026-07-05 21:00', 'Stade principal', 50000, 59.00, 'a_venir']);
        $e->execute(['Salon des métiers du sport', 'salon', '2026-06-20 09:00', 'Hall Nord', 8000, 12.00, 'a_venir']);
        $e->execute(['Match amical - SC vs Racing', 'match', '2026-05-10 18:00', 'Stade principal', 42000, 25.00, 'terminé']);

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
}