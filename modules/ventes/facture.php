<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$facture_id = (int)($_GET['id'] ?? 0);
$facture = null;
$lignes_existantes = [];

if ($facture_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM factures WHERE id = ?");
    $stmt->execute([$facture_id]);
    $facture = $stmt->fetch();
    if (!$facture) { flash_message('error', 'Facture introuvable.'); redirect('index.php'); }

    $stmt = $pdo->prepare("SELECT * FROM facture_lignes WHERE facture_id = ?");
    $stmt->execute([$facture_id]);
    $lignes_existantes = $stmt->fetchAll();
}

// ---------- Traitement des actions ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf_token($_POST['csrf_token'] ?? '')) {
        flash_message('error', 'Session expirée, merci de réessayer.');
        redirect($facture_id ? "facture.php?id={$facture_id}" : 'facture.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'changer_statut') {
        $nouveau_statut = $_POST['statut'] ?? '';
        if (in_array($nouveau_statut, ['brouillon','envoyee','payee','en_retard','annulee'], true)) {
            $pdo->prepare("UPDATE factures SET statut = ? WHERE id = ?")->execute([$nouveau_statut, $facture_id]);
            flash_message('success', 'Statut de la facture mis à jour.');
        }
        redirect("facture.php?id={$facture_id}");
    }

    if ($action === 'enregistrer') {
        $client_id = (int)($_POST['client_id'] ?? 0);
        $date_facture = $_POST['date_facture'] ?? date('Y-m-d');
        $date_echeance = $_POST['date_echeance'] ?? null;
        $tva = (float)($_POST['tva'] ?? 18);
        $notes = trim($_POST['notes'] ?? '');

        $produits_ids = $_POST['produit_id'] ?? [];
        $descriptions = $_POST['description'] ?? [];
        $quantites = $_POST['quantite'] ?? [];
        $prix_unitaires = $_POST['prix_unitaire'] ?? [];

        if ($client_id <= 0 || empty($descriptions)) {
            flash_message('error', 'Sélectionne un client et ajoute au moins une ligne.');
            redirect($facture_id ? "facture.php?id={$facture_id}" : 'facture.php');
        }

        $total_ht = 0;
        $lignes = [];
        foreach ($descriptions as $i => $desc) {
            $desc = trim($desc);
            $qte = (float)str_replace(',', '.', $quantites[$i] ?? 0);
            $pu = (float)str_replace(',', '.', $prix_unitaires[$i] ?? 0);
            if ($desc === '' || $qte <= 0) continue;
            $total_ligne = $qte * $pu;
            $total_ht += $total_ligne;
            $lignes[] = [
                'produit_id' => (int)($produits_ids[$i] ?? 0) ?: null,
                'description' => $desc,
                'quantite' => $qte,
                'prix_unitaire' => $pu,
                'total_ligne' => $total_ligne,
            ];
        }

        if (empty($lignes)) {
            flash_message('error', 'Merci d\'ajouter au moins une ligne valide.');
            redirect($facture_id ? "facture.php?id={$facture_id}" : 'facture.php');
        }

        $total_ttc = $total_ht * (1 + $tva / 100);

        $pdo->beginTransaction();
        try {
            if ($facture_id > 0) {
                $pdo->prepare("UPDATE factures SET client_id=?, date_facture=?, date_echeance=?, tva=?, total_ht=?, total_ttc=?, notes=? WHERE id=?")
                    ->execute([$client_id, $date_facture, $date_echeance ?: null, $tva, $total_ht, $total_ttc, $notes, $facture_id]);
                $pdo->prepare("DELETE FROM facture_lignes WHERE facture_id = ?")->execute([$facture_id]);
                $id_facture_finale = $facture_id;
            } else {
                $numero = generer_numero('FAC', $pdo, 'factures', 'id');
                $pdo->prepare("INSERT INTO factures (numero_facture, client_id, date_facture, date_echeance, tva, total_ht, total_ttc, notes, user_id) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([$numero, $client_id, $date_facture, $date_echeance ?: null, $tva, $total_ht, $total_ttc, $notes, $_SESSION['user_id']]);
                $id_facture_finale = $pdo->lastInsertId();
            }

            $stmt_ligne = $pdo->prepare("INSERT INTO facture_lignes (facture_id, produit_id, description, quantite, prix_unitaire, total_ligne) VALUES (?,?,?,?,?,?)");
            foreach ($lignes as $l) {
                $stmt_ligne->execute([$id_facture_finale, $l['produit_id'], $l['description'], $l['quantite'], $l['prix_unitaire'], $l['total_ligne']]);

                // Décrémente le stock uniquement à la création (pas lors des modifications) pour éviter les doublons
                if (!$facture_id && $l['produit_id']) {
                    $pdo->prepare("UPDATE produits SET quantite_stock = quantite_stock - ? WHERE id = ?")->execute([$l['quantite'], $l['produit_id']]);
                    $pdo->prepare("INSERT INTO mouvements_stock (produit_id, type, quantite, motif, user_id) VALUES (?, 'sortie', ?, ?, ?)")
                        ->execute([$l['produit_id'], $l['quantite'], 'Vente - facture', $_SESSION['user_id']]);
                }
            }

            $pdo->commit();
            flash_message('success', $facture_id ? 'Facture modifiée avec succès.' : 'Facture créée avec succès.');
            redirect("facture.php?id={$id_facture_finale}");
        } catch (Exception $e) {
            $pdo->rollBack();
            flash_message('error', 'Erreur lors de l\'enregistrement : ' . $e->getMessage());
            redirect($facture_id ? "facture.php?id={$facture_id}" : 'facture.php');
        }
    }
}

$clients = $pdo->query("SELECT id, nom, entreprise FROM clients ORDER BY nom")->fetchAll();
$produits = $pdo->query("SELECT id, nom, reference, prix_vente FROM produits ORDER BY nom")->fetchAll();

$statuts_labels = [
    'brouillon' => ['Brouillon', 'neutre'], 'envoyee' => ['Envoyée', 'info'],
    'payee' => ['Payée', 'succes'], 'en_retard' => ['En retard', 'danger'], 'annulee' => ['Annulée', 'neutre'],
];

$page_titre = $facture ? 'Facture ' . $facture['numero_facture'] : 'Nouvelle facture';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="entete-section">
    <h1><?= e($page_titre) ?></h1>
    <div class="flex">
        <?php if ($facture): ?>
            <span class="badge badge-<?= $statuts_labels[$facture['statut']][1] ?>"><?= $statuts_labels[$facture['statut']][0] ?></span>
            <button class="btn btn-secondaire" onclick="window.print()"><?= icone('imprimer', 16) ?> Imprimer</button>
        <?php endif; ?>
        <a href="index.php" class="btn btn-secondaire">&larr; Retour</a>
    </div>
</div>

<?php if ($facture): ?>
<div class="carte" id="zone-statut">
    <form method="post" class="flex">
        <input type="hidden" name="action" value="changer_statut">
        <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
        <label style="margin:0;">Changer le statut :</label>
        <select name="statut" onchange="this.form.submit()">
            <?php foreach ($statuts_labels as $val => $lbl): ?>
                <option value="<?= $val ?>" <?= $facture['statut'] === $val ? 'selected' : '' ?>><?= $lbl[0] ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>
<?php endif; ?>

<div class="carte">
    <form method="post" id="form-facture">
        <input type="hidden" name="action" value="enregistrer">
        <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">

        <div class="ligne-champs-3">
            <div>
                <label>Client *</label>
                <select name="client_id" required>
                    <option value="">-- Choisir --</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= ($facture && $facture['client_id'] == $c['id']) ? 'selected' : '' ?>>
                            <?= e($c['nom']) ?><?= $c['entreprise'] ? ' (' . e($c['entreprise']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label>Date de facture</label><input type="date" name="date_facture" value="<?= $facture ? $facture['date_facture'] : date('Y-m-d') ?>"></div>
            <div><label>Date d'échéance</label><input type="date" name="date_echeance" value="<?= $facture ? $facture['date_echeance'] : date('Y-m-d', strtotime('+30 days')) ?>"></div>
        </div>

        <h2 style="margin-top:20px;margin-bottom:10px;">Lignes de facture</h2>
        <table id="table-lignes">
            <thead><tr><th>Produit</th><th>Description</th><th>Qté</th><th>Prix unitaire</th><th>Total</th><th></th></tr></thead>
            <tbody id="corps-lignes"></tbody>
        </table>
        <button type="button" class="btn btn-secondaire btn-sm mt-16" onclick="ajouterLigne()">+ Ajouter une ligne</button>

        <div class="ligne-champs mt-16">
            <div><label>TVA (%)</label><input type="number" step="0.01" name="tva" id="champ-tva" value="<?= $facture ? $facture['tva'] : 18 ?>" oninput="recalculerTotaux()"></div>
            <div>
                <label>Notes</label>
                <textarea name="notes"><?= $facture ? e($facture['notes']) : '' ?></textarea>
            </div>
        </div>

        <div class="flex-fin mt-16" style="font-size:1.1rem;">
            <div>
                Total HT : <strong id="affiche-total-ht">0 FCFA</strong> &nbsp;|&nbsp;
                Total TTC : <strong id="affiche-total-ttc">0 FCFA</strong>
            </div>
        </div>

        <div class="flex-fin mt-16">
            <button type="submit" class="btn btn-primary"><?= icone('enregistrer', 16) ?> Enregistrer la facture</button>
        </div>
    </form>
</div>

<script>
var PRODUITS = <?= json_encode($produits, JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var LIGNES_EXISTANTES = <?= json_encode($lignes_existantes, JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var compteurLignes = 0;

function optionsProduits(produitIdSelectionne) {
    var html = '<option value="">-- Produit libre --</option>';
    PRODUITS.forEach(function(p) {
        var selected = (produitIdSelectionne == p.id) ? 'selected' : '';
        html += '<option value="' + p.id + '" data-prix="' + p.prix_vente + '" data-nom="' + p.nom + '" ' + selected + '>' + p.reference + ' — ' + p.nom + '</option>';
    });
    return html;
}

function ajouterLigne(ligneExistante) {
    ligneExistante = ligneExistante || {};
    var idx = compteurLignes++;
    var tr = document.createElement('tr');
    tr.innerHTML =
        '<td><select onchange="quandProduitChange(this)">' + optionsProduits(ligneExistante.produit_id) + '</select></td>' +
        '<td><input type="text" name="description[]" value="' + (ligneExistante.description ? ligneExistante.description.replace(/"/g,'&quot;') : '') + '" required></td>' +
        '<td><input type="number" step="0.01" name="quantite[]" value="' + (ligneExistante.quantite || 1) + '" min="0.01" style="width:80px;" oninput="recalculerTotaux()"></td>' +
        '<td><input type="number" step="0.01" name="prix_unitaire[]" value="' + (ligneExistante.prix_unitaire || 0) + '" style="width:110px;" oninput="recalculerTotaux()"></td>' +
        '<td class="total-ligne-affiche">0 FCFA</td>' +
        '<td><button type="button" class="btn btn-danger btn-sm" onclick="this.closest(\'tr\').remove(); recalculerTotaux();">&times;</button></td>';

    // Ajoute le champ caché produit_id juste après le select
    var tdSelect = tr.querySelector('td');
    var hidden = document.createElement('input');
    hidden.type = 'hidden'; hidden.name = 'produit_id[]';
    hidden.value = ligneExistante.produit_id || '';
    tdSelect.appendChild(hidden);
    tr.querySelector('select').addEventListener('change', function() {
        hidden.value = this.value;
    });

    document.getElementById('corps-lignes').appendChild(tr);
    recalculerTotaux();
}

function quandProduitChange(select) {
    var option = select.options[select.selectedIndex];
    var tr = select.closest('tr');
    if (option.value) {
        tr.querySelector('input[name="prix_unitaire[]"]').value = option.getAttribute('data-prix');
        var descInput = tr.querySelector('input[name="description[]"]');
        if (!descInput.value) descInput.value = option.getAttribute('data-nom');
    }
    recalculerTotaux();
}

function recalculerTotaux() {
    var totalHT = 0;
    document.querySelectorAll('#corps-lignes tr').forEach(function(tr) {
        var qte = parseFloat(tr.querySelector('input[name="quantite[]"]').value) || 0;
        var pu = parseFloat(tr.querySelector('input[name="prix_unitaire[]"]').value) || 0;
        var totalLigne = qte * pu;
        tr.querySelector('.total-ligne-affiche').textContent = totalLigne.toLocaleString('fr-FR') + ' FCFA';
        totalHT += totalLigne;
    });
    var tva = parseFloat(document.getElementById('champ-tva').value) || 0;
    var totalTTC = totalHT * (1 + tva / 100);
    document.getElementById('affiche-total-ht').textContent = totalHT.toLocaleString('fr-FR') + ' FCFA';
    document.getElementById('affiche-total-ttc').textContent = totalTTC.toLocaleString('fr-FR') + ' FCFA';
}

// Initialisation : charge les lignes existantes ou une ligne vide
if (LIGNES_EXISTANTES.length > 0) {
    LIGNES_EXISTANTES.forEach(function(l) { ajouterLigne(l); });
} else {
    ajouterLigne();
}
</script>

<style>
@media print {
    .barre-laterale, .barre-superieure, #zone-statut, .btn { display: none !important; }
    .zone-contenu { padding: 0; }
}
</style>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
