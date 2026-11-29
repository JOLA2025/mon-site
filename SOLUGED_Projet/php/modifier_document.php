<?php
require_once __DIR__ . '/../config/auth.php';

if (!peutTeleverserOuModifier($currentUser)) {
    header('Location: recherche.php?err=interdit_modif');
    exit;
}

$docId = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM documents WHERE id = ?");
$stmt->execute([$docId]);
$doc = $stmt->fetch();

if (!$doc) {
    header('Location: recherche.php');
    exit;
}

$pageTitle = "Modifier un document archivé";
$rubriques = $pdo->query("SELECT * FROM rubriques ORDER BY libelle")->fetchAll();
$successMsg = '';
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre      = trim($_POST['titre'] ?? '');
    $annee      = (int)($_POST['annee'] ?? $doc['annee']);
    $rubriqueId = (int)($_POST['rubrique_id'] ?? $doc['rubrique_id']);
    $pays       = $_POST['pays'] ?? $doc['pays'];
    $chemin     = $doc['chemin_fichier'];

    if ($titre === '') {
        $errorMsg = "Le titre du document ne peut pas être vide.";
    } else {
        // Remplacement optionnel du fichier
        if (isset($_FILES['fichier']) && $_FILES['fichier']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['pdf', 'doc', 'docx', 'xls', 'xlsx'])) {
                $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $_FILES['fichier']['name']);
                if (move_uploaded_file($_FILES['fichier']['tmp_name'], __DIR__ . '/../uploads/' . $safeName)) {
                    $chemin = 'uploads/' . $safeName;
                }
            } else {
                $errorMsg = "Format de fichier invalide.";
            }
        }

        if ($errorMsg === '') {
            $upd = $pdo->prepare("UPDATE documents SET titre = ?, annee = ?, rubrique_id = ?, pays = ?, chemin_fichier = ? WHERE id = ?");
            $upd->execute([$titre, $annee, $rubriqueId, $pays, $chemin, $docId]);
            enregistrerAudit($pdo, $currentUser['id'], "Modification document #$docId : '$titre' [$annee / $pays]", "Document");
            $successMsg = "Les informations du document ont été mises à jour avec succès.";
            // Recharger les données à jour
            $stmt->execute([$docId]);
            $doc = $stmt->fetch();
        }
    }
}

require_once __DIR__ . '/header.php';
?>
<div class="card">
  <div class="card-header">
    <h3>Modification du document #<?= $doc['id'] ?></h3>
    <a href="recherche.php" class="btn btn-sm" style="border:1px solid #cbd5e1; color:#1e293b;">&larr; Retour à la liste</a>
  </div>

  <?php if ($successMsg): ?><div class="alert alert-success auto-dismiss"><?= htmlspecialchars($successMsg) ?></div><?php endif; ?>
  <?php if ($errorMsg): ?><div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div><?php endif; ?>

  <form method="POST" enctype="multipart/form-data">
    <div class="form-group">
      <label for="titre">Intitulé / Titre du document *</label>
      <input type="text" id="titre" name="titre" class="form-control" value="<?= htmlspecialchars($doc['titre']) ?>" required>
    </div>

    <div class="form-grid">
      <div class="form-group">
        <label for="annee">Axe 1 : Année *</label>
        <select id="annee" name="annee" class="form-control" required>
          <?php for ($y = 2026; $y >= 2020; $y--): ?>
            <option value="<?= $y ?>" <?= ($doc['annee'] == $y) ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="rubrique_id">Axe 2 : Rubrique / Thème *</label>
        <select id="rubrique_id" name="rubrique_id" class="form-control" required>
          <?php foreach ($rubriques as $rub): ?>
            <option value="<?= $rub['id'] ?>" <?= ($doc['rubrique_id'] == $rub['id']) ? 'selected' : '' ?>><?= htmlspecialchars($rub['libelle']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="form-group">
        <label for="pays">Axe 3 : Pays CEMAC *</label>
        <select id="pays" name="pays" class="form-control" required>
          <?php foreach (['GABON','CAMEROUN','CONGO','GUINEE_EQUATORIALE','REPUBLIQUE_CENTRAFRICAINE','TCHAD'] as $p): ?>
            <option value="<?= $p ?>" <?= ($doc['pays'] === $p) ? 'selected' : '' ?>><?= $p ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label for="fichier">Remplacer le fichier (optionnel — actuel : <code><?= htmlspecialchars($doc['chemin_fichier']) ?></code>)</label>
      <input type="file" id="fichier" name="fichier" class="form-control">
    </div>

    <button type="submit" class="btn btn-warning">Enregistrer les modifications</button>
  </form>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
