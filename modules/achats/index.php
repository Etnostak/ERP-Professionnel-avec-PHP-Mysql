<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$page_titre = 'Achats / Commandes fournisseur';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'supprimer') {
    exiger_role_admin();
    if (verifier_csrf_token($_POST['csrf_token'] ?? '')) {
        $pdo->prepare("DELETE FROM commandes_achat WHERE id=?")->execute([(int)$_POST['id']]);
        flash_message('success', 'Commande supprimée.');
    }
    redirect('index.php');
}

$statuts_labels = [
    'en_attente' => ['En attente', 'warning'], 'recue' => ['Reçue', 'succes'], 'annulee' => ['Annulée', 'neutre'],
];

$commandes = $pdo->query("SELECT ca.*, f.nom as fournisseur_nom FROM commandes_achat ca
                           JOIN fournisseurs f ON f.id = ca.fournisseur_id
                           ORDER BY ca.date_creation DESC")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="entete-section">
    <h1>Commandes fournisseur (<?= count($commandes) ?>)</h1>
    <div class="flex">
        <a href="fournisseurs.php" class="btn btn-secondaire">Fournisseurs</a>
        <a href="commande.php" class="btn btn-primary">+ Nouvelle commande</a>
    </div>
</div>

<div class="carte">
    <div class="table-responsive">
    <?php if (empty($commandes)): ?>
        <p class="etat-vide">Aucune commande fournisseur enregistrée.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>N°</th><th>Fournisseur</th><th>Date</th><th>Total</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($commandes as $c): $s = $statuts_labels[$c['statut']]; ?>
                <tr>
                    <td><a href="commande.php?id=<?= $c['id'] ?>"><?= e($c['numero']) ?></a></td>
                    <td><?= e($c['fournisseur_nom']) ?></td>
                    <td><?= formater_date($c['date_commande']) ?></td>
                    <td><?= formater_montant($c['total']) ?></td>
                    <td><span class="badge badge-<?= $s[1] ?>"><?= $s[0] ?></span></td>
                    <td class="flex">
                        <a href="commande.php?id=<?= $c['id'] ?>" class="btn btn-secondaire btn-sm">Voir</a>
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <form method="post" data-confirmer-suppression="Supprimer cette commande ?">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= $c['id'] ?>">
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

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
