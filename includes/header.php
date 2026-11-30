<?php
$pageTitle = $pageTitle ?? APP_NAME;
$active = $active ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> - <?= APP_NAME ?></title>
    <link rel="stylesheet" href="/public/assets/css/style.css">
</head>
<body>
    <?php if(is_logged_in()): ?>
    <div class="layout">
        <aside class="sidebar">
            <div class="brand">
                <span class="brand-logo">StadiumCompany</span>
                <div><strong><?= APP_NAME ?></strong><small><?= APP_SLOGAN ?></small></div>

            </div>
            <nav class="menu">
                <a href="<?= url('dashboard') ?>" class="<?= $active === 'dashboard' ? 'active' : '' ?>">Tableau de bord</a>
                <a href="<?= url('evenements') ?>" class="<?= $active === 'evenements' ? 'active' : '' ?>">Evenements</a>
                <a href="<?= url('clients') ?>" class="<?= $active === 'clients' ? 'active' : '' ?>">Clients</a>
                <a href="<?= url('ventes') ?>" class="<?= $active === 'ventes' ? 'active' : '' ?>">Ventes de billets</a>
            </nav>
            <div class="sidebar-footer">
                <div class="user-card">
                    <span class="avatar"><?= e(strtoupper(substr(current_user()['nom'], 0, 1))) ?></span>
                    <div>
                        <strong><?=e(current_user()['nom']) ?></strong>
                        <small class="badge badge-<?=is_admin() ? 'admin' : 'agent' ?>"><?= e(ucfirst(current_user()['role'])) ?></small>
                    </div>
                </div>
                <a href="<?= url('logout') ?>" class="btn-logout">Déconnexion</a>
            </div>
        </aside>

        <main class="content">
            <header class="topbar">
                <h1>
                    <?= e($pageTitle) ?>
                </h1>
            </header>

            <div class="page">
                <?php foreach(get_flashes() as $flash): ?>
                    <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                    <?php endforeach; ?>
                    <?php else: ?>
                        <main class="content-full">
                            <?php foreach (getflashes() as $flash): ?>
                                <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
                                <?php endforeach;?>
                                <?php endif;?>
                        </main>
            </div>
        </main>
    </div>
    
</body>
</html>