<?php
require_once __DIR__ . '/../../includes/auth_check.php';
exiger_role_admin(); // Réservé aux administrateurs
$page_titre = 'Gestion des utilisateurs';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifier_csrf_token($_POST['csrf_token'] ?? '')) redirect('index.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'enregistrer') {
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = in_array($_POST['role'] ?? '', ['admin', 'employe'], true) ? $_POST['role'] : 'employe';
        $mdp = $_POST['mot_de_passe'] ?? '';
        $actif = isset($_POST['actif']) ? 1 : 0;

        if (empty($nom) || empty($prenom) || empty($email)) {
            flash_message('error', 'Nom, prénom et email sont obligatoires.');
            redirect('index.php');
        }

        // Vérifie l'unicité de l'email (sauf pour l'utilisateur en cours de modification)
        $stmt = $pdo->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id != ?");
        $stmt->execute([$email, $id]);
        if ($stmt->fetch()) {
            flash_message('error', 'Cet email est déjà utilisé par un autre compte.');
            redirect('index.php');
        }

        if ($id > 0) {
            // Modification d'un compte existant
            if (!empty($mdp)) {
                if (strlen($mdp) < 8) {
                    flash_message('error', 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
                    redirect('index.php');
                }
                $hash = password_hash($mdp, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE utilisateurs SET nom=?, prenom=?, email=?, role=?, actif=?, mot_de_passe=? WHERE id=?")
                    ->execute([$nom, $prenom, $email, $role, $actif, $hash, $id]);
            } else {
                $pdo->prepare("UPDATE utilisateurs SET nom=?, prenom=?, email=?, role=?, actif=? WHERE id=?")
                    ->execute([$nom, $prenom, $email, $role, $actif, $id]);
            }
            flash_message('success', 'Compte utilisateur modifié.');
        } else {
            // Création d'un nouveau compte
            if (empty($mdp) || strlen($mdp) < 8) {
                flash_message('error', 'Le mot de passe est obligatoire (8 caractères minimum) pour un nouveau compte.');
                redirect('index.php');
            }
            $hash = password_hash($mdp, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO utilisateurs (nom, prenom, email, mot_de_passe, role, actif) VALUES (?,?,?,?,?,?)")
                ->execute([$nom, $prenom, $email, $hash, $role, $actif]);
            flash_message('success', 'Compte utilisateur créé avec succès. Communique-lui son email et son mot de passe.');
        }
        redirect('index.php');
    }

    if ($action === 'supprimer') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$_SESSION['user_id']) {
            flash_message('error', 'Tu ne peux pas supprimer ton propre compte.');
        } else {
            $pdo->prepare("DELETE FROM utilisateurs WHERE id=?")->execute([$id]);
            flash_message('success', 'Compte utilisateur supprimé.');
        }
        redirect('index.php');
    }
}

$utilisateurs = $pdo->query("SELECT * FROM utilisateurs ORDER BY date_creation DESC")->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>
<div class="entete-section">
    <h1>Comptes utilisateurs (<?= count($utilisateurs) ?>)</h1>
    <button class="btn btn-primary" onclick="prepareAjoutUtilisateur()" data-ouvrir-modale="modale-utilisateur">+ Nouveau compte</button>
</div>

<div class="carte">
    <p class="texte-secondaire" style="margin-bottom:14px;font-size:0.85rem;">
        Un compte <strong>employé</strong> permet à la personne de se connecter à l'ERP avec un accès limité (pas de module RH, pas de suppression).
        Un compte <strong>admin</strong> a accès à tout.
    </p>
    <div class="table-responsive">
    <?php if (empty($utilisateurs)): ?>
        <p class="etat-vide">Aucun compte utilisateur.</p>
    <?php else: ?>
        <table>
            <thead><tr><th>Nom</th><th>Email</th><th>Rôle</th><th>Statut</th><th>Créé le</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($utilisateurs as $u): ?>
                <tr>
                    <td><?= e($u['prenom'] . ' ' . $u['nom']) ?> <?= $u['id'] == $_SESSION['user_id'] ? '<span class="badge badge-info">Toi</span>' : '' ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="badge badge-role badge-role-<?= $u['role'] ?>"><?= $u['role'] === 'admin' ? 'Admin' : 'Employé' ?></span></td>
                    <td><span class="badge <?= $u['actif'] ? 'badge-succes' : 'badge-neutre' ?>"><?= $u['actif'] ? 'Actif' : 'Désactivé' ?></span></td>
                    <td><?= formater_date($u['date_creation']) ?></td>
                    <td class="flex">
                        <button class="btn btn-secondaire btn-sm" onclick='prepareModifUtilisateur(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>Modifier</button>
                        <?php if ($u['id'] != $_SESSION['user_id']): ?>
                        <form method="post" data-confirmer-suppression="Supprimer ce compte définitivement ?">
                            <input type="hidden" name="action" value="supprimer">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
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

<div class="overlay-modale" id="modale-utilisateur">
    <div class="modale">
        <div class="modale-entete">
            <h2 id="titre-modale-utilisateur">Nouveau compte utilisateur</h2>
            <button class="btn-fermer-modale" data-fermer-modale>&times;</button>
        </div>
        <form method="post">
            <input type="hidden" name="action" value="enregistrer">
            <input type="hidden" name="id" id="user-id">
            <input type="hidden" name="csrf_token" value="<?= generer_csrf_token() ?>">
            <div class="ligne-champs">
                <div><label>Prénom *</label><input type="text" name="prenom" id="user-prenom" required></div>
                <div><label>Nom *</label><input type="text" name="nom" id="user-nom" required></div>
            </div>
            <label>Email *</label><input type="email" name="email" id="user-email" required>
            <div class="ligne-champs">
                <div><label>Rôle</label>
                    <select name="role" id="user-role">
                        <option value="employe">Employé</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div><label style="display:flex;align-items:center;gap:8px;margin-top:32px;">
                    <input type="checkbox" name="actif" id="user-actif" checked style="width:auto;"> Compte actif
                </label></div>
            </div>
            <label id="label-mdp">Mot de passe * (8 caractères min.)</label>
            <input type="password" name="mot_de_passe" id="user-mdp" minlength="8">
            <p class="texte-secondaire" id="aide-mdp" style="font-size:0.78rem;margin-top:4px;"></p>
            <div class="flex-fin mt-16">
                <button type="button" class="btn btn-secondaire" data-fermer-modale>Annuler</button>
                <button type="submit" class="btn btn-primary">Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<script>
function prepareAjoutUtilisateur() {
    document.getElementById('titre-modale-utilisateur').textContent = 'Nouveau compte utilisateur';
    document.getElementById('user-id').value = '';
    document.getElementById('user-prenom').value = '';
    document.getElementById('user-nom').value = '';
    document.getElementById('user-email').value = '';
    document.getElementById('user-role').value = 'employe';
    document.getElementById('user-actif').checked = true;
    document.getElementById('user-mdp').value = '';
    document.getElementById('user-mdp').required = true;
    document.getElementById('label-mdp').textContent = 'Mot de passe * (8 caractères min.)';
    document.getElementById('aide-mdp').textContent = '';
}
function prepareModifUtilisateur(u) {
    document.getElementById('titre-modale-utilisateur').textContent = 'Modifier le compte';
    document.getElementById('user-id').value = u.id;
    document.getElementById('user-prenom').value = u.prenom || '';
    document.getElementById('user-nom').value = u.nom || '';
    document.getElementById('user-email').value = u.email || '';
    document.getElementById('user-role').value = u.role || 'employe';
    document.getElementById('user-actif').checked = !!parseInt(u.actif);
    document.getElementById('user-mdp').value = '';
    document.getElementById('user-mdp').required = false;
    document.getElementById('label-mdp').textContent = 'Nouveau mot de passe (optionnel)';
    document.getElementById('aide-mdp').textContent = 'Laisse vide pour conserver le mot de passe actuel.';
    document.getElementById('modale-utilisateur').classList.add('ouverte');
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
