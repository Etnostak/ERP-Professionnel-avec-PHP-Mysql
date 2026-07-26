<?php
// Nécessite que includes/auth_check.php ait déjà été inclus (session, $pdo, $utilisateur_connecte, BASE_URL)
$page_titre = $page_titre ?? 'Tableau de bord';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_titre) ?> - <?= e(NOM_ENTREPRISE) ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
<script>
  (function() {
    var theme = localStorage.getItem('erp_theme') || 'light';
    document.documentElement.classList.add('theme-' + theme);
  })();
</script>
</head>
<body>
<div class="app-layout">

    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="contenu-principal">
        <header class="barre-superieure">
            <button class="btn-icone" id="btn-toggle-sidebar" title="Afficher/masquer le menu"><?= icone('menu') ?></button>
            <h2 class="titre-page"><?= e($page_titre) ?></h2>

            <div class="actions-barre-superieure">
                <button class="btn-icone" id="btn-theme" title="Changer de thème"><?= icone('theme') ?></button>

                <div class="dropdown-notifications">
                    <button class="btn-icone" id="btn-notifications" title="Notifications">
                        <?= icone('cloche') ?>
                        <span class="badge-notif" id="badge-notif-count" style="display:none;">0</span>
                    </button>
                    <div class="panneau-notifications" id="panneau-notifications">
                        <div class="panneau-notifications-header">
                            <span>Notifications</span>
                            <button id="btn-tout-marquer-lu" class="lien-discret">Tout marquer comme lu</button>
                        </div>
                        <div id="liste-notifications" class="liste-notifications">
                            <p class="notif-vide">Chargement...</p>
                        </div>
                    </div>
                </div>

                <div class="menu-utilisateur">
                    <span class="nom-utilisateur"><?= e($utilisateur_connecte['prenom']) ?> <?= e($utilisateur_connecte['nom']) ?></span>
                    <span class="badge-role badge-role-<?= e($utilisateur_connecte['role']) ?>"><?= $utilisateur_connecte['role'] === 'admin' ? 'Admin' : 'Employé' ?></span>
                    <a href="<?= BASE_URL ?>/logout.php" class="btn-icone" title="Déconnexion"><?= icone('sortie') ?></a>
                </div>
            </div>
        </header>

        <main class="zone-contenu">
            <?php afficher_flash_message(); ?>
