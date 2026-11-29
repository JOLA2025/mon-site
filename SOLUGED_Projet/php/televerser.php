<?php
require_once __DIR__ . '/../config/auth.php';

if (!peutTeleverserOuModifier($currentUser)) {
    header('Location: recherche.php?err=interdit_upload');
    exit;
}

$pageTitle = "Téléverser et classifier un document (Tri-Axe)";
$rubriques = $pdo->query("SELECT * FROM rubriques ORDER BY libelle")->fetchAll();
$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre      = trim($_POST['titre'] ?? '');
    $annee      = (int)($_POST['annee'] ?? date('Y'));
    $rubriqueId = (int)($_POST['rubrique_id'] ?? 1);
    $pays       = $_POST['pays'] ?? 'GABON';

    if ($titre === '' || !isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
        $errorMsg = "Veuillez remplir tous les champs obligatoires et joindre un fichier valide.";
    } else {
        $ext = strtolower(pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];
        if (!in_array($ext, $allowed)) {
            $errorMsg = "Format non autorisé. Formats acceptés : PDF, DOC, DOCX, XLS, XLSX.";
        } else {
            $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES['fichier']['name']);
            $destPath = __DIR__ . '/../uploads/' . $safeName;
            if (move_uploaded_file($_FILES['fichier']['tmp_name'], $destPath)) {
                $stmt = $pdo->prepare("INSERT INTO documents (titre, annee, rubrique_id, pays, chemin_fichier, utilisateur_id) VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([$titre, $annee, $rubriqueId, $pays, 'uploads/' . $safeName, $currentUser['id']]);
                enregistrerAudit($pdo, $currentUser['id'], "Téléversement document : '$titre' [$annee / $pays]", "Document");
                $successMsg = "Le document '$titre' a bien été téléversé et classé selon le tri-axe.";
            } else {
                $errorMsg = "Erreur lors de l'enregistrement du fichier sur WampServer.";
            }
        }
    }
}

require_once __DIR__ . '/header.php';
?>
<div class="card">
  <div class="card-header"><h3>Nouveau téléversement Tri-Axe (Année • Thème • Pays)</h3></div>

  <?php if ($successMsg): ?><div class="alert alert-success auto-dismiss"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
  <?php if ($errorMsg): ?><div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

  <form method="POST" enctype="multipart/form-data">
    <div class="form-group">
      <label for="titre">Intitulé / Titre du document *</label>
      <input type="text" id="titre" name="titre" class="form-control" placeholder="Ex : Rapport de stabilité financière CEMAC 2026" required>
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label for="annee">Axe 1 : Année *</label>
        <select id="annee" name="annee" class="form-control" required>
          <?php for ($y = 2026; $y >= 2020; $y--): ?>
            <option value="<?= $y ?>"><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="rubrique_id">Axe 2 : Rubrique / Thème *</label>
        <select id="rubrique_id" name="rubrique_id" class="form-control" required>
          <?php foreach ($rubriques as $rub): ?>
            <option value="<?= $rub['id'] ?>"><?= htmlspecialchars($rub['libelle']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="pays">Axe 3 : Pays CEMAC *</label>
        <select id="pays" name="pays" class="form-control" required>
          <option value="GABON">GABON</option>
          <option value="CAMEROUN">CAMEROUN</option>
          <option value="CONGO">CONGO</option>
          <option value="GUINEE_EQUATORIALE">GUINÉE ÉQUATORIALE</option>
          <option value="REPUBLIQUE_CENTRAFRICAINE">RÉPUBLIQUE CENTRAFRICAINE</option>
          <option value="TCHAD">TCHAD</option>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label for="fichier">Fichier numérique (PDF, DOCX, XLSX) *</label>
      <input type="file" id="fichier" name="fichier" class="form-control" required>
    </div>

    <button type="submit" class="btn btn-primary">Téléverser et Enregistrer</button>
  </form>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
