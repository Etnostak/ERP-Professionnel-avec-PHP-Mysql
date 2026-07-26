<?php
require_once __DIR__ . '/../../includes/auth_check.php';
exiger_role_admin(); // Données financières sensibles : réservé aux admins
$page_titre = 'Analyses & Statistiques';

// ---------- Filtre de période ----------
$annee = (int)($_GET['annee'] ?? date('Y'));
$annees_disponibles = $pdo->query("
    SELECT DISTINCT YEAR(date_facture) as an FROM factures
    UNION SELECT DISTINCT YEAR(date_commande) FROM commandes_achat
    ORDER BY an DESC
")->fetchAll(PDO::FETCH_COLUMN);
if (empty($annees_disponibles)) $annees_disponibles = [date('Y')];
if (!in_array($annee, $annees_disponibles)) $annee = $annees_disponibles[0];

// ---------- KPIs globaux ----------
$ca_total = (float)$pdo->query("SELECT COALESCE(SUM(total_ttc),0) as v FROM factures WHERE statut IN ('payee','envoyee','en_retard') AND YEAR(date_facture) = {$annee}")->fetch()['v'];
$ca_ht_total = (float)$pdo->query("SELECT COALESCE(SUM(total_ht),0) as v FROM factures WHERE statut IN ('payee','envoyee','en_retard') AND YEAR(date_facture) = {$annee}")->fetch()['v'];
$achats_total = (float)$pdo->query("SELECT COALESCE(SUM(total),0) as v FROM commandes_achat WHERE statut = 'recue' AND YEAR(date_commande) = {$annee}")->fetch()['v'];
$nb_factures = (int)$pdo->query("SELECT COUNT(*) as v FROM factures WHERE YEAR(date_facture) = {$annee}")->fetch()['v'];
$panier_moyen = $nb_factures > 0 ? $ca_total / $nb_factures : 0;
$marge_estimee = $ca_ht_total - $achats_total;
$valeur_stock = (float)$pdo->query("SELECT COALESCE(SUM(quantite_stock * prix_achat),0) as v FROM produits")->fetch()['v'];
$nb_factures_impayees = (int)$pdo->query("SELECT COUNT(*) as v FROM factures WHERE statut IN ('envoyee','en_retard')")->fetch()['v'];

// ---------- CA mensuel de l'année sélectionnée ----------
$stmt = $pdo->prepare("SELECT MONTH(date_facture) as mois, SUM(total_ttc) as total
                        FROM factures WHERE statut IN ('payee','envoyee','en_retard') AND YEAR(date_facture) = ?
                        GROUP BY MONTH(date_facture)");
$stmt->execute([$annee]);
$ca_par_mois = array_fill(1, 12, 0);
foreach ($stmt->fetchAll() as $row) $ca_par_mois[(int)$row['mois']] = (float)$row['total'];

// ---------- Achats mensuels de l'année sélectionnée ----------
$stmt = $pdo->prepare("SELECT MONTH(date_commande) as mois, SUM(total) as total
                        FROM commandes_achat WHERE statut = 'recue' AND YEAR(date_commande) = ?
                        GROUP BY MONTH(date_commande)");
$stmt->execute([$annee]);
$achats_par_mois = array_fill(1, 12, 0);
foreach ($stmt->fetchAll() as $row) $achats_par_mois[(int)$row['mois']] = (float)$row['total'];

// ---------- Répartition des factures par statut ----------
$repartition_statuts = $pdo->query("SELECT statut, COUNT(*) as total FROM factures GROUP BY statut")->fetchAll();
$labels_statuts = ['brouillon' => 'Brouillon', 'envoyee' => 'Envoyée', 'payee' => 'Payée', 'en_retard' => 'En retard', 'annulee' => 'Annulée'];

// ---------- Top 5 produits les plus vendus (en quantité) ----------
$top_produits = $pdo->query("
    SELECT COALESCE(p.nom, fl.description) as nom, SUM(fl.quantite) as quantite_totale, SUM(fl.total_ligne) as montant_total
    FROM facture_lignes fl
    LEFT JOIN produits p ON p.id = fl.produit_id
    LEFT JOIN factures f ON f.id = fl.facture_id
    WHERE f.statut IN ('payee','envoyee','en_retard')
    GROUP BY COALESCE(p.id, fl.description)
    ORDER BY quantite_totale DESC LIMIT 5
")->fetchAll();

// ---------- Top 5 clients par chiffre d'affaires ----------
$top_clients = $pdo->query("
    SELECT c.nom, c.entreprise, SUM(f.total_ttc) as total
    FROM factures f JOIN clients c ON c.id = f.client_id
    WHERE f.statut IN ('payee','envoyee','en_retard')
    GROUP BY c.id ORDER BY total DESC LIMIT 5
")->fetchAll();

// ---------- Valeur du stock par catégorie ----------
$stock_par_categorie = $pdo->query("
    SELECT COALESCE(cat.nom, 'Sans catégorie') as nom, SUM(p.quantite_stock * p.prix_achat) as valeur
    FROM produits p LEFT JOIN categories_produits cat ON cat.id = p.categorie_id
    GROUP BY cat.id ORDER BY valeur DESC
")->fetchAll();

$mois_labels = ['Jan','Fév','Mar','Avr','Mai','Juin','Juil','Août','Sep','Oct','Nov','Déc'];

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="entete-section">
    <h1>Analyses & Statistiques</h1>
    <form method="get">
        <select name="annee" onchange="this.form.submit()">
            <?php foreach ($annees_disponibles as $a): ?>
                <option value="<?= $a ?>" <?= $a == $annee ? 'selected' : '' ?>>Année <?= $a ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<div class="grille-cartes-stats">
    <div class="carte-stat"><div class="icone"><?= icone('argent', 26) ?></div><div class="valeur"><?= formater_montant($ca_total) ?></div><div class="label">Chiffre d'affaires <?= $annee ?></div></div>
    <div class="carte-stat"><div class="icone"><?= icone('panier', 26) ?></div><div class="valeur"><?= formater_montant($achats_total) ?></div><div class="label">Achats reçus <?= $annee ?></div></div>
    <div class="carte-stat"><div class="icone"><?= icone('analyses', 26) ?></div><div class="valeur"><?= formater_montant($marge_estimee) ?></div><div class="label">Marge brute estimée</div></div>
    <div class="carte-stat"><div class="icone"><?= icone('ventes', 26) ?></div><div class="valeur"><?= formater_montant($panier_moyen) ?></div><div class="label">Panier moyen par facture</div></div>
    <div class="carte-stat"><div class="icone"><?= icone('colis', 26) ?></div><div class="valeur"><?= formater_montant($valeur_stock) ?></div><div class="label">Valeur du stock (prix d'achat)</div></div>
    <div class="carte-stat"><div class="icone"><?= icone('alerte', 26) ?></div><div class="valeur"><?= $nb_factures_impayees ?></div><div class="label">Factures non soldées</div></div>
</div>

<div class="ligne-champs">
    <div class="carte">
        <h2 style="margin-bottom:14px;">Chiffre d'affaires vs Achats — <?= $annee ?></h2>
        <canvas id="graphique-ca-achats" height="180"></canvas>
    </div>
    <div class="carte">
        <h2 style="margin-bottom:14px;">Répartition des factures par statut</h2>
        <canvas id="graphique-statuts" height="180"></canvas>
    </div>
</div>

<div class="ligne-champs">
    <div class="carte">
        <h2 style="margin-bottom:14px;">Top 5 produits les plus vendus</h2>
        <canvas id="graphique-top-produits" height="200"></canvas>
    </div>
    <div class="carte">
        <h2 style="margin-bottom:14px;">Valeur du stock par catégorie</h2>
        <canvas id="graphique-stock-categorie" height="200"></canvas>
    </div>
</div>

<div class="carte">
    <h2 style="margin-bottom:14px;">Top 5 clients (chiffre d'affaires)</h2>
    <div class="table-responsive">
    <?php if (empty($top_clients)): ?>
        <p class="etat-vide">Pas encore assez de données.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Client</th><th>Entreprise</th><th>Chiffre d'affaires</th></tr></thead>
            <tbody>
            <?php foreach ($top_clients as $c): ?>
                <tr><td><?= e($c['nom']) ?></td><td><?= e($c['entreprise'] ?: '-') ?></td><td><?= formater_montant($c['total']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
(function() {
    var estSombre = document.documentElement.classList.contains('theme-dark');
    var couleurTexte = estSombre ? '#93a1b3' : '#6b7684';
    var couleurGrille = estSombre ? '#2a3444' : '#e3e7ed';
    var palette = ['#2563eb', '#16a34a', '#d97706', '#dc2626', '#9333ea', '#0891b2'];

    Chart.defaults.font.family = "Trebuchet MS, Verdana, Arial, sans-serif";
    Chart.defaults.color = couleurTexte;

    var moisLabels = <?= json_encode($mois_labels) ?>;
    var caParMois = <?= json_encode(array_values($ca_par_mois)) ?>;
    var achatsParMois = <?= json_encode(array_values($achats_par_mois)) ?>;

    new Chart(document.getElementById('graphique-ca-achats'), {
        type: 'bar',
        data: {
            labels: moisLabels,
            datasets: [
                { label: 'Chiffre d\'affaires', data: caParMois, backgroundColor: palette[0], borderRadius: 4 },
                { label: 'Achats', data: achatsParMois, backgroundColor: palette[2], borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            scales: {
                x: { grid: { color: couleurGrille } },
                y: { grid: { color: couleurGrille }, beginAtZero: true }
            }
        }
    });

    var labelsStatuts = <?= json_encode(array_map(fn($r) => $labels_statuts[$r['statut']] ?? $r['statut'], $repartition_statuts)) ?>;
    var donneesStatuts = <?= json_encode(array_map(fn($r) => (int)$r['total'], $repartition_statuts)) ?>;

    new Chart(document.getElementById('graphique-statuts'), {
        type: 'doughnut',
        data: {
            labels: labelsStatuts,
            datasets: [{ data: donneesStatuts, backgroundColor: palette }]
        },
        options: { responsive: true }
    });

    var labelsTopProduits = <?= json_encode(array_map(fn($p) => $p['nom'], $top_produits)) ?>;
    var quantitesTopProduits = <?= json_encode(array_map(fn($p) => (float)$p['quantite_totale'], $top_produits)) ?>;

    new Chart(document.getElementById('graphique-top-produits'), {
        type: 'bar',
        data: {
            labels: labelsTopProduits,
            datasets: [{ label: 'Quantité vendue', data: quantitesTopProduits, backgroundColor: palette[1], borderRadius: 4 }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { x: { grid: { color: couleurGrille }, beginAtZero: true }, y: { grid: { display: false } } }
        }
    });

    var labelsStockCat = <?= json_encode(array_map(fn($s) => $s['nom'], $stock_par_categorie)) ?>;
    var valeursStockCat = <?= json_encode(array_map(fn($s) => (float)$s['valeur'], $stock_par_categorie)) ?>;

    new Chart(document.getElementById('graphique-stock-categorie'), {
        type: 'pie',
        data: {
            labels: labelsStockCat,
            datasets: [{ data: valeursStockCat, backgroundColor: palette }]
        },
        options: { responsive: true }
    });
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
