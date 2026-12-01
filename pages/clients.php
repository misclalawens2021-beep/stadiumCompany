<?php 

/** Gestion des clients (CRUD). */
require_login();
$pdo = db();
$action = $_GET['action'] ?? 'list';


if($action === 'save' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin();
    $id         = (int)($_POST['id'] ?? 0);
    $nom         = trim($_POST['nom'] ?? '');
    $prenom         = trim($_POST['prenom'] ?? '');
    $email         = trim($_POST['email'] ?? '');
    $telephone         = trim($_POST['telephone'] ?? '');

    $erreurs = [];
    if($nom === '') $erreurs[] = 'Le nom est obligatoire.';
    if($prenom === '') $erreurs[] = 'Le prénom est obligatoire.';
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) $erreurs[] = "L'email n'est pas valide.";

    if($erreurs) {
        set_flash('error', implode(' ', $erreurs));
        redirect('clients');
    }

    if($id > 0) {
        $stmt = $pdo->prepare('UPDATE client SET nom=?, prenom=?, email=?, telephone=?, WHERE id=?');
        $stmt->execute([$nom, $prenom, $email, $telephone, $id]);
        set_flash('success', 'Client modifié.');
    } else {
        $stmt = $pdo->prepare('INSERT INTO client(nom, prenom, email, telephone) VALUES (?,?,?,?)');
        $stmt->execute([$nom, $prenom, $email, $telephone]);
        set_flash('success', 'Client ajouté.');
    }

    redirect('clients');
}

if($action === 'delete') {
    require_admin();
    $id = (int)($_GET['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM vente WHERE client_id = ?');
    $stmt->execute([$id]);
    if((int) $stmt->fetchColumn() > 0) {
        set_flash('error', 'Impossible : des ventes sont liées à ce client.');
    } else {
        $pdo->prepare('DELETE FROM client WHERE id=?')->execute([$id]);
        set_flash('success', 'Client supprimé.');
    }

    redirect('clients');
}

if($action === 'form') {
    require_admin();
    $client = [
        'id' => 0, 
        'nom' => '',
        'prenom' => '',
        'email' => '',
        'telephone' => ''
    ];

    $id = (int)($_GET['id'] ?? 0);
    if($id > 0) {
        $stmt = $pdo->prepare('SELECT * FROM client WHERE id=?');
        $stmt->execute([$id]);
        if($f = $stmt->fetch()) $client = $f;
    }

    $pageTitle = $client['id'] ? 'Modifier un client' : 'Nouveau client';
    $active = 'clients';

    require __DIR__ . '/../includes/header.php';

    ?> 

    <a href="<?= url('clients') ?>" class="link-back">&larr; Retour à la liste</a>
    <section class="card">
        <form action="<?= url('clients', ['action' => 'save']) ?>" method="post" class="form">
            <input type="hidden" name="id" value="<?= (int)$client['id'] ?>">
            <div class="form-grid">
                <div class="form-row">
                    <label>Nom</label>
                    <input type="text" name="nom" value="<?= e($client['nom']) ?>" required>
                </div>
                <div class="form-row">
                    <label>Prénom</label>
                    <input type="text" name="prenom" value="<?= e($client['prenom']) ?>" required>
                </div>
            </div>
            <div class="form-grid">
                <div class="form-row">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= e($client['email']) ?>" required>
                </div>
                <div class="form-row">
                    <label>Telephone</label>
                    <input type="text" name="telephone" value="<?= e($client['telephone']) ?>">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <a href="<?= url('clients') ?>" class="btn">Annuler</a>
            </div>
        </form>
    </section>

    <?php require __DIR__ . '/../includes/footer.php'; return;
}

$clients = $pdo->query('SELECT * FROM client ORDER BY nom, prenom')->fetchAll();
$pageTitle = 'Clients';
$active = 'clients';
require __DIR__ .'/../includes/header.php';
?>

<div class="toolbar">
    <p class="muted"><?= count($clients) ?> client(s)</p>
    <?php if(is_admin()): ?><a href="<?= url('client', ['action' => 'form']) ?>" class="btn btn-primary">+ Nouveau client</a>
        <?php endif; ?>
</div>

<section class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Nom</th>
                <th>Prenom</th>
                <th>Email</th>
                <th>Téléphone</th>
                <?php if(is_admin()): ?>
                    <th class="right">Actions</th>
                    <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if(!$clients): ?>
                <tr><td colspan="5" class="muted center">Aucun client.</td></tr>
                <?php else: foreach($clients as $c): ?>
                    <tr>
                        <td><strong><?= e($c['nom']) ?></strong></td>
                        <td><?= e($c['prenom']) ?></td>
                        <td><?= e($c['email']) ?></td>
                        <td><?= e($c['telephone']) ?></td>
                        <?php if(is_admin()): ?>
                            <td class="right nowrap">
                                <a href="<?= url('clients', ['action' => 'form', 'id' =>$c['id']]) ?>" class="btn btn-sm">Modifier</a>
                                <a href="<?= url('clients', ['action' => 'delete', 'id'=> $c['id']]) ?>" class="btn btn-sm btn-danger" data-confirm="Supprimer ce client ?">Supprimer</a>
                            </td>
                            <?php endif; ?>
                    </tr>

                    <?php endforeach; endif; ?>
        </tbody>
    </table>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>