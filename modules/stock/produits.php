<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$page_titre = 'Stock / Inventaire';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf_token($_POST['csrf_token'] ?? '')) {
        flash_message('error', 'Session expirée, merci de réessayer.');
        redirect('produits.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'enregistrer') {
        $id = (int)($_POST['id'] ?? 0);
        $reference = trim($_POST['reference'] ?? '');
        $nom = trim($_POST['nom'] ?? '');
        $categorie_id = (int)($_POST['categorie_id'] ?? 0) ?: null;
        $prix_achat = (float)str_replace(',', '.', $_POST['prix_achat'] ?? 0);
        $prix_vente = (float)str_replace(',', '.', $_POST['prix_vente'] ?? 0);
        $quantite_stock = (int)($_POST['quantite_stock'] ?? 0);
        $seuil_alerte = (int)($_POST['seuil_alerte'] ?? 5);
        $unite = trim($_POST['unite'] ?? 'unité');
        $description = trim($_POST['description'] ?? '');

        if (empty($reference) || empty($nom)) {
            flash_message('error', 'La référence et le nom du produit sont obligatoires.');
        } else {
            try {
                if ($id > 0) {
                    $stmt = $pdo->prepare("UPDATE produits SET reference=?, nom=?, categorie_id=?, prix_achat=?, prix_vente=?, seuil_alerte=?, unite=?, description=? WHERE id=?");
                    $stmt->execute([$reference, $nom, $categorie_id, $prix_achat, $prix_vente, $seuil_alerte, $unite, $description, $id]);
                    flash_message('success', 'Produit modifié avec succès.');
                } else {
                    $stmt = $pdo->prepare("INSERT INTO produits (reference, nom, categorie_id, prix_achat, prix_vente, quantite_stock, seuil_alerte, unite, description) VALUES (?,?,?,?,?,?,?,?,?)");
                    $stmt->execute([$reference, $nom, $categorie_id, $prix_achat, $prix_vente, $quantite_stock, $seuil_alerte, $unite, $description]);
                    flash_message('success', 'Produit ajouté avec succès.');
                }
            } catch (PDOException $e) {
                flash_message('error', 'Cette référence produit existe déjà.');
            }
        }
        redirect('produits.php');
    }

    if ($action === 'supprimer') {
        exiger_role_admin();
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM produits WHERE id=?")->execute([$id]);
        flash_message('success', 'Produit supprimé.');
        redirect('produits.php');
    }
}

$categories = $pdo->query("SELECT * FROM categories_produits ORDER BY nom")->fetchAll();

$recherche = trim($_GET['q'] ?? '');
$sql = "SELECT p.*, c.nom as categorie_nom FROM produits p LEFT JOIN categories_produits c ON c.id = p.categorie_id";
if ($recherche !== '') {
    $sql .= " WHERE p.nom LIKE :q OR p.reference LIKE :q";
}
$sql .= " ORDER BY p.nom";
$stmt = $pdo->prepare($sql);
if ($recherche !== '') $stmt->execute(['q' => '%' . $recherche . '%']);
else $stmt->execute();
$produits = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="entete-section">
    <h1>Produits (<?= count($produits) ?>)</h1>
    <div class="flex">
        <form method="get"><input type="text" name="q" placeholder="Rechercher..." value="<?= e($recherche) ?>"></form>
        <a href="categories.php" class="btn btn-secondaire">Catégories</a>
        <a href="mouvements.php" class="btn btn-secondaire">Mouvements de stock</a>
        <button class="btn btn-primary" data-ouvrir-modale="modale-produit" onclick="prepareAjoutProduit()">+ Nouveau produit</button>
    </div>
</div>

<div class="carte">
    <div class="table-responsive">
    <?php if (empty($produits)): ?>
        <p class="etat-vide">Aucun produit trouvé.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Référence</th><th>Nom</th><th>Catégorie</th><th>Prix achat</th><th>Prix vente</th><th>Stock</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($produits as $p): $stock_bas = $p['quantite_stock'] <= $p['seuil_alerte']; ?>
                <tr>
                    <td><?= e($p['reference']) ?></td>
                    <td><?= e($p['nom']) ?></td>
                    <td><?= e($p['categorie_nom'] ?: '-') ?></td>
                    <td><?= formater_montant($p['prix_achat']) ?></td>
                    <td><?= formater_montant($p['prix_vente']) ?></td>
                    <td>
                        <?= $p['quantite_stock'] ?> <?= e($p['unite']) ?>
                        <?php if ($stock_bas): ?><span class="badge badge-warning">Stock bas</span><?php endif; ?>
                    </td>
                    <td class="flex">
                        <button class="btn btn-secondaire btn-sm" onclick='prepareModifProduit(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Modifier</button>
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <form method="post" data-confirmer-suppression="Supprimer ce produit ?">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Suppr.</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    </div>
</div>

<div class="overlay-modale" id="modale-produit">
    <div class="modale">
        <div class="modale-entete">
            <h2 id="titre-modale-produit">Nouveau produit</h2>
            <button class="btn-fermer-modale" data-fermer-modale>&times;</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="enregistrer">
            <input type="hidden" name="id" id="prod-id">
            <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
            <div class="ligne-champs">
                <div><label>Référence *</label><input type="text" name="reference" id="prod-reference" required></div>
                <div><label>Nom du produit *</label><input type="text" name="nom" id="prod-nom" required></div>
            </div>
            <div class="ligne-champs">
                <div><label>Catégorie</label>
                    <select name="categorie_id" id="prod-categorie">
                        <option value="">-- Aucune --</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= e($cat['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div><label>Unité</label><input type="text" name="unite" id="prod-unite" value="unité"></div>
            </div>
            <div class="ligne-champs-3">
                <div><label>Prix d'achat</label><input type="number" step="0.01" name="prix_achat" id="prod-prix-achat" value="0"></div>
                <div><label>Prix de vente</label><input type="number" step="0.01" name="prix_vente" id="prod-prix-vente" value="0"></div>
                <div><label>Seuil d'alerte</label><input type="number" name="seuil_alerte" id="prod-seuil" value="5"></div>
            </div>
            <div id="bloc-quantite-initiale">
                <label>Quantité initiale en stock</label>
                <input type="number" name="quantite_stock" id="prod-quantite" value="0">
                <p class="texte-secondaire" style="font-size:0.78rem;margin-top:4px;">Pour ajuster le stock d'un produit existant, utilise la page "Mouvements de stock".</p>
            </div>
            <label>Description</label>
            <textarea name="description" id="prod-description"></textarea>
            <div class="flex-fin mt-16">
                <button type="button" class="btn btn-secondaire" data-fermer-modale>Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function prepareAjoutProduit() {
    document.getElementById('titre-modale-produit').textContent = 'Nouveau produit';
    document.getElementById('prod-id').value = '';
    document.getElementById('prod-reference').value = '';
    document.getElementById('prod-nom').value = '';
    document.getElementById('prod-categorie').value = '';
    document.getElementById('prod-unite').value = 'unité';
    document.getElementById('prod-prix-achat').value = 0;
    document.getElementById('prod-prix-vente').value = 0;
    document.getElementById('prod-seuil').value = 5;
    document.getElementById('prod-quantite').value = 0;
    document.getElementById('prod-description').value = '';
    document.getElementById('bloc-quantite-initiale').style.display = 'block';
}
function prepareModifProduit(p) {
    document.getElementById('titre-modale-produit').textContent = 'Modifier le produit';
    document.getElementById('prod-id').value = p.id;
    document.getElementById('prod-reference').value = p.reference || '';
    document.getElementById('prod-nom').value = p.nom || '';
    document.getElementById('prod-categorie').value = p.categorie_id || '';
    document.getElementById('prod-unite').value = p.unite || 'unité';
    document.getElementById('prod-prix-achat').value = p.prix_achat || 0;
    document.getElementById('prod-prix-vente').value = p.prix_vente || 0;
    document.getElementById('prod-seuil').value = p.seuil_alerte || 5;
    document.getElementById('prod-description').value = p.description || '';
    document.getElementById('bloc-quantite-initiale').style.display = 'none'; // la quantité se modifie via les mouvements de stock
    document.getElementById('modale-produit').classList.add('ouverte');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
