<?php 
/** Tableau de bord : indicateurs + dernières ventes. */
require_login();
$pdo = db();

$nbEvenements = (int) $pdo->query('SELECT COUNT(*) FROM evenement')->fetchColumn();
$nbClients = (int) $pdo->query('SELECT COUNT(*) FROM client')->fetchColumn();
$nbBillets = (int) $pdo->query('SELECT COALESCE(SUM(quantite), 0) FROM vente')->fetchColumn();
$recettes = (float) $pdo->query('SELECT COALESCE(SUM(montant_total), 0) FROM vente')->fetchColumn();

$parEvenement = $pdo->query ("
    SELECT e.nom, COALESCE(SUM(v.quantite),0) AS billets, 
    COALESCE(SUM(v.montant_total),0) AS total
    FROM evenement e LEFT JOIN vente v ON v.evenement_id = e.id
    GROUP BY e.id ORDER BY total DESC LIMIT 5
    ")->fetchAll();

$maxTotal = 0;

foreach($parEvenement as $row) {
    $maxTotal = max($maxTotal, (float)$row['total']);
}

$dernieresVentes = $pdo->query("
    SELECT v.*, e.nom AS evenement, c.nom AS client_nom, c.prenom AS client_prenom
    FROM vente v
    JOIN evenement e ON e.id = v.evenement_id
    JOIN client c ON c.id = v.client_id
    ORDER BY v.date_vente DESC LIMIT 6
    ")-> fetchAll();


$pageTitle = 'Tableau de bord'; $active = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="kpi-grid">
    <div class="kpi-card">
        <span class="kpi-label">Evenements</span>
        <span class="kpi-value"><?= $nbEvenements ?></span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Billets vendus</span>
        <span class="kpi-value"><?= $nbBillets ?></span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Recettes totales</span>
        <span class="kpi-value"><?= euros($recettes) ?></span>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Clients</span>
        <span class="kpi-value"><?= $nbClients ?></span>
    </div>
</div>

<div class="grid-2">
    <section class="card">
        <h2>Recettes par evenement</h2>
        <?php if(!$parEvenement): ?><p class="muted">Aucune donnee.</p>
            <?php else: ?>
                <div class="bars">
                    <?php foreach($parEvenement as $row): ?>
                        <div class="bar-row">
                            <span class="bar-label">
                                <?= e($row['nom']) ?>
                            </span>
                            <div class="bar-track">
                                <div class="bar-fill"
                                style="width: <?= $maxTotal>0 ? round(((float) $row['total']/$maxTotal)*100) : 0 ?>%"></div>
                            </div>
                            <span class="bar-value">
                                <?= euros($row['total']) ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                </div>
                <?php endif; ?>
    </section>
    <section class="card">
        <h2>Dernières ventes</h2>
        <?php if(!$dernieresVentes): ?>
            <p class="muted">Aucune vente.</p>
            <?php else: ?>
                <table class="table compact">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Evenement</th>
                            <th>Client</th>
                            <th class="right">Montant</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($dernieresVentes as $v): ?>
                            <tr>
                                <td><?= date_fr($v['date_vente']) ?></td>
                                <td><?= e($v['evenement']) ?></td>
                                <td><?= e($v['client_prenom'] . ' ' .$v['client_nom']) ?></td>
                                <td class="right"><?= euros($v['montant_total']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>