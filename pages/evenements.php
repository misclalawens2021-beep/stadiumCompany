<?php 

/** Gestion des évenements (CRUD). Actions : list, form, save, delete. */
require_login();
$pdo = db();
$action = $_GET['action'] ?? 'list';

/** --- Enregistrement (création ou modification) ---  */
if ($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    $id         = (int)($_POST['id'] ?? 0);
    $nom        = trim($_POST['nom'] ?? '');
    $type       = $_POST['type'] ?? 'match';
    $date       = trim($_POST['date_evenement'] ?? '');
    $lieu       = trim($_POST['lieu'] ?? '');
    $capacite   = (int)($_POST['capacite'] ?? 0);
    $prix       = (float)str_replace(',', '.', $_POST['prix_place'] ?? '0');
    $statut     = $_POST['statut'] ?? 'a_venir';
    $capaciteVendue = 0;
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantite), 0) FROM vente WHERE evenement_id = ?');
        $stmt->execute([$id]);
        $capaciteVendue = (int)$stmt->fetchColumn();
    }

    $erreurs = [];
    if (!in_array($type, ['match', 'concert', 'salon'], true)) $type = 'match';
    if (!in_array($statut, ['a_venir', 'en_cours', 'termine', 'annule'], true)) $statut = 'a_venir';
    if ($nom === '') $erreurs[] = 'Le nom est obligatoire.';
    if ($date === '') $erreurs[] = 'La date est obligatoire.';
    if ($lieu === '') $erreurs[] = 'Le lieu est obligatoire.';
    if ($capacite < $capaciteVendue) $erreurs[] = 'La capacité ne peut pas être inférieure au nombre de places déjà vendues.';
    if ($capacite < 0) $erreurs[] = 'La capacité doit être positive.';
    if ($prix < 0) $erreurs[] = 'Le prix doit être positif.';
    if ($erreurs) {
        set_flash('error', implode(' ', $erreurs));
        redirect('evenements');
    }

    $date = str_replace('T', ' ', $date); // datetime-local renvoie "...T..."

    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE evenement SET nom=?, type=?, date_evenement=?, lieu=?, capacite=?, prix_place=?, statut=? WHERE id=?');
        $stmt->execute([$nom, $type, $date, $lieu, $capacite, $prix, $statut, $id]);
        set_flash('success', 'Evenement modifié.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO evenement(nom, type, date_evenement, lieu, capacite, prix_place, statut) VALUES(?,?,?,?,?,?,?)');
        $stmt->execute([$nom, $type, $date, $lieu, $capacite, $prix, $statut]);
        set_flash('success', 'Evenement créé.');
    }
    redirect('evenements');
}

/** --- Suppression --- */
if ($action === 'delete') {
    require_admin();
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM vente WHERE evenement_id = ?');

    $stmt->execute([$id]);
    if ((int) $stmt->fetchColumn() > 0) {
        set_flash('error', 'Impossible : des ventes sont liées à cet evenement.');
    } else {
        $pdo->prepare('DELETE FROM evenement WHERE id=?')->execute([$id]);
        set_flash('success', 'Evenement supprimé.');
    }
    redirect('evenements');
}

/** --- Formulaire (création ou édition) --- */
if ($action === 'form') {
    require_admin();
    $evenement = [
        'id' => 0,
        'nom' => '',
        'type' => 'match',
        'date_evenement' => '',
        'lieu' => '',
        'capacite' => '',
        'prix_place' => '',
        'statut' => 'a_venir'
    ];

    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM evenement WHERE id = ?');
        $stmt->execute([$id]);
        if ($found = $stmt->fetch()) {
            $evenement = $found;
        }
    }

    $pageTitle = $evenement['id'] ? 'Modifier un évenement' : 'Nouvel évenement';
    $active = 'evenements';
    require __DIR__ . '/../includes/header.php';
?>

<a href="<?= url('evenements') ?>" class="link-back">&larr; Retour à la liste</a>
<section class="card">
    <form method="post" action="<?= url('evenements', ['action' => 'save']) ?>" class="form">
        <input type="hidden" name="id" value="<?= (int)$evenement['id'] ?>">
        <div class="form-row">
            <label>Nom</label>
            <input type="text" name="nom" value="<?= e($evenement['nom']) ?>" required>
        </div>
        <div class="form-grid">
            <div class="form-row">
                <label>Type</label>
                <select name="type">
                    <?php foreach (['match', 'concert', 'salon'] as $t): ?>
                        <option value="<?= $t ?>" <?= $evenement['type'] === $t ? 'selected' : '' ?>><?= libelle_type($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <label>Date &amp; heure</label>
                <input type="datetime-local" name="date_evenement" value="<?= e(str_replace(' ', 'T', $evenement['date_evenement'])) ?>" required>
            </div>
        </div>
        <div class="form-row">
            <label>Lieu</label>
            <input type="text" name="lieu" value="<?= e($evenement['lieu']) ?>" required>
        </div>
        <div class="form-grid">
            <div class="form-row">
                <label>Capacité</label>
                <input type="number" name="capacite" min="0" value="<?= e($evenement['capacite']) ?>">
            </div>
            <div class="form-row">
                <label>Prix de la place (€)</label>
                <input type="number" step="0.01" min="0" name="prix_place" value="<?= e($evenement['prix_place']) ?>">
            </div>
            <div class="form-row">
                <label>Statut</label>
                <select name="statut">
                    <?php foreach (['a_venir', 'en_cours', 'termine', 'annule'] as $s): ?>
                        <option value="<?= $s ?>" <?= $evenement['statut'] === $s ? 'selected' : '' ?>><?= libelle_statut($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a href="<?= url('evenements') ?>" class="btn">Annuler</a>
        </div>
    </form>
</section>

<?php
    require __DIR__ . '/../includes/footer.php';
    return;
}

/** --- Liste (action par défaut) --- */
$evenements = $pdo->query("
    SELECT e.*,
           CASE
               WHEN e.capacite - COALESCE((SELECT SUM(v.quantite) FROM vente v WHERE v.evenement_id = e.id), 0) > 0
               THEN e.capacite - COALESCE((SELECT SUM(v.quantite) FROM vente v WHERE v.evenement_id = e.id), 0)
               ELSE 0
           END AS places_restantes
    FROM evenement e
    ORDER BY e.date_evenement DESC
")->fetchAll();
$pageTitle = 'Evenements'; $active = 'evenements';
require __DIR__ . '/../includes/header.php';
?>

<div class="toolbar">
    <p class="muted"><?= count($evenements) ?> evenement(s)</p>
    <?php if (is_admin()): ?><a href="<?= url('evenements', ['action' => 'form']) ?>" class="btn btn-primary">+ Nouvel evenement</a>
    <?php endif; ?>
</div>

<section class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Nom</th>
                <th>Type</th>
                <th>Date</th>
                <th>Lieu</th>
                <th class="right">Capacite</th>
                <th class="right">Places restantes</th>
                <th class="right">Prix</th>
                <th>Statut</th>
                <?php if (is_admin()): ?>
                    <th class="right">Actions</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!$evenements): ?><tr><td colspan="<?= is_admin() ? 9 : 8 ?>" class="muted center">Aucun evenement.</td></tr>
            <?php else: foreach ($evenements as $ev): ?>
                <tr>
                    <td><strong><?= e($ev['nom']) ?></strong></td>
                    <td><?= libelle_type($ev['type']) ?></td>
                    <td><?= date_fr($ev['date_evenement']) ?></td>
                    <td><?= e($ev['lieu']) ?></td>
                    <td class="right"><?= number_format((int) $ev['capacite'], 0, ',', ' ') ?></td>
                    <td class="right"><strong><?= number_format((int)$ev['places_restantes'], 0, ',', ' ') ?></strong></td>
                    <td class="right"><?= euros($ev['prix_place']) ?></td>
                    <td><span class="badge badge-<?= e($ev['statut']) ?>"><?= libelle_statut($ev['statut']) ?></span></td>
                    <?php if (is_admin()): ?>
                        <td class="right nowrap">
                            <a href="<?= url('evenements', ['action' => 'form', 'id' => $ev['id']]) ?>" class="btn btn-sm">Modifier</a>
                            <a href="<?= url('evenements', ['action' => 'delete', 'id' => $ev['id']]) ?>" class="btn btn-sm btn-danger" data-confirm="Supprimer cet évenement ?">Supprimer</a>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; endif; ?>
        </tbody>
    </table>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>