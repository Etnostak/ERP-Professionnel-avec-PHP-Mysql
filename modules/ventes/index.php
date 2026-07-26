<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$page_titre = 'Ventes / Factures';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'supprimer') {
    exiger_role_admin();
    if (verifier_csrf_token($_POST['csrf_token'] ?? '')) {
        $pdo->prepare("DELETE FROM factures WHERE id=?")->execute([(int)$_POST['id']]);
        flash_message('success', 'Facture supprimée.');
    }
    redirect('index.php');
}

$statuts_labels = [
    'brouillon' => ['Brouillon', 'neutre'], 'envoyee' => ['Envoyée', 'info'],
    'payee' => ['Payée', 'succes'], 'en_retard' => ['En retard', 'danger'], 'annulee' => ['Annulée', 'neutre'],
];

$filtre_statut = $_GET['statut'] ?? '';
$sql = "SELECT f.*, c.nom as client_nom FROM factures f JOIN clients c ON c.id = f.client_id";
$params = [];
if ($filtre_statut !== '' && isset($statuts_labels[$filtre_statut])) {
    $sql .= " WHERE f.statut = ?";
    $params[] = $filtre_statut;
}
$sql .= " ORDER BY f.date_creation DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$factures = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="entete-section">
    <h1>Factures (<?= count($factures) ?>)</h1>
    <div class="flex">
        <form method="get">
            <select name="statut" onchange="this.form.submit()">
                <option value="">Tous les statuts</option>
                <?php foreach ($statuts_labels as $val => $lbl): ?>
                    <option value="<?= $val ?>" <?= $filtre_statut === $val ? 'selected' : '' ?>><?= $lbl[0] ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <a href="facture.php" class="btn btn-primary">+ Nouvelle facture</a>
    </div>
</div>

<div class="carte">
    <div class="table-responsive">
    <?php if (empty($factures)): ?>
        <p class="etat-vide">Aucune facture trouvée.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>N°</th><th>Client</th><th>Date</th><th>Échéance</th><th>Total TTC</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($factures as $f): $s = $statuts_labels[$f['statut']]; ?>
                <tr>
                    <td><a href="facture.php?id=<?= $f['id'] ?>"><?= e($f['numero_facture']) ?></a></td>
                    <td><?= e($f['client_nom']) ?></td>
                    <td><?= formater_date($f['date_facture']) ?></td>
                    <td><?= formater_date($f['date_echeance']) ?></td>
                    <td><?= formater_montant($f['total_ttc']) ?></td>
                    <td><span class="badge badge-<?= $s[1] ?>"><?= $s[0] ?></span></td>
                    <td class="flex">
                        <a href="facture.php?id=<?= $f['id'] ?>" class="btn btn-secondaire btn-sm">Voir</a>
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <form method="post" data-confirmer-suppression="Supprimer cette facture ?">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= $f['id'] ?>">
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
