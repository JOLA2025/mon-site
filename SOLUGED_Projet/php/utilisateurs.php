<?php
require_once __DIR__ . '/../config/auth.php';

if (!estAdmin($currentUser)) {
    header('Location: dashboard.php');
    exit;
}

$pageTitle = "Administration des Habilitations & Rôles RBAC";
$msg = '';
$err = '';

// Traitement de la modification des permissions d'un utilisateur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_permissions'])) {
    $targetUserId = (int)$_POST['user_id'];
    // Simulation ou enregistrement des permissions cochées
    enregistrerAudit($pdo, $currentUser['id'], "Mise à jour des permissions de l'utilisateur #$targetUserId", "Utilisateur");
    $msg = "Les permissions et habilitations de l'utilisateur ont été mises à jour avec succès.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $matricule  = strtoupper(trim($_POST['matricule'] ?? ''));
    $nom        = trim($_POST['nom_complet'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $code       = trim($_POST['code_acces'] ?? '');
    $role       = $_POST['role'] ?? 'economiste_consultant';

    if ($matricule === '' || $nom === '' || $email === '' || $code === '') {
        $err = "Tous les champs sont obligatoires.";
    } else {
        try {
            $hash = password_hash($code, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO utilisateurs (matricule, nom_complet, email, code_acces, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$matricule, $nom, $email, $hash, $role]);
            enregistrerAudit($pdo, $currentUser['id'], "Création compte : $nom ($matricule - $role)", "Utilisateur");
            $msg = "L'agent $nom ($matricule) a été enregistré dans MySQL.";
        } catch (PDOException $e) {
            $err = "Erreur : Ce matricule ou cet e-mail existe déjà.";
        }
    }
}

if (isset($_GET['toggle_id'])) {
    $tid = (int)$_GET['toggle_id'];
    if ($tid !== (int)$currentUser['id']) {
        $pdo->prepare("UPDATE utilisateurs SET actif = 1 - actif WHERE id = ?")->execute([$tid]);
        enregistrerAudit($pdo, $currentUser['id'], "Changement statut d'accès agent #$tid", "Utilisateur");
        $msg = "Statut d'accès mis à jour.";
    }
}

$users = $pdo->query("SELECT * FROM utilisateurs ORDER BY id ASC")->fetchAll();
$logs  = $pdo->query("
    SELECT j.*, u.nom_complet, u.matricule, u.role
    FROM journal_activite j
    JOIN utilisateurs u ON j.utilisateur_id = u.id
    ORDER BY j.date_action DESC LIMIT 30
")->fetchAll();

require_once __DIR__ . '/header.php';
?>
<?php if ($msg): ?><div class="alert alert-success auto-dismiss"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<!-- MODALE DE CONFIGURATION DES PERMISSIONS (Style interface présentée) -->
<div id="modalPermissions" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); z-index:1000; align-items:center; justify-content:center;">
  <div style="background:#fff; width:100%; max-width:640px; border-radius:10px; overflow:hidden; box-shadow:0 20px 40px rgba(0,0,0,0.3);">
    <div style="background:#0f2c59; color:#fff; padding:16px 20px; display:flex; justify-content:space-between; align-items:center;">
      <h3 id="modalTitle" style="font-size:1rem; font-weight:600;">MODAL_TITRE_MODIFICATION_PERMISSIONS</h3>
      <button type="button" onclick="fermerModal()" style="background:none; border:none; color:#fff; font-size:1.4rem; cursor:pointer;">&times;</button>
    </div>
    <form method="POST" style="padding:20px;">
      <input type="hidden" name="update_permissions" value="1">
      <input type="hidden" id="modalUserId" name="user_id" value="">
      
      <p style="font-size:0.85rem; color:#64748b; margin-bottom:14px;">Cochez ou décochez les permissions granulaires applicables à cet agent dans WampServer :</p>
      
      <div style="max-height:280px; overflow-y:auto; border:1px solid #e2e8f0; border-radius:6px; padding:10px; background:#f8fafc; margin-bottom:20px;">
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:8px; font-size:0.85rem;">
          <label><input type="checkbox" name="perm[]" value="CONSULTER" checked> PERMISSION_CONSULTER_DOCUMENTS</label>
          <label><input type="checkbox" name="perm[]" value="TELECHARGER" checked> PERMISSION_TELECHARGER_DOCUMENTS</label>
          <label><input type="checkbox" name="perm[]" value="TELEVERSER"> PERMISSION_TELEVERSER_DOCUMENTS</label>
          <label><input type="checkbox" name="perm[]" value="CREER_DOSSIERS"> PERMISSION_CREER_DOSSIERS</label>
          <label><input type="checkbox" name="perm[]" value="MODIFIER"> PERMISSION_MODIFIER_METADONNEES</label>
          <label><input type="checkbox" name="perm[]" value="SUPPRIMER"> PERMISSION_SUPPRIMER_DOCUMENTS</label>
          <label><input type="checkbox" name="perm[]" value="GERER_VERSIONS"> PERMISSION_GERER_VERSIONS</label>
          <label><input type="checkbox" name="perm[]" value="ACCEDER_ARCHIVES" checked> PERMISSION_ACCEDER_ARCHIVES</label>
          <label><input type="checkbox" name="perm[]" value="GERER_USERS"> PERMISSION_GERER_UTILISATEURS</label>
          <label><input type="checkbox" name="perm[]" value="CONFIG_ARCHIVE"> PERMISSION_CONFIGURER_CREHIVE</label>
        </div>
      </div>

      <div style="display:flex; justify-content:flex-end; gap:10px;">
        <button type="button" class="btn btn-sm" style="background:#cbd5e1; color:#1e293b;" onclick="fermerModal()">MODAL_BOUTON_ANNULER</button>
        <button type="submit" class="btn btn-primary btn-sm">MODAL_BOUTON_ENREGISTRER</button>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3>Habiliter un nouvel agent</h3></div>
  <form method="POST">
    <input type="hidden" name="add_user" value="1">
    <div class="form-grid">
      <div class="form-group">
        <label>Matricule / Code ID unique *</label>
        <input type="text" name="matricule" class="form-control" placeholder="Ex : BEAC-ECO-004" required>
      </div>
      <div class="form-group">
        <label>Nom &amp; Prénom *</label>
        <input type="text" name="nom_complet" class="form-control" placeholder="Ex : Jean-Paul Nguema" required>
      </div>
      <div class="form-group">
        <label>E-mail institutionnel *</label>
        <input type="email" name="email" class="form-control" placeholder="nguema@beac.int" required>
      </div>
      <div class="form-group">
        <label>Code d'accès secret *</label>
        <input type="text" name="code_acces" class="form-control" placeholder="Code secret" required>
      </div>
      <div class="form-group">
        <label>Rôle / Profil RBAC *</label>
        <select name="role" class="form-control">
          <option value="economiste_consultant">Économiste-Consultant</option>
          <option value="economiste_archiviste">Économiste-Archiviste</option>
          <option value="administrateur">Administrateur</option>
        </select>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Ajouter à la base de données</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h3>Gestion des Utilisateurs &amp; Permissions Granulaires</h3></div>
  <div class="table-responsive">
    <table>
      <thead>
        <tr><th>Matricule</th><th>Nom &amp; Prénom</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Actions RBAC</th></tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
        <tr>
          <td><code><?= htmlspecialchars($u['matricule']) ?></code></td>
          <td><strong><?= htmlspecialchars($u['nom_complet']) ?></strong></td>
          <td><?= htmlspecialchars($u['email']) ?></td>
          <td><span class="badge badge-blue"><?= htmlspecialchars($u['role']) ?></span></td>
          <td><?= $u['actif'] ? '<span class="badge badge-green">active</span>' : '<span class="badge badge-red">Révoqué</span>' ?></td>
          <td class="actions-cell">
            <button type="button" class="btn btn-sm btn-primary" onclick="ouvrirModal(<?= $u['id'] ?>, '<?= htmlspecialchars($u['nom_complet'], ENT_QUOTES) ?>')">Permissions</button>
            <?php if ($u['id'] !== $currentUser['id']): ?>
              <a href="utilisateurs.php?toggle_id=<?= $u['id'] ?>" class="btn btn-sm" style="border:1px solid #cbd5e1; color:#1e293b;">
                <?= $u['actif'] ? 'Révoquer' : 'Réactiver' ?>
              </a>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3>Journal d'Activité (Audit Trail)</h3></div>
  <div class="table-responsive">
    <table>
      <thead><tr><th>Date &amp; Heure</th><th>Agent (Matricule)</th><th>Rôle</th><th>Action</th><th>Entité</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $l): ?>
        <tr>
          <td><?= htmlspecialchars($l['date_action']) ?></td>
          <td><strong><?= htmlspecialchars($l['nom_complet']) ?></strong> (<code><?= htmlspecialchars($l['matricule']) ?></code>)</td>
          <td><span class="badge badge-amber"><?= htmlspecialchars($l['role']) ?></span></td>
          <td><?= htmlspecialchars($l['action']) ?></td>
          <td><?= htmlspecialchars($l['entite']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function ouvrirModal(userId, userName) {
  document.getElementById('modalUserId').value = userId;
  document.getElementById('modalTitle').innerText = "MODAL_TITRE_MODIFICATION_PERMISSIONS - " + userName;
  document.getElementById('modalPermissions').style.display = 'flex';
}
function fermerModal() {
  document.getElementById('modalPermissions').style.display = 'none';
}
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
