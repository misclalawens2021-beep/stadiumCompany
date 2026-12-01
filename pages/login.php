<?php 

/** Page de connexion. */
if (is_logged_in()) {
    redirect('dashboard');
}

$email = '';

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    $stmt = db()->prepare('SELECT * FROM utilisateur WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($motDePasse, $user['mot_de_passe'])) {
        $_SESSION['user'] = [
            'id' => $user['id'], 
            'nom' => $user['nom'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];

        set_flash('success', 'Bienvenue, ' . $user['nom'] . ' !');
        redirect('dashboard');
    } else {
        set_flash('error', 'Email ou mot de passe incorrect.');
    }
}

$pageTitle = 'Connexion';
require __DIR__ . '/../includes/header.php';
?>

<div class="login-wrapper">
    <div class="login-card">
        <div class="login-brand">
            <span class="brand-logo big">StadiumCompany</span>
            <h2><?= APP_NAME ?></h2><p><?= APP_SLOGAN ?></p>
        </div>

        <form method="post" action="<?= url('login') ?>">
            <label for="email">Adresse email</label>
            <input type="text" id="email" name="email" value="<?= e($email) ?>" required autofocus>
            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" required>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
        </form>
        <div class="login-help">
            <strong>Comptes de démonstration</strong>
            <p>Admin : <code>admin@stadiumcompany.fr</code> / <code>admin123</code></p>
            <p>Agent : <code>agent@stadiumcompany.fr</code> / <code>agent123</code></p>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>