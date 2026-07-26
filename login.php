<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    redirect('index.php');
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';

    if (empty($email) || empty($mdp)) {
        $erreur = "Merci de renseigner ton email et ton mot de passe.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ? AND actif = 1");
        $stmt->execute([$email]);
        $utilisateur = $stmt->fetch();

        if ($utilisateur && password_verify($mdp, $utilisateur['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $utilisateur['id'];
            $_SESSION['user_nom'] = $utilisateur['nom'];
            $_SESSION['user_prenom'] = $utilisateur['prenom'];
            $_SESSION['user_role'] = $utilisateur['role'];
            redirect('index.php');
        } else {
            $erreur = "Email ou mot de passe incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion - <?= e(NOM_ENTREPRISE) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
<script>
  // Applique le thème choisi avant même l'affichage pour éviter le flash
  (function() {
    var theme = localStorage.getItem('erp_theme') || 'light';
    document.documentElement.classList.add('theme-' + theme);
  })();
</script>
</head>
<body>
<div class="page-connexion">
    <div class="carte-connexion">
        <div class="logo-connexion">
            <span class="icone-logo"><?= icone('entreprise', 34) ?></span>
            <h1><?= e(NOM_ENTREPRISE) ?></h1>
            <p class="sous-titre">Connecte-toi à ton espace de gestion</p>
        </div>
        <?php if ($erreur): ?><p class="alerte alerte-danger"><?= e($erreur) ?></p><?php endif; ?>
        <form method="post">
            <label>Email</label>
            <input type="email" name="email" required autofocus>
            <label>Mot de passe</label>
            <input type="password" name="mot_de_passe" required>
            <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
        </form>
        <button id="btn-theme-login" class="btn-icone-theme" type="button" title="Changer de thème"><?= icone('theme', 20) ?></button>
    </div>
</div>
<script src="assets/js/script.js"></script>
</body>
</html>
