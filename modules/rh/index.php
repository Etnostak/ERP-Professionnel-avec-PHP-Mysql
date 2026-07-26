<?php
require_once __DIR__ . '/../../includes/auth_check.php';
exiger_role_admin(); // Le module RH est réservé aux administrateurs
$page_titre = 'RH / Employés';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf_token($_POST['csrf_token'] ?? '')) redirect('index.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'enregistrer') {
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $poste = trim($_POST['poste'] ?? '');
        $departement = trim($_POST['departement'] ?? '');
        $date_embauche = $_POST['date_embauche'] ?? null;
        $salaire = (float)str_replace(',', '.', $_POST['salaire'] ?? 0);
        $statut = in_array($_POST['statut'] ?? '', ['actif','inactif'], true) ? $_POST['statut'] : 'actif';

        if (empty($nom) || empty($prenom)) {
            flash_message('error', 'Le nom et le prénom sont obligatoires.');
        } elseif ($id > 0) {
            $pdo->prepare("UPDATE employes SET nom=?, prenom=?, email=?, telephone=?, poste=?, departement=?, date_embauche=?, salaire=?, statut=? WHERE id=?")
                ->execute([$nom, $prenom, $email, $telephone, $poste, $departement, $date_embauche ?: null, $salaire, $statut, $id]);
            flash_message('success', 'Employé modifié.');
        } else {
            $pdo->prepare("INSERT INTO employes (nom, prenom, email, telephone, poste, departement, date_embauche, salaire, statut) VALUES (?,?,?,?,?,?,?,?,?)")
                ->execute([$nom, $prenom, $email, $telephone, $poste, $departement, $date_embauche ?: null, $salaire, $statut]);
            flash_message('success', 'Employé ajouté.');
        }
        redirect('index.php');
    }

    if ($action === 'supprimer') {
        $pdo->prepare("DELETE FROM employes WHERE id=?")->execute([(int)$_POST['id']]);
        flash_message('success', 'Employé supprimé.');
        redirect('index.php');
    }
}

$employes = $pdo->query("SELECT * FROM employes ORDER BY nom")->fetchAll();
$masse_salariale = array_sum(array_column(array_filter($employes, fn($e) => $e['statut'] === 'actif'), 'salaire'));

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="entete-section">
    <h1>Employés (<?= count($employes) ?>)</h1>
    <button class="btn btn-primary" onclick="prepareAjoutEmploye()" data-ouvrir-modale="modale-employe">+ Nouvel employé</button>
</div>

<div class="grille-cartes-stats">
    <div class="carte-stat">
        <div class="valeur"><?= count(array_filter($employes, fn($e) => $e['statut'] === 'actif')) ?></div>
        <div class="label">Employés actifs</div>
    </div>
    <div class="carte-stat">
        <div class="valeur"><?= formater_montant($masse_salariale) ?></div>
        <div class="label">Masse salariale mensuelle</div>
    </div>
</div>

<div class="carte">
    <div class="table-responsive">
    <?php if (empty($employes)): ?>
        <p class="etat-vide">Aucun employé enregistré.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Nom</th><th>Poste</th><th>Département</th><th>Embauché le</th><th>Salaire</th><th>Statut</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($employes as $emp): ?>
                <tr>
                    <td><?= e($emp['prenom'] . ' ' . $emp['nom']) ?></td>
                    <td><?= e($emp['poste'] ?: '-') ?></td>
                    <td><?= e($emp['departement'] ?: '-') ?></td>
                    <td><?= formater_date($emp['date_embauche']) ?></td>
                    <td><?= formater_montant($emp['salaire']) ?></td>
                    <td><span class="badge <?= $emp['statut'] === 'actif' ? 'badge-succes' : 'badge-neutre' ?>"><?= $emp['statut'] === 'actif' ? 'Actif' : 'Inactif' ?></span></td>
                    <td class="flex">
                        <button class="btn btn-secondaire btn-sm" onclick='prepareModifEmploye(<?= json_encode($emp, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Modifier</button>
                        <form method="post" data-confirmer-suppression="Supprimer cet employé ?">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= $emp['id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Suppr.</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
    </div>
</div>

<div class="overlay-modale" id="modale-employe">
    <div class="modale">
        <div class="modale-entete">
            <h2 id="titre-modale-employe">Nouvel employé</h2>
            <button class="btn-fermer-modale" data-fermer-modale>&times;</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="enregistrer">
            <input type="hidden" name="id" id="emp-id">
            <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
            <div class="ligne-champs">
                <div><label>Prénom *</label><input type="text" name="prenom" id="emp-prenom" required></div>
                <div><label>Nom *</label><input type="text" name="nom" id="emp-nom" required></div>
            </div>
            <div class="ligne-champs">
                <div><label>Email</label><input type="email" name="email" id="emp-email"></div>
                <div><label>Téléphone</label><input type="tel" name="telephone" id="emp-telephone"></div>
            </div>
            <div class="ligne-champs">
                <div><label>Poste</label><input type="text" name="poste" id="emp-poste"></div>
                <div><label>Département</label><input type="text" name="departement" id="emp-departement"></div>
            </div>
            <div class="ligne-champs-3">
                <div><label>Date d'embauche</label><input type="date" name="date_embauche" id="emp-date-embauche"></div>
                <div><label>Salaire mensuel</label><input type="number" step="0.01" name="salaire" id="emp-salaire" value="0"></div>
                <div><label>Statut</label>
                    <select name="statut" id="emp-statut">
                        <option value="actif">Actif</option>
                        <option value="inactif">Inactif</option>
                    </select>
                </div>
            </div>
            <div class="flex-fin mt-16">
                <button type="button" class="btn btn-secondaire" data-fermer-modale>Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function prepareAjoutEmploye() {
    document.getElementById('titre-modale-employe').textContent = 'Nouvel employé';
    ['id','prenom','nom','email','telephone','poste','departement','date-embauche'].forEach(function(c){
        document.getElementById('emp-' + c).value = '';
    });
    document.getElementById('emp-salaire').value = 0;
    document.getElementById('emp-statut').value = 'actif';
}
function prepareModifEmploye(emp) {
    document.getElementById('titre-modale-employe').textContent = 'Modifier l\'employé';
    document.getElementById('emp-id').value = emp.id;
    document.getElementById('emp-prenom').value = emp.prenom || '';
    document.getElementById('emp-nom').value = emp.nom || '';
    document.getElementById('emp-email').value = emp.email || '';
    document.getElementById('emp-telephone').value = emp.telephone || '';
    document.getElementById('emp-poste').value = emp.poste || '';
    document.getElementById('emp-departement').value = emp.departement || '';
    document.getElementById('emp-date-embauche').value = emp.date_embauche || '';
    document.getElementById('emp-salaire').value = emp.salaire || 0;
    document.getElementById('emp-statut').value = emp.statut || 'actif';
    document.getElementById('modale-employe').classList.add('ouverte');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
