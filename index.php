<?php
require_once __DIR__ . '/includes/auth_check.php';
$page_titre = 'Tableau de bord';

$nb_clients = $pdo->query("SELECT COUNT(*) as total FROM clients")->fetch()['total'];
$nb_produits = $pdo->query("SELECT COUNT(*) as total FROM produits")->fetch()['total'];
$nb_stock_bas = $pdo->query("SELECT COUNT(*) as total FROM produits WHERE quantite_stock <= seuil_alerte")->fetch()['total'];
$ca_mois = $pdo->query("SELECT COALESCE(SUM(total_ttc),0) as total FROM factures WHERE statut IN ('payee','envoyee') AND MONTH(date_facture) = MONTH(CURDATE()) AND YEAR(date_facture) = YEAR(CURDATE())")->fetch()['total'];
$nb_factures_retard = $pdo->query("SELECT COUNT(*) as total FROM factures WHERE statut = 'en_retard'")->fetch()['total'];
$nb_commandes_attente = $pdo->query("SELECT COUNT(*) as total FROM commandes_achat WHERE statut = 'en_attente'")->fetch()['total'];

$dernieres_factures = $pdo->query("SELECT f.*, c.nom as client_nom FROM factures f
                                    JOIN clients c ON c.id = f.client_id
                                    ORDER BY f.date_creation DESC LIMIT 6")->fetchAll();

$derniers_clients = $pdo->query("SELECT * FROM clients ORDER BY date_creation DESC LIMIT 5")->fetchAll();

$statuts_labels = [
    'brouillon' => ['Brouillon', 'neutre'], 'envoyee' => ['Envoyée', 'info'],
    'payee' => ['Payée', 'succes'], 'en_retard' => ['En retard', 'danger'], 'annulee' => ['Annulée', 'neutre'],
];

require_once __DIR__ . '/includes/header.php';
?>

<div class="grille-cartes-stats">
    <div class="carte-stat">
        <div class="icone"><?= icone('clients', 26) ?></div>
        <div class="valeur"><?= $nb_clients ?></div>
        <div class="label">Clients enregistrés</div>
    </div>
    <div class="carte-stat">
        <div class="icone"><?= icone('stock', 26) ?></div>
        <div class="valeur"><?= $nb_produits ?></div>
        <div class="label">Produits en catalogue <?php if ($nb_stock_bas > 0): ?><span class="badge badge-warning"><?= $nb_stock_bas ?> en alerte</span><?php endif; ?></div>
    </div>
    <div class="carte-stat">
        <div class="icone"><?= icone('argent', 26) ?></div>
        <div class="valeur"><?= formater_montant($ca_mois) ?></div>
        <div class="label">Chiffre d'affaires ce mois</div>
    </div>
    <div class="carte-stat">
        <div class="icone"><?= icone('alerte', 26) ?></div>
        <div class="valeur"><?= $nb_factures_retard ?></div>
        <div class="label">Factures en retard</div>
    </div>
    <div class="carte-stat">
        <div class="icone"><?= icone('panier', 26) ?></div>
        <div class="valeur"><?= $nb_commandes_attente ?></div>
        <div class="label">Commandes fournisseur en attente</div>
    </div>
</div>

<div class="ligne-champs">
    <div class="carte">
        <div class="entete-section"><h1>Dernières factures</h1><a href="modules/ventes/index.php" class="btn btn-secondaire btn-sm">Voir tout</a></div>
        <div class="table-responsive">
        <?php if (empty($dernieres_factures)): ?>
            <p class="etat-vide">Aucune facture pour le moment.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>N°</th><th>Client</th><th>Montant</th><th>Statut</th></tr></thead>
                <tbody>
                <?php foreach ($dernieres_factures as $f): $s = $statuts_labels[$f['statut']]; ?>
                    <tr>
                        <td><a href="modules/ventes/facture.php?id=<?= $f['id'] ?>"><?= e($f['numero_facture']) ?></a></td>
                        <td><?= e($f['client_nom']) ?></td>
                        <td><?= formater_montant($f['total_ttc']) ?></td>
                        <td><span class="badge badge-<?= $s[1] ?>"><?= $s[0] ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        </div>
    </div>

    <div class="carte">
        <div class="entete-section"><h1>Derniers clients</h1><a href="modules/clients/index.php" class="btn btn-secondaire btn-sm">Voir tout</a></div>
        <div class="table-responsive">
        <?php if (empty($derniers_clients)): ?>
            <p class="etat-vide">Aucun client pour le moment.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>Nom</th><th>Entreprise</th><th>Ville</th></tr></thead>
                <tbody>
                <?php foreach ($derniers_clients as $c): ?>
                    <tr>
                        <td><?= e($c['nom']) ?></td>
                        <td><?= e($c['entreprise'] ?: '-') ?></td>
                        <td><?= e($c['ville'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
