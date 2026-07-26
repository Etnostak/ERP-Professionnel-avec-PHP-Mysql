<?php
/**
 * INSTALL.PHP — à exécuter UNE SEULE FOIS après avoir importé database/erp.sql
 * pour créer ton compte administrateur, puis à SUPPRIMER du serveur.
 */
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

$erreur = '';
$succes = false;

// Empêche de recréer un admin si un utilisateur existe déjà (sécurité)
$deja_installe = (int)$pdo->query("SELECT COUNT(*) as total FROM utilisateurs")->fetch()['total'] > 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$deja_installe) {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mdp = $_POST['mot_de_passe'] ?? '';
    $mdp_confirm = $_POST['mot_de_passe_confirm'] ?? '';

    if (empty($nom) || empty($prenom) || empty($email) || empty($mdp)) {
        $erreur = "Merci de remplir tous les champs.";
    } elseif (strlen($mdp) < 8) {
        $erreur = "Le mot de passe doit contenir au moins 8 caractères.";
    } elseif ($mdp !== $mdp_confirm) {
        $erreur = "Les deux mots de passe ne correspondent pas.";
    } else {
        $hash = password_hash($mdp, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role) VALUES (?,?,?,?,'admin')");
        $stmt->execute([$nom, $prenom, $email, $hash]);
        $succes = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Installation - <?= e(NOM_ENTREPRISE) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="theme-light">
<div class="page-connexion">
    <div class="carte-connexion">
        <h1>Installation de l'ERP</h1>
        <?php if ($deja_installe): ?>
            <p class="alerte alerte-warning">Un compte existe déjà. Pour des raisons de sécurité, supprime ce fichier <code>install.php</code> et rends-toi sur <a href="login.php">la page de connexion</a>.</p>
        <?php elseif ($succes): ?>
            <p class="alerte alerte-success">Compte administrateur créé avec succès ! Supprime maintenant le fichier <code>install.php</code> du serveur, puis <a href="login.php">connecte-toi ici</a>.</p>
        <?php else: ?>
            <p>Crée ton compte administrateur pour démarrer.</p>
            <?php if ($erreur): ?><p class="alerte alerte-danger"><?= e($erreur) ?></p><?php endif; ?>
            <form method="post">
                <label>Prénom</label>
                <input type="text" name="prenom" required>
                <label>Nom</label>
                <input type="text" name="nom" required>
                <label>Email</label>
                <input type="email" name="email" required>
                <label>Mot de passe (8 caractères min.)</label>
                <input type="password" name="mot_de_passe" required minlength="8">
                <label>Confirmer le mot de passe</label>
                <input type="password" name="mot_de_passe_confirm" required minlength="8">
                <button type="submit" class="btn btn-primary">Créer le compte administrateur</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
