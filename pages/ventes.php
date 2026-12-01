<?php 
/** Ventes de billets. Admin + Agent peuvent enregistrer; seul l'admin supprime. */
require_login();
$pdo = db();
$action = $_GET['action'] ?? 'list';

if($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $evenementId    = (int)($_POST['evenement_id'] ?? 0);
    $clientId = (int)($_POST['client_id'] ?? 0);
    $quantite = max(1, (int)($_POST['quantite'] ?? 1));
    $prix = (float)str_replace(',', '.', $_POST['prix_unitaire'] ?? '0');
    $paiement = $_POST['mode_paiement'] ?? 'CB';
    if(!in_array($paiement, ['CB', 'Espèces', 'Chèque'], true)) $paiement = 'CB';

    $erreurs = [];
    if($evenementId <= 0) $erreurs[] = 'Choisissez un évenement.';
    if($clientId <= 0) $erreurs[] = 'Choisissez un client.';
    if($prix < 0) $erreurs[] = 'Le prix doit être positif.';
    if($erreurs) {
        set_flash('error', implode(' ', $erreurs));
        redirect('ventes');
    } 

    $total = $quantite * $prix;
    $stmt = $pdo->prepare('INSERT INTO vente(evenement_id, client_id, utilisateur_id, quantite, prix_unitaire, montant_total, mode_paiement, date_vente) VALUES (?,?,?,?,?,?,?,?)');
    $stmt->execute([$evenementId, $clientId, current_user()['id'], $quantite, $prix, $total, $paiement, date('Y-m-d H:i:s')]);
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
    $evenements = $pdo->query("SELECT id, nom, prix_place FROM evenement WHERE statut != 'termine' AND statut != 'annule' ORDER BY date_evenement")->fetchAll();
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
                                    <option value="<?= $ev['id'] ?>" data-prix="<?= e($ev['prix_place']) ?>"><?= e($ev['nom']) ?></option>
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
                            <input type="number" name="quantite" id="input-quantite" min="1" value="1" required>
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
                    <?php if(is_admin()): ?>
                        <th class="right">Actions</th>
                        <?php endif; ?>
                </tr>
            </thead>

            <tbody>
                <?php if(!$ventes): ?>
                    <tr>
                        <td colspan="<?= is_admin() ? 9 : 8 ?>" class="muted center">Aucune vente.</td>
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
                        <td colspan="<?= is_admin() ? 3 : 2 ?>"></td>
                    </tr>
                </tfoot>
                <?php endif; ?>
        </table>
    </section>

<?php require __DIR__ . '/../includes/footer.php'; ?>