<?php
$chemin_actuel = $_SERVER['PHP_SELF'];
function lien_actif($motif, $chemin) {
    return strpos($chemin, $motif) !== false ? 'lien-actif' : '';
}
?>
<aside class="barre-laterale" id="barre-laterale">
    <div class="logo-app">
        <span class="icone-logo"><?= icone('entreprise', 22) ?></span>
        <span class="nom-app"><?= e(NOM_ENTREPRISE) ?></span>
    </div>
    <nav class="navigation-menu">
        <a href="<?= BASE_URL ?>/index.php" class="<?= lien_actif('index.php', $chemin_actuel) && !strpos($chemin_actuel,'modules') ? 'lien-actif' : '' ?>">
            <span class="icone-menu"><?= icone('tableau-bord') ?></span> Tableau de bord
        </a>
        <a href="<?= BASE_URL ?>/modules/clients/index.php" class="<?= lien_actif('clients', $chemin_actuel) ?>">
            <span class="icone-menu"><?= icone('clients') ?></span> Clients (CRM)
        </a>
        <a href="<?= BASE_URL ?>/modules/stock/produits.php" class="<?= lien_actif('stock', $chemin_actuel) ?>">
            <span class="icone-menu"><?= icone('stock') ?></span> Stock / Inventaire
        </a>
        <a href="<?= BASE_URL ?>/modules/ventes/index.php" class="<?= lien_actif('ventes', $chemin_actuel) ?>">
            <span class="icone-menu"><?= icone('ventes') ?></span> Ventes / Factures
        </a>
        <a href="<?= BASE_URL ?>/modules/achats/index.php" class="<?= lien_actif('achats', $chemin_actuel) ?>">
            <span class="icone-menu"><?= icone('achats') ?></span> Achats / Fournisseurs
        </a>
        <?php if ($_SESSION['user_role'] === 'admin'): ?>
        <a href="<?= BASE_URL ?>/modules/analyses/index.php" class="<?= lien_actif('analyses', $chemin_actuel) ?>">
            <span class="icone-menu"><?= icone('analyses') ?></span> Analyses & Data
        </a>
        <a href="<?= BASE_URL ?>/modules/rh/index.php" class="<?= lien_actif('rh', $chemin_actuel) ?>">
            <span class="icone-menu"><?= icone('employes') ?></span> RH / Employés
        </a>
        <a href="<?= BASE_URL ?>/modules/utilisateurs/index.php" class="<?= lien_actif('utilisateurs', $chemin_actuel) ?>">
            <span class="icone-menu"><?= icone('cle') ?></span> Comptes utilisateurs
        </a>
        <?php endif; ?>
    </nav>
</aside>
