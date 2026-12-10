<?php
/** Catalogue de merchandising et ventes. */
require_login();
$pdo = db();
$action = $_GET['action'] ?? 'list';

if ($action === 'save-product' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    $id = (int)($_POST['id'] ?? 0);
    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $prix = (float)str_replace(',', '.', $_POST['prix'] ?? '0');
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);

    if ($nom === '' || $prix < 0 || $stock === false || $stock < 0) {
        set_flash('error', 'Nom, prix positif ou nul et stock valide sont obligatoires.');
        redirect('boutique');
    }

    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE boutique_produit SET nom=?, description=?, prix=?, stock=? WHERE id=?');
        $stmt->execute([$nom, $description, $prix, $stock, $id]);
        set_flash('success', 'Article modifié.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO boutique_produit(nom, description, prix, stock) VALUES(?,?,?,?)');
        $stmt->execute([$nom, $description, $prix, $stock]);
        set_flash('success', 'Article ajouté à la boutique.');
    }
    redirect('boutique');
}

if ($action === 'sale' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $produitId = (int)($_POST['produit_id'] ?? 0);
    $clientId = (int)($_POST['client_id'] ?? 0);
    $quantite = filter_var($_POST['quantite'] ?? null, FILTER_VALIDATE_INT);
    $paiement = $_POST['mode_paiement'] ?? 'CB';
    if (!in_array($paiement, ['CB', 'Espèces', 'Chèque'], true)) $paiement = 'CB';

    if ($produitId <= 0 || $clientId <= 0 || $quantite === false || $quantite < 1) {
        set_flash('error', 'Choisissez un article, un client et une quantité valide.');
        redirect('boutique');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT nom, prix, stock FROM boutique_produit WHERE id=? AND actif=1');
        $stmt->execute([$produitId]);
        $produit = $stmt->fetch();
        if (!$produit || (int)$produit['stock'] < $quantite) {
            $pdo->rollBack();
            set_flash('error', 'Article indisponible ou stock insuffisant.');
            redirect('boutique');
        }

        $stmt = $pdo->prepare('UPDATE boutique_produit SET stock=stock-? WHERE id=? AND actif=1 AND stock>=?');
        $stmt->execute([$quantite, $produitId, $quantite]);
        if ($stmt->rowCount() !== 1) {
            $pdo->rollBack();
            set_flash('error', 'Le stock vient de changer. Veuillez réessayer.');
            redirect('boutique');
        }

        $prix = (float)$produit['prix'];
        $stmt = $pdo->prepare('
            INSERT INTO boutique_vente(produit_id, client_id, utilisateur_id, quantite, prix_unitaire, montant_total, mode_paiement, date_vente)
            VALUES(?,?,?,?,?,?,?,?)
        ');
        $stmt->execute([
            $produitId, $clientId, current_user()['id'], $quantite,
            $prix, $quantite * $prix, $paiement, date('Y-m-d H:i:s')
        ]);
        $venteId = (int)$pdo->lastInsertId();
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    set_flash('success', 'Vente boutique enregistrée.');
    header('Location: ' . url('boutique', ['action' => 'receipt', 'id' => $venteId]));
    exit;
}

if ($action === 'receipt') {
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('
        SELECT v.*, p.nom AS produit, c.nom AS client_nom, c.prenom AS client_prenom
        FROM boutique_vente v
        JOIN boutique_produit p ON p.id=v.produit_id
        JOIN client c ON c.id=v.client_id
        WHERE v.id=?
    ');
    $stmt->execute([$id]);
    $vente = $stmt->fetch();
    if (!$vente) {
        http_response_code(404);
        exit('Vente introuvable.');
    }
    envoyer_pdf('recu-boutique-' . $id . '.pdf', [
        'StadiumCompany - Recu boutique',
        'Vente n° ' . $id . ' du ' . date_fr($vente['date_vente']),
        'Client : ' . $vente['client_prenom'] . ' ' . $vente['client_nom'],
        'Article : ' . $vente['produit'],
        'Quantite : ' . (int)$vente['quantite'],
        'Prix unitaire : ' . euros($vente['prix_unitaire']),
        'Total paye : ' . euros($vente['montant_total']),
        'Mode de paiement : ' . $vente['mode_paiement'],
    ]);
}

$produitEdite = null;
if ($action === 'product-form') {
    require_admin();
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM boutique_produit WHERE id=?');
        $stmt->execute([$id]);
        $produitEdite = $stmt->fetch();
        if (!$produitEdite) {
            set_flash('error', 'Article introuvable.');
            redirect('boutique');
        }
    }
}

$produits = $pdo->query('SELECT * FROM boutique_produit WHERE actif=1 ORDER BY nom')->fetchAll();
$clients = $pdo->query('SELECT id, nom, prenom FROM client ORDER BY nom, prenom')->fetchAll();
$ventes = $pdo->query('
    SELECT v.*, p.nom AS produit, c.nom AS client_nom, c.prenom AS client_prenom
    FROM boutique_vente v
    JOIN boutique_produit p ON p.id=v.produit_id
    JOIN client c ON c.id=v.client_id
    ORDER BY v.date_vente DESC
')->fetchAll();
$pageTitle = 'Boutique merchandising';
$active = 'boutique';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
    <p class="muted"><?= count($produits) ?> article(s) au catalogue</p>
    <?php if (is_admin()): ?>
        <a href="<?= url('boutique', ['action' => 'product-form']) ?>" class="btn btn-primary">+ Gérer un article</a>
    <?php endif; ?>
</div>

<?php if (is_admin() && $action === 'product-form'): ?>
    <?php
    $produitEdite = $produitEdite ?: ['id' => 0, 'nom' => '', 'description' => '', 'prix' => '', 'stock' => 0];
    ?>
    <section class="card">
        <h2><?= $produitEdite['id'] ? 'Modifier un article' : 'Ajouter un article' ?></h2>
        <form method="post" action="<?= url('boutique', ['action' => 'save-product']) ?>" class="form">
            <input type="hidden" name="id" value="<?= (int)$produitEdite['id'] ?>">
            <div class="form-row">
                <label for="nom">Nom de l'article</label>
                <input id="nom" name="nom" value="<?= e($produitEdite['nom']) ?>" required>
            </div>
            <div class="form-row">
                <label for="description">Description</label>
                <input id="description" name="description" value="<?= e($produitEdite['description']) ?>">
            </div>
            <div class="form-grid">
                <div class="form-row">
                    <label for="prix">Prix (€)</label>
                    <input id="prix" type="number" step="0.01" min="0" name="prix" value="<?= e($produitEdite['prix']) ?>" required>
                </div>
                <div class="form-row">
                    <label for="stock">Stock</label>
                    <input id="stock" type="number" min="0" name="stock" value="<?= (int)$produitEdite['stock'] ?>" required>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Enregistrer</button>
                <a class="btn" href="<?= url('boutique') ?>">Annuler</a>
            </div>
        </form>
    </section>
<?php else: ?>
    <section class="card">
        <h2>Catalogue</h2>
        <table class="table">
            <thead><tr><th>Article</th><th>Description</th><th class="right">Prix</th><th class="right">Stock</th><?php if (is_admin()): ?><th class="right">Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if (!$produits): ?>
                <tr><td colspan="<?= is_admin() ? 5 : 4 ?>" class="muted center">Aucun article au catalogue.</td></tr>
            <?php else: foreach ($produits as $produit): ?>
                <tr>
                    <td><strong><?= e($produit['nom']) ?></strong></td>
                    <td><?= e($produit['description']) ?></td>
                    <td class="right"><?= euros($produit['prix']) ?></td>
                    <td class="right"><?= (int)$produit['stock'] ?></td>
                    <?php if (is_admin()): ?><td class="right"><a class="btn btn-sm" href="<?= url('boutique', ['action' => 'product-form', 'id' => $produit['id']]) ?>">Modifier / stock</a></td><?php endif; ?>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </section>

    <section class="card">
        <h2>Enregistrer une vente</h2>
        <?php if (!$produits || !$clients): ?>
            <p class="muted">Ajoutez un article en stock et un client pour enregistrer une vente.</p>
        <?php else: ?>
            <form method="post" action="<?= url('boutique', ['action' => 'sale']) ?>" class="form">
                <div class="form-grid">
                    <div class="form-row">
                        <label for="produit_id">Article</label>
                        <select id="produit_id" name="produit_id" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($produits as $produit): if ((int)$produit['stock'] > 0): ?>
                                <option value="<?= (int)$produit['id'] ?>"><?= e($produit['nom']) ?> — <?= euros($produit['prix']) ?> (stock : <?= (int)$produit['stock'] ?>)</option>
                            <?php endif; endforeach; ?>
                        </select>
                    </div>
                    <div class="form-row">
                        <label for="client_id">Client</label>
                        <select id="client_id" name="client_id" required>
                            <option value="">-- Choisir --</option>
                            <?php foreach ($clients as $client): ?>
                                <option value="<?= (int)$client['id'] ?>"><?= e($client['prenom'] . ' ' . $client['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="form-row">
                        <label for="quantite">Quantité</label>
                        <input id="quantite" type="number" name="quantite" min="1" value="1" required>
                    </div>
                    <div class="form-row">
                        <label for="mode_paiement">Mode de paiement</label>
                        <select id="mode_paiement" name="mode_paiement">
                            <option value="CB">Carte bancaire</option>
                            <option value="Espèces">Espèces</option>
                            <option value="Chèque">Chèque</option>
                        </select>
                    </div>
                </div>
                <button class="btn btn-primary" type="submit">Enregistrer la vente et télécharger le reçu</button>
            </form>
        <?php endif; ?>
    </section>

    <section class="card">
        <h2>Historique des ventes boutique</h2>
        <table class="table">
            <thead><tr><th>Date</th><th>Article</th><th>Client</th><th class="right">Quantité</th><th class="right">Total</th><th>Paiement</th><th>Reçu</th></tr></thead>
            <tbody>
            <?php if (!$ventes): ?>
                <tr><td colspan="7" class="muted center">Aucune vente boutique.</td></tr>
            <?php else: foreach ($ventes as $vente): ?>
                <tr>
                    <td><?= date_fr($vente['date_vente']) ?></td>
                    <td><?= e($vente['produit']) ?></td>
                    <td><?= e($vente['client_prenom'] . ' ' . $vente['client_nom']) ?></td>
                    <td class="right"><?= (int)$vente['quantite'] ?></td>
                    <td class="right"><strong><?= euros($vente['montant_total']) ?></strong></td>
                    <td><?= e($vente['mode_paiement']) ?></td>
                    <td><a class="btn btn-sm" href="<?= url('boutique', ['action' => 'receipt', 'id' => $vente['id']]) ?>">PDF</a></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
