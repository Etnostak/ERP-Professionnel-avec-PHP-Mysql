<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$page_titre = 'Clients (CRM)';

// ---------- Traitement des actions POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf_token($_POST['csrf_token'] ?? '')) {
        flash_message('error', 'Session expirée, merci de réessayer.');
        redirect('index.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'enregistrer') {
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim($_POST['nom'] ?? '');
        $entreprise = trim($_POST['entreprise'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $adresse = trim($_POST['adresse'] ?? '');
        $ville = trim($_POST['ville'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if (empty($nom)) {
            flash_message('error', 'Le nom du client est obligatoire.');
        } else {
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE clients SET nom=?, entreprise=?, email=?, telephone=?, adresse=?, ville=?, notes=? WHERE id=?");
                $stmt->execute([$nom, $entreprise, $email, $telephone, $adresse, $ville, $notes, $id]);
                flash_message('success', 'Client modifié avec succès.');
            } else {
                $stmt = $pdo->prepare("INSERT INTO clients (nom, entreprise, email, telephone, adresse, ville, notes, created_by) VALUES (?,?,?,?,?,?,?,?)");
                $stmt->execute([$nom, $entreprise, $email, $telephone, $adresse, $ville, $notes, $_SESSION['user_id']]);
                flash_message('success', 'Client ajouté avec succès.');
            }
        }
        redirect('index.php');
    }

    if ($action === 'supprimer') {
        exiger_role_admin();
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM clients WHERE id=?")->execute([$id]);
        flash_message('success', 'Client supprimé.');
        redirect('index.php');
    }
}

// ---------- Recherche ----------
$recherche = trim($_GET['q'] ?? '');
if ($recherche !== '') {
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE nom LIKE ? OR entreprise LIKE ? OR email LIKE ? ORDER BY date_creation DESC");
    $like = '%' . $recherche . '%';
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = $pdo->query("SELECT * FROM clients ORDER BY date_creation DESC");
}
$clients = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="entete-section">
    <h1>Clients (<?= count($clients) ?>)</h1>
    <div class="flex">
        <form method="get" class="flex">
            <input type="text" name="q" placeholder="Rechercher un client..." value="<?= e($recherche) ?>">
        </form>
        <button class="btn btn-primary" data-ouvrir-modale="modale-client" onclick="prepareModaleAjout()">+ Nouveau client</button>
    </div>
</div>

<div class="carte">
    <div class="table-responsive">
    <?php if (empty($clients)): ?>
        <p class="etat-vide">Aucun client trouvé. Ajoute ton premier client avec le bouton ci-dessus.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>Nom</th><th>Entreprise</th><th>Contact</th><th>Ville</th><th>Ajouté le</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($clients as $c): ?>
                <tr>
                    <td><?= e($c['nom']) ?></td>
                    <td><?= e($c['entreprise'] ?: '-') ?></td>
                    <td><?= e($c['email'] ?: '') ?><?php if ($c['telephone']): ?><br><span class="texte-secondaire"><?= e($c['telephone']) ?></span><?php endif; ?></td>
                    <td><?= e($c['ville'] ?: '-') ?></td>
                    <td><?= formater_date($c['date_creation']) ?></td>
                    <td class="flex">
                        <button class="btn btn-secondaire btn-sm" onclick='prepareModaleModif(<?= json_encode($c, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Modifier</button>
                        <?php if ($_SESSION['user_role'] === 'admin'): ?>
                        <form method="post" data-confirmer-suppression="Supprimer ce client définitivement ?">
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

<!-- Modale ajout/modification client -->
<div class="overlay-modale" id="modale-client">
    <div class="modale">
        <div class="modale-entete">
            <h2 id="titre-modale-client">Nouveau client</h2>
            <button class="btn-fermer-modale" data-fermer-modale>&times;</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="enregistrer">
            <input type="hidden" name="id" id="client-id" value="">
            <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
            <div class="ligne-champs">
                <div><label>Nom complet *</label><input type="text" name="nom" id="client-nom" required></div>
                <div><label>Entreprise</label><input type="text" name="entreprise" id="client-entreprise"></div>
            </div>
            <div class="ligne-champs">
                <div><label>Email</label><input type="email" name="email" id="client-email"></div>
                <div><label>Téléphone</label><input type="tel" name="telephone" id="client-telephone"></div>
            </div>
            <div class="ligne-champs">
                <div><label>Ville</label><input type="text" name="ville" id="client-ville"></div>
                <div><label>Adresse</label><input type="text" name="adresse" id="client-adresse"></div>
            </div>
            <label>Notes</label>
            <textarea name="notes" id="client-notes"></textarea>
            <div class="flex-fin mt-16">
                <button type="button" class="btn btn-secondaire" data-fermer-modale>Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function prepareModaleAjout() {
    document.getElementById('titre-modale-client').textContent = 'Nouveau client';
    document.getElementById('client-id').value = '';
    ['nom','entreprise','email','telephone','ville','adresse','notes'].forEach(function(champ){
        document.getElementById('client-' + champ).value = '';
    });
}
function prepareModaleModif(client) {
    document.getElementById('titre-modale-client').textContent = 'Modifier le client';
    document.getElementById('client-id').value = client.id;
    document.getElementById('client-nom').value = client.nom || '';
    document.getElementById('client-entreprise').value = client.entreprise || '';
    document.getElementById('client-email').value = client.email || '';
    document.getElementById('client-telephone').value = client.telephone || '';
    document.getElementById('client-ville').value = client.ville || '';
    document.getElementById('client-adresse').value = client.adresse || '';
    document.getElementById('client-notes').value = client.notes || '';
    document.getElementById('modale-client').classList.add('ouverte');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
