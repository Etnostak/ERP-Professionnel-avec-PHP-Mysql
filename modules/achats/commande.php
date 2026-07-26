<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$commande_id = (int)($_GET['id'] ?? 0);
$commande = null;
$lignes_existantes = [];

if ($commande_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM commandes_achat WHERE id = ?");
    $stmt->execute([$commande_id]);
    $commande = $stmt->fetch();
    if (!$commande) { flash_message('error', 'Commande introuvable.'); redirect('index.php'); }

    $stmt = $pdo->prepare("SELECT cl.*, p.nom as produit_nom, p.reference FROM commandes_achat_lignes cl JOIN produits p ON p.id = cl.produit_id WHERE commande_id = ?");
    $stmt->execute([$commande_id]);
    $lignes_existantes = $stmt->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf_token($_POST['csrf_token'] ?? '')) redirect($commande_id ? "commande.php?id={$commande_id}" : 'commande.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'marquer_recue') {
        exiger_role_admin();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM commandes_achat_lignes WHERE commande_id = ?");
            $stmt->execute([$commande_id]);
            foreach ($stmt->fetchAll() as $ligne) {
                $pdo->prepare("UPDATE produits SET quantite_stock = quantite_stock + ? WHERE id = ?")->execute([$ligne['quantite'], $ligne['produit_id']]);
                $pdo->prepare("INSERT INTO mouvements_stock (produit_id, type, quantite, motif, user_id) VALUES (?, 'entree', ?, ?, ?)")
                    ->execute([$ligne['produit_id'], $ligne['quantite'], 'Réception commande fournisseur', $_SESSION['user_id']]);
            }
            $pdo->prepare("UPDATE commandes_achat SET statut = 'recue' WHERE id = ?")->execute([$commande_id]);
            $pdo->commit();
            flash_message('success', 'Commande marquée comme reçue, le stock a été mis à jour.');
        } catch (Exception $e) {
            $pdo->rollBack();
            flash_message('error', 'Erreur : ' . $e->getMessage());
        }
        redirect("commande.php?id={$commande_id}");
    }

    if ($action === 'annuler') {
        exiger_role_admin();
        $pdo->prepare("UPDATE commandes_achat SET statut = 'annulee' WHERE id = ?")->execute([$commande_id]);
        flash_message('success', 'Commande annulée.');
        redirect("commande.php?id={$commande_id}");
    }

    if ($action === 'enregistrer') {
        $fournisseur_id = (int)($_POST['fournisseur_id'] ?? 0);
        $date_commande = $_POST['date_commande'] ?? date('Y-m-d');
        $produits_ids = $_POST['produit_id'] ?? [];
        $quantites = $_POST['quantite'] ?? [];
        $prix_unitaires = $_POST['prix_unitaire'] ?? [];

        if ($fournisseur_id <= 0) {
            flash_message('error', 'Sélectionne un fournisseur.');
            redirect($commande_id ? "commande.php?id={$commande_id}" : 'commande.php');
        }

        $total = 0; $lignes = [];
        foreach ($produits_ids as $i => $pid) {
            $pid = (int)$pid;
            $qte = (float)str_replace(',', '.', $quantites[$i] ?? 0);
            $pu = (float)str_replace(',', '.', $prix_unitaires[$i] ?? 0);
            if ($pid <= 0 || $qte <= 0) continue;
            $total += $qte * $pu;
            $lignes[] = ['produit_id' => $pid, 'quantite' => $qte, 'prix_unitaire' => $pu];
        }

        if (empty($lignes)) {
            flash_message('error', 'Ajoute au moins un produit à la commande.');
            redirect($commande_id ? "commande.php?id={$commande_id}" : 'commande.php');
        }

        $pdo->beginTransaction();
        try {
            if ($commande_id > 0) {
                $pdo->prepare("UPDATE commandes_achat SET fournisseur_id=?, date_commande=?, total=? WHERE id=?")
                    ->execute([$fournisseur_id, $date_commande, $total, $commande_id]);
                $pdo->prepare("DELETE FROM commandes_achat_lignes WHERE commande_id = ?")->execute([$commande_id]);
                $id_finale = $commande_id;
            } else {
                $numero = generer_numero('CMD', $pdo, 'commandes_achat', 'id');
                $pdo->prepare("INSERT INTO commandes_achat (numero, fournisseur_id, date_commande, total, user_id) VALUES (?,?,?,?,?)")
                    ->execute([$numero, $fournisseur_id, $date_commande, $total, $_SESSION['user_id']]);
                $id_finale = $pdo->lastInsertId();
            }
            $stmt_ligne = $pdo->prepare("INSERT INTO commandes_achat_lignes (commande_id, produit_id, quantite, prix_unitaire) VALUES (?,?,?,?)");
            foreach ($lignes as $l) {
                $stmt_ligne->execute([$id_finale, $l['produit_id'], $l['quantite'], $l['prix_unitaire']]);
            }
            $pdo->commit();
            flash_message('success', $commande_id ? 'Commande modifiée.' : 'Commande créée avec succès.');
            redirect("commande.php?id={$id_finale}");
        } catch (Exception $e) {
            $pdo->rollBack();
            flash_message('error', 'Erreur : ' . $e->getMessage());
            redirect($commande_id ? "commande.php?id={$commande_id}" : 'commande.php');
        }
    }
}

$fournisseurs = $pdo->query("SELECT id, nom FROM fournisseurs ORDER BY nom")->fetchAll();
$produits = $pdo->query("SELECT id, nom, reference, prix_achat FROM produits ORDER BY nom")->fetchAll();
$statuts_labels = ['en_attente' => ['En attente', 'warning'], 'recue' => ['Reçue', 'succes'], 'annulee' => ['Annulée', 'neutre']];

$page_titre = $commande ? 'Commande ' . $commande['numero'] : 'Nouvelle commande fournisseur';
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="entete-section">
    <h1><?= e($page_titre) ?></h1>
    <div class="flex">
        <?php if ($commande): ?><span class="badge badge-<?= $statuts_labels[$commande['statut']][1] ?>"><?= $statuts_labels[$commande['statut']][0] ?></span><?php endif; ?>
        <a href="index.php" class="btn btn-secondaire">&larr; Retour</a>
    </div>
</div>

<?php if ($commande && $commande['statut'] === 'en_attente'): ?>
<div class="carte flex">
    <form method="post" data-confirmer-suppression="Confirmer la réception de cette commande ? Le stock sera automatiquement mis à jour.">
        <input type="hidden" name="action" value="marquer_recue">
        <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
        <button type="submit" class="btn btn-success"><?= icone('valide', 16) ?> Marquer comme reçue (met à jour le stock)</button>
    </form>
    <?php if ($_SESSION['user_role'] === 'admin'): ?>
    <form method="post" data-confirmer-suppression="Annuler cette commande ?">
        <input type="hidden" name="action" value="annuler">
        <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
        <button type="submit" class="btn btn-danger">Annuler la commande</button>
    </form>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="carte">
    <form method="post" id="form-commande">
        <input type="hidden" name="action" value="enregistrer">
        <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
        <div class="ligne-champs">
            <div>
                <label>Fournisseur *</label>
                <select name="fournisseur_id" required <?= $commande && $commande['statut'] !== 'en_attente' ? 'disabled' : '' ?>>
                    <option value="">-- Choisir --</option>
                    <?php foreach ($fournisseurs as $f): ?>
                        <option value="<?= $f['id'] ?>" <?= ($commande && $commande['fournisseur_id'] == $f['id']) ? 'selected' : '' ?>><?= e($f['nom']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label>Date de commande</label><input type="date" name="date_commande" value="<?= $commande ? $commande['date_commande'] : date('Y-m-d') ?>" <?= $commande && $commande['statut'] !== 'en_attente' ? 'disabled' : '' ?>></div>
        </div>

        <h2 style="margin-top:20px;margin-bottom:10px;">Produits commandés</h2>
        <table>
            <thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire (achat)</th><th>Total</th><th></th></tr></thead>
            <tbody id="corps-lignes"></tbody>
        </table>
        <?php if (!$commande || $commande['statut'] === 'en_attente'): ?>
        <button type="button" class="btn btn-secondaire btn-sm mt-16" onclick="ajouterLigne()">+ Ajouter un produit</button>
        <?php endif; ?>

        <div class="flex-fin mt-16" style="font-size:1.1rem;">
            Total : <strong id="affiche-total">0 FCFA</strong>
        </div>

        <?php if (!$commande || $commande['statut'] === 'en_attente'): ?>
        <div class="flex-fin mt-16">
            <button type="submit" class="btn btn-primary"><?= icone('enregistrer', 16) ?> Enregistrer la commande</button>
        </div>
        <?php endif; ?>
    </form>
</div>

<script>
var PRODUITS = <?= json_encode($produits, JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var LIGNES_EXISTANTES = <?= json_encode($lignes_existantes, JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
var LECTURE_SEULE = <?= ($commande && $commande['statut'] !== 'en_attente') ? 'true' : 'false' ?>;

function optionsProduits(idSelectionne) {
    var html = '<option value="">-- Choisir un produit --</option>';
    PRODUITS.forEach(function(p) {
        var sel = (idSelectionne == p.id) ? 'selected' : '';
        html += '<option value="' + p.id + '" data-prix="' + p.prix_achat + '" ' + sel + '>' + p.reference + ' — ' + p.nom + '</option>';
    });
    return html;
}

function ajouterLigne(ligne) {
    ligne = ligne || {};
    var tr = document.createElement('tr');
    var disabledAttr = LECTURE_SEULE ? 'disabled' : '';
    tr.innerHTML =
        '<td><select name="produit_id[]" onchange="quandProduitChange(this)" ' + disabledAttr + '>' + optionsProduits(ligne.produit_id) + '</select></td>' +
        '<td><input type="number" step="0.01" name="quantite[]" value="' + (ligne.quantite || 1) + '" style="width:90px;" oninput="recalculer()" ' + disabledAttr + '></td>' +
        '<td><input type="number" step="0.01" name="prix_unitaire[]" value="' + (ligne.prix_unitaire || 0) + '" style="width:120px;" oninput="recalculer()" ' + disabledAttr + '></td>' +
        '<td class="total-ligne-affiche">0 FCFA</td>' +
        '<td>' + (LECTURE_SEULE ? '' : '<button type="button" class="btn btn-danger btn-sm" onclick="this.closest(\'tr\').remove(); recalculer();">&times;</button>') + '</td>';
    document.getElementById('corps-lignes').appendChild(tr);
    recalculer();
}

function quandProduitChange(select) {
    var option = select.options[select.selectedIndex];
    var tr = select.closest('tr');
    if (option.value) tr.querySelector('input[name="prix_unitaire[]"]').value = option.getAttribute('data-prix');
    recalculer();
}

function recalculer() {
    var total = 0;
    document.querySelectorAll('#corps-lignes tr').forEach(function(tr) {
        var qte = parseFloat(tr.querySelector('input[name="quantite[]"]').value) || 0;
        var pu = parseFloat(tr.querySelector('input[name="prix_unitaire[]"]').value) || 0;
        var t = qte * pu;
        tr.querySelector('.total-ligne-affiche').textContent = t.toLocaleString('fr-FR') + ' FCFA';
        total += t;
    });
    document.getElementById('affiche-total').textContent = total.toLocaleString('fr-FR') + ' FCFA';
}

if (LIGNES_EXISTANTES.length > 0) LIGNES_EXISTANTES.forEach(function(l) { ajouterLigne(l); });
else ajouterLigne();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
