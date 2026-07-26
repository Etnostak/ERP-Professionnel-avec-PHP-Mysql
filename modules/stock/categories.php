<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$page_titre = 'Catégories de produits';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf_token($_POST['csrf_token'] ?? '')) redirect('categories.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'ajouter') {
        $nom = trim($_POST['nom'] ?? '');
        if (!empty($nom)) {
            $pdo->prepare("INSERT INTO categories_produits (nom) VALUES (?)")->execute([$nom]);
            flash_message('success', 'Catégorie ajoutée.');
        }
        redirect('categories.php');
    }

    if ($action === 'supprimer') {
        exiger_role_admin();
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM categories_produits WHERE id=?")->execute([$id]);
        flash_message('success', 'Catégorie supprimée.');
        redirect('categories.php');
    }
}

$categories = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM produits p WHERE p.categorie_id = c.id) as nb_produits
                            FROM categories_produits c ORDER BY c.nom")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="entete-section">
    <h1>Catégories de produits</h1>
    <a href="produits.php" class="btn btn-secondaire">&larr; Retour aux produits</a>
</div>

<div class="ligne-champs">
    <div class="carte">
        <h2 style="margin-bottom:14px;">Ajouter une catégorie</h2>
        <form method="post">
            <input type="hidden" name="action" value="ajouter">
            <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
            <label>Nom de la catégorie</label>
            <input type="text" name="nom" required>
            <button type="submit" class="btn btn-primary mt-16">Ajouter</button>
        </form>
    </div>
    <div class="carte">
        <h2 style="margin-bottom:14px;">Liste des catégories</h2>
        <table>
            <thead><tr><th>Nom</th><th>Produits</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><?= e($cat['nom']) ?></td>
                    <td><?= $cat['nb_produits'] ?></td>
                    <td>
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <form method="post" data-confirmer-suppression="Supprimer cette catégorie ?">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Suppr.</button>
                        </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
