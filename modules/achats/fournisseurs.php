<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$page_titre = 'Fournisseurs';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf_token($_POST['csrf_token'] ?? '')) redirect('fournisseurs.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'enregistrer') {
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim($_POST['nom'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');

        if (empty($nom)) {
            flash_message('error', 'Le nom du fournisseur est obligatoire.');
        } elseif ($id > 0) {
            $pdo->prepare("UPDATE fournisseurs SET nom=?, contact=?, email=?, telephone=?, adresse=? WHERE id=?")
                ->execute([$nom, $contact, $email, $telephone, $adresse, $id]);
            flash_message('success', 'Fournisseur modifié.');
        } else {
            $pdo->prepare("INSERT INTO fournisseurs (nom, contact, email, telephone, adresse) VALUES (?,?,?,?,?)")
                ->execute([$nom, $contact, $email, $telephone, $adresse]);
            flash_message('success', 'Fournisseur ajouté.');
        }
        redirect('fournisseurs.php');
    }

    if ($action === 'supprimer') {
        exiger_role_admin();
        $pdo->prepare("DELETE FROM fournisseurs WHERE id=?")->execute([(int)$_POST['id']]);
        flash_message('success', 'Fournisseur supprimé.');
        redirect('fournisseurs.php');
    }
}

$fournisseurs = $pdo->query("SELECT * FROM fournisseurs ORDER BY nom")->fetchAll();
require_once __DIR__ . '/../../includes/header.php';
?>
<div class="entete-section">
    <h1>Fournisseurs (<?= count($fournisseurs) ?>)</h1>
    <div class="flex">
        <a href="index.php" class="btn btn-secondaire">&larr; Commandes</a>
        <button class="btn btn-primary" onclick="prepareAjoutFournisseur()" data-ouvrir-modale="modale-fournisseur">+ Nouveau fournisseur</button>
    </div>
</div>

<div class="carte">
    <div class="table-responsive">
    <?php if (empty($fournisseurs)): ?>
        <p class="etat-vide">Aucun fournisseur enregistré.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Nom</th><th>Contact</th><th>Email</th><th>Téléphone</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($fournisseurs as $f): ?>
                <tr>
                    <td><?= e($f['nom']) ?></td>
                    <td><?= e($f['contact'] ?: '-') ?></td>
                    <td><?= e($f['email'] ?: '-') ?></td>
                    <td><?= e($f['telephone'] ?: '-') ?></td>
                    <td class="flex">
                        <button class="btn btn-secondaire btn-sm" onclick='prepareModifFournisseur(<?= json_encode($f, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Modifier</button>
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <form method="post" data-confirmer-suppression="Supprimer ce fournisseur ?">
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

<div class="overlay-modale" id="modale-fournisseur">
    <div class="modale">
        <div class="modale-entete">
            <h2 id="titre-modale-fournisseur">Nouveau fournisseur</h2>
            <button class="btn-fermer-modale" data-fermer-modale>&times;</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="enregistrer">
            <input type="hidden" name="id" id="four-id">
            <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
            <label>Nom *</label><input type="text" name="nom" id="four-nom" required>
            <div class="ligne-champs">
                <div><label>Personne à contacter</label><input type="text" name="contact" id="four-contact"></div>
                <div><label>Téléphone</label><input type="tel" name="telephone" id="four-telephone"></div>
            </div>
            <label>Email</label><input type="email" name="email" id="four-email">
            <label>Adresse</label><input type="text" name="adresse" id="four-adresse">
            <div class="flex-fin mt-16">
                <button type="button" class="btn btn-secondaire" data-fermer-modale>Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function prepareAjoutFournisseur() {
    document.getElementById('titre-modale-fournisseur').textContent = 'Nouveau fournisseur';
    ['id','nom','contact','telephone','email','adresse'].forEach(function(c){ document.getElementById('four-' + c).value = ''; });
}
function prepareModifFournisseur(f) {
    document.getElementById('titre-modale-fournisseur').textContent = 'Modifier le fournisseur';
    document.getElementById('four-id').value = f.id;
    document.getElementById('four-nom').value = f.nom || '';
    document.getElementById('four-contact').value = f.contact || '';
    document.getElementById('four-telephone').value = f.telephone || '';
    document.getElementById('four-email').value = f.email || '';
    document.getElementById('four-adresse').value = f.adresse || '';
    document.getElementById('modale-fournisseur').classList.add('ouverte');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
