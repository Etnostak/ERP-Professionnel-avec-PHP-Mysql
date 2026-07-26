<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$page_titre = 'Mouvements de stock';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf_token($_POST['csrf_token'] ?? '')) redirect('mouvements.php');

    $produit_id = (int)($_POST['produit_id'] ?? 0);
    $type = $_POST['type'] ?? '';
    $quantite = (int)($_POST['quantite'] ?? 0);
    $motif = trim($_POST['motif'] ?? '');

    if ($produit_id <= 0 || $quantite <= 0 || !in_array($type, ['entree', 'sortie'], true)) {
        flash_message('error', 'Merci de renseigner un produit et une quantité valide.');
        redirect('mouvements.php');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT quantite_stock FROM produits WHERE id = ? FOR UPDATE");
        $stmt->execute([$produit_id]);
        $produit = $stmt->fetch();

        if (!$produit) throw new Exception("Produit introuvable.");

        if ($type === 'sortie' && $produit['quantite_stock'] < $quantite) {
            throw new Exception("Stock insuffisant : il ne reste que {$produit['quantite_stock']} unité(s).");
        }

        $nouvelle_quantite = $type === 'entree'
            ? $produit['quantite_stock'] + $quantite
            : $produit['quantite_stock'] - $quantite;

        $pdo->prepare("UPDATE produits SET quantite_stock = ? WHERE id = ?")->execute([$nouvelle_quantite, $produit_id]);
        $pdo->prepare("INSERT INTO mouvements_stock (produit_id, type, quantite, motif, user_id) VALUES (?,?,?,?,?)")
            ->execute([$produit_id, $type, $quantite, $motif, $_SESSION['user_id']]);

        $pdo->commit();
        flash_message('success', 'Mouvement de stock enregistré.');
    } catch (Exception $e) {
        $pdo->rollBack();
        flash_message('error', $e->getMessage());
    }
    redirect('mouvements.php');
}

$produits = $pdo->query("SELECT id, nom, reference, quantite_stock, unite FROM produits ORDER BY nom")->fetchAll();

$mouvements = $pdo->query("SELECT m.*, p.nom as produit_nom, p.reference, u.prenom, u.nom as user_nom
                            FROM mouvements_stock m
                            JOIN produits p ON p.id = m.produit_id
                            LEFT JOIN utilisateurs u ON u.id = m.user_id
                            ORDER BY m.date_mouvement DESC LIMIT 50")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="entete-section">
    <h1>Mouvements de stock</h1>
    <a href="produits.php" class="btn btn-secondaire">&larr; Retour aux produits</a>
</div>

<div class="carte">
    <h2 style="margin-bottom:14px;">Enregistrer un mouvement</h2>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
        <div class="ligne-champs-3">
            <div>
                <label>Produit</label>
                <select name="produit_id" required>
                    <?php foreach ($produits as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= e($p['reference']) ?> — <?= e($p['nom']) ?> (stock: <?= $p['quantite_stock'] ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label>Type de mouvement</label>
                <select name="type" required>
                    <option value="entree">Entrée (réapprovisionnement)</option>
                    <option value="sortie">Sortie (vente, perte...)</option>
                </select>
            </div>
            <div><label>Quantité</label><input type="number" name="quantite" min="1" required></div>
        </div>
        <label>Motif</label>
        <input type="text" name="motif" placeholder="Ex: réception commande fournisseur, casse, inventaire...">
        <button type="submit" class="btn btn-primary mt-16">Enregistrer le mouvement</button>
    </form>
</div>

<div class="carte">
    <h2 style="margin-bottom:14px;">Historique des mouvements</h2>
    <div class="table-responsive">
    <?php if (empty($mouvements)): ?>
        <p class="etat-vide">Aucun mouvement enregistré.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Date</th><th>Produit</th><th>Type</th><th>Quantité</th><th>Motif</th><th>Utilisateur</th></tr></thead>
            <tbody>
            <?php foreach ($mouvements as $m): ?>
                <tr>
                    <td><?= formater_datetime($m['date_mouvement']) ?></td>
                    <td><?= e($m['reference']) ?> — <?= e($m['produit_nom']) ?></td>
                    <td><span class="badge <?= $m['type'] === 'entree' ? 'badge-succes' : 'badge-danger' ?>"><?= $m['type'] === 'entree' ? 'Entrée' : 'Sortie' ?></span></td>
                    <td><?= $m['quantite'] ?></td>
                    <td><?= e($m['motif'] ?: '-') ?></td>
                    <td><?= e(trim(($m['prenom'] ?? '') . ' ' . ($m['user_nom'] ?? '')) ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
