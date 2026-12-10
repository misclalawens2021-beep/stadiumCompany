<?php 
/** Ventes de billets. Admin + Agent peuvent enregistrer; seul l'admin supprime. */
require_login();
$pdo = db();
$action = $_GET['action'] ?? 'list';

if ($action === 'pdf') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("
        SELECT v.*, e.nom AS evenement, e.date_evenement, e.lieu,
               c.nom AS client_nom, c.prenom AS client_prenom
        FROM vente v
        JOIN evenement e ON e.id = v.evenement_id
        JOIN client c ON c.id = v.client_id
        WHERE v.id = ?
    ");
    $stmt->execute([$id]);
    $vente = $stmt->fetch();
    if (!$vente) {
        http_response_code(404);
        exit('Vente introuvable.');
    }
    envoyer_pdf('billet-' . $id . '.pdf', [
        'StadiumCompany - Billet / reçu',
        'Vente n° ' . $id . ' du ' . date_fr($vente['date_vente']),
        'Client : ' . $vente['client_prenom'] . ' ' . $vente['client_nom'],
        'Evenement : ' . $vente['evenement'],
        'Date : ' . date_fr($vente['date_evenement']),
        'Lieu : ' . $vente['lieu'],
        'Quantite : ' . (int)$vente['quantite'],
        'Prix unitaire : ' . euros($vente['prix_unitaire']),
        'Total paye : ' . euros($vente['montant_total']),
        'Mode de paiement : ' . $vente['mode_paiement'],
    ]);
}

if($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $evenementId    = (int)($_POST['evenement_id'] ?? 0);
    $clientId = (int)($_POST['client_id'] ?? 0);
    $quantite = filter_var($_POST['quantite'] ?? null, FILTER_VALIDATE_INT);
    $prix = (float)str_replace(',', '.', $_POST['prix_unitaire'] ?? '0');
    $paiement = $_POST['mode_paiement'] ?? 'CB';
    if(!in_array($paiement, ['CB', 'Espèces', 'Chèque'], true)) $paiement = 'CB';

    $erreurs = [];
    if($evenementId <= 0) $erreurs[] = 'Choisissez un évenement.';
    if($clientId <= 0) $erreurs[] = 'Choisissez un client.';
    if($quantite === false || $quantite < 1) $erreurs[] = 'La quantité doit être supérieure à zéro.';
    if($prix < 0) $erreurs[] = 'Le prix doit être positif.';
    if($erreurs) {
        set_flash('error', implode(' ', $erreurs));
        redirect('ventes');
    } 

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("
            SELECT e.capacite, e.statut,
                   COALESCE((SELECT SUM(v.quantite) FROM vente v WHERE v.evenement_id = e.id), 0) AS places_vendues
            FROM evenement e
            WHERE e.id = ?
        ");
        $stmt->execute([$evenementId]);
        $evenement = $stmt->fetch();
        if (!$evenement || in_array($evenement['statut'], ['termine', 'annule'], true)) {
            $pdo->rollBack();
            set_flash('error', 'Cet evenement n’est pas disponible à la vente.');
            redirect('ventes');
        }
        $placesRestantes = max(0, (int)$evenement['capacite'] - (int)$evenement['places_vendues']);
        if ($quantite > $placesRestantes) {
            $pdo->rollBack();
            set_flash('error', 'Places insuffisantes : il en reste ' . $placesRestantes . '.');
            redirect('ventes');
        }

        $total = $quantite * $prix;
        $stmt = $pdo->prepare('INSERT INTO vente(evenement_id, client_id, utilisateur_id, quantite, prix_unitaire, montant_total, mode_paiement, date_vente) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->execute([$evenementId, $clientId, current_user()['id'], $quantite, $prix, $total, $paiement, date('Y-m-d H:i:s')]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    set_flash('success', 'Vente enregistrée : ' . $quantite . ' billet(s) pour '. euros($total) . '.');
    redirect('ventes');
}

if($action === 'delete') {
    require_admin();
    $id = (int)($_GET['id'] ?? 0);
    $pdo->prepare('DELETE FROM vente WHERE id = ?')->execute([$id]);
    set_flash('success', 'Vente supprimée.');

    redirect('ventes');
}

if($action === 'form') {
    $evenements = $pdo->query("
        SELECT e.id, e.nom, e.prix_place,
               e.capacite - COALESCE((SELECT SUM(v.quantite) FROM vente v WHERE v.evenement_id = e.id), 0) AS places_restantes
        FROM evenement e
        WHERE e.statut NOT IN ('termine', 'annule')
          AND e.capacite - COALESCE((SELECT SUM(v.quantite) FROM vente v WHERE v.evenement_id = e.id), 0) > 0
        ORDER BY e.date_evenement
    ")->fetchAll();
    $clients    = $pdo->query('SELECT id, nom, prenom FROM client ORDER BY nom, prenom')->fetchAll();
    $pageTitle = 'Nouvelle vente';
    $active = 'ventes';
    require __DIR__ . '/../includes/header.php';

    ?>

    <a href="<?= url('ventes') ?>" class="link-back">&larr; Retour à la liste</a>
    <section class="card">
        <?php if(!$evenements || !$clients): ?>
            <p class="muted">Il faut au moins un evenement disponible et un client.</p>
            <?php else: ?>
                <form action="<?= url('ventes', ['action' => 'save']) ?>" class="form" id="vente-form" method="post">
                    <div class="form-grid">
                        <div class="form-row">
                            <label>Evenement</label>
                            <select name="evenement_id" id="select-evenement" required>
                                <option value="">-- Choisir --</option>
                                <?php foreach($evenements as $ev): ?>
                                    <option value="<?= $ev['id'] ?>" data-prix="<?= e($ev['prix_place']) ?>" data-places="<?= (int)$ev['places_restantes'] ?>"><?= e($ev['nom']) ?> — <?= (int)$ev['places_restantes'] ?> place(s) restante(s)</option>
                                    <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-row">
                            <label>Client</label>
                            <select name="client_id" required>
                                <option value="">-- Choisir --</option>
                                <?php foreach($clients as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= e($c['prenom'].' '.$c['nom']) ?></option>
                                    <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-grid">
                        <div class="form-row">
                            <label>Quantite</label>
                            <input type="number" name="quantite" id="input-quantite" min="1" max="0" value="1" required>
                        </div>
                        <div class="form-row">
                            <label>Prix unitaire (€)</label>
                            <input type="number" step="0.01" min="0" name="prix_unitaire" id="input_prix" value="0" required>
                        </div>
                        <div class="form-row">
                            <label>Mode de paiement</label>
                            <select name="mode_paiement">
                                <option value="CB">Carte bancaire</option>
                                <option value="Espèces">Espèces</option>
                                <option value="Chèque">Chèque</option>
                            </select>
                        </div>
                    </div>
                    <div class="total-preview">Montant total : <strong id="total-preview">0.00 €</strong></div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Enregistrer la vente</button>
                        <a href="<?= url('ventes') ?>" class="btn">Annuler</a>
                    </div>
                </form>
                <?php endif; ?>
    </section>
    <?php require __DIR__ . '/../includes/footer.php'; return;
}

/** --- Liste avec filtre par evenement --- */
$filtre = (int)($_GET['evenement_id'] ?? 0);
$sql = "SELECT v.*, e.nom AS evenement, c.nom AS client_nom, c.prenom AS client_prenom, u.nom AS agent
FROM vente v
JOIN evenement e ON e.id = v.evenement_id
JOIN client c ON c.id = v.client_id
JOIN utilisateur u ON u.id = v.utilisateur_id";

$params = [];

if($filtre > 0) {
    $sql .= ' WHERE v.evenement_id = ?';
    $params[] = $filtre;
}

$sql .= ' ORDER BY v.date_vente DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ventes = $stmt->fetchAll();
$evenementsFiltre = $pdo->query('SELECT id, nom FROM evenement ORDER BY nom')->fetchAll();
$totalAffiche = array_sum(array_map(fn($v) => (float)$v['montant_total'], $ventes));

$pageTitle = 'Ventes de billets';
$active = 'ventes';
require __DIR__ . '/../includes/header.php';
?>

    <div class="toolbar">
        <form method="get" class="inline-filter">
            <input type="hidden" name="page" value="ventes">
            <label>Filtrer :</label>
            <select name="evenement_id" onchange="this.form.submit()">
                <option value="0">Tous les evenements</option>
                <?php foreach($evenementsFiltre as $ev): ?>
                    <option value="<?= $ev['id'] ?>" <?= $filtre === (int)$ev['id'] ? 'selected' : '' ?>><?= e($ev['nom']) ?></option>
                    <?php endforeach; ?>
            </select>
        </form>
        <a href="<?= url('ventes', ['action' => 'form']) ?>" class="btn btn-primary">+ Nouvelle vente</a>
    </div>

    <section class="card">
        <table class="table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Evenement</th>
                    <th>Client</th>
                    <th class="right">Quantite</th>
                    <th class="right">Prix unitaire</th>
                    <th class="right">Total</th>
                    <th>Paiement</th>
                    <th>Agent</th>
                    <th>Billet</th>
                    <?php if(is_admin()): ?>
                        <th class="right">Actions</th>
                        <?php endif; ?>
                </tr>
            </thead>

            <tbody>
                <?php if(!$ventes): ?>
                    <tr>
                        <td colspan="<?= is_admin() ? 10 : 9 ?>" class="muted center">Aucune vente.</td>
                    </tr>
                    <?php else: foreach($ventes as $v): ?>
                        <tr>
                            <td><?= date_fr($v['date_vente']) ?></td>
                            <td><?= e($v['evenement']) ?></td>
                            <td><?= e($v['client_prenom'].' '. $v['client_nom']) ?></td>
                            <td class="right"><?= (int)$v['quantite'] ?></td>
                            <td class="right"><?= euros($v['prix_unitaire']) ?></td>
                            <td class="right"><strong><?= euros($v['montant_total']) ?></strong></td>
                            <td><?= e($v['mode_paiement']) ?></td>
                            <td><?= e($v['agent']) ?></td>
                            <td><a href="<?= url('ventes', ['action' => 'pdf', 'id' => $v['id']]) ?>" class="btn btn-sm">Billet PDF</a></td>
                            <?php if(is_admin()): ?>
                                <td class="right nowrap"><a href="<?= url('ventes', ['action' => 'delete', 'id' => $v['id']]) ?>" class="btn btn-sm btn-danger" data-confirm="Supprimer cette vente ?">Supprimer</a></td>
                                <?php endif; ?>
                        </tr>
                        <?php endforeach; endif; ?>
            </tbody>
            <?php if($ventes): ?>
                <tfoot>
                    <tr>
                        <td colspan="5" class="right">
                            <strong>Total affiche</strong>
                        </td>
                        <td class="right"><strong><?= euros($totalAffiche) ?></strong></td>
                        <td colspan="<?= is_admin() ? 4 : 3 ?>"></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
        </table>
    </section>

<?php require __DIR__ . '/../includes/footer.php'; ?>