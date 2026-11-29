<?php
require_once __DIR__ . '/../config/auth.php';
$pageTitle = $currentUser['role'] === 'economiste_archiviste'
    ? "Gestion et Modification des Documents (Archiviste)"
    : "Recherche, Consultation et Téléchargement";

$notice = '';
$errNotice = '';

if (isset($_GET['err'])) {
    if ($_GET['err'] === 'interdit_consultation') {
        $errNotice = "Action non autorisée : Votre profil Économiste-Archiviste permet uniquement de téléverser et modifier les documents (la consultation/téléchargement est réservée aux Consultants et à l'Administrateur).";
    } elseif ($_GET['err'] === 'interdit_upload' || $_GET['err'] === 'interdit_modif') {
        $errNotice = "Action non autorisée : Votre profil Économiste-Consultant permet uniquement de consulter et télécharger les documents.";
    } elseif ($_GET['err'] === 'fichier_introuvable') {
        $errNotice = "Le fichier physique n'est plus présent sur le serveur.";
    }
}

// Suppression (Réservée EXCLUSIVEMENT à l'Administrateur)
if (isset($_GET['delete_id'])) {
    if (!peutSupprimer($currentUser)) {
        $errNotice = "Accès refusé : Seul l'Administrateur peut supprimer un document.";
    } else {
        $delId = (int)$_GET['delete_id'];
        $dStmt = $pdo->prepare("SELECT titre FROM documents WHERE id = ?");
        $dStmt->execute([$delId]);
        $dTarget = $dStmt->fetch();
        if ($dTarget) {
            $pdo->prepare("DELETE FROM documents WHERE id = ?")->execute([$delId]);
            enregistrerAudit($pdo, $currentUser['id'], "Suppression définitive du document : '{$dTarget['titre']}'", "Document");
            $notice = "Le document '{$dTarget['titre']}' a été supprimé par l'administrateur.";
        }
    }
}

$rubriques = $pdo->query("SELECT * FROM rubriques ORDER BY libelle")->fetchAll();

$where = ["1=1"];
$params = [];

if (!empty($_GET['titre'])) {
    $where[] = "d.titre LIKE ?";
    $params[] = '%' . trim($_GET['titre']) . '%';
}
if (!empty($_GET['annee'])) {
    $where[] = "d.annee = ?";
    $params[] = (int)$_GET['annee'];
}
if (!empty($_GET['rubrique_id'])) {
    $where[] = "d.rubrique_id = ?";
    $params[] = (int)$_GET['rubrique_id'];
}
if (!empty($_GET['pays'])) {
    $where[] = "d.pays = ?";
    $params[] = $_GET['pays'];
}

$sql = "SELECT d.*, r.libelle AS rubrique_nom, u.nom_complet AS auteur_nom
        FROM documents d
        JOIN rubriques r ON d.rubrique_id = r.id
        JOIN utilisateurs u ON d.utilisateur_id = u.id
        WHERE " . implode(" AND ", $where) . "
        ORDER BY d.date_ajout DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll();

require_once __DIR__ . '/header.php';
?>
<?php if ($notice): ?><div class="alert alert-success auto-dismiss"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
<?php if ($errNotice): ?><div class="alert alert-danger"><?= htmlspecialchars($errNotice) ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><h3>Filtres de recherche Tri-Axe</h3></div>
  <form method="GET" action="recherche.php">
    <div class="form-grid">
      <div class="form-group">
        <label>Mot-clé dans le titre</label>
        <input type="text" name="titre" class="form-control" value="<?= htmlspecialchars($_GET['titre'] ?? '') ?>" placeholder="Ex : Conjoncture, Audit...">
      </div>
      <div class="form-group">
        <label>Axe 1 : Année</label>
        <select name="annee" class="form-control">
          <option value="">Toutes les années</option>
          <?php for ($y = 2026; $y >= 2020; $y--): ?>
            <option value="<?= $y ?>" <?= (($_GET['annee'] ?? '') == $y) ? 'selected' : '' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Axe 2 : Thème</label>
        <select name="rubrique_id" class="form-control">
          <option value="">Toutes les rubriques</option>
          <?php foreach ($rubriques as $rub): ?>
            <option value="<?= $rub['id'] ?>" <?= (($_GET['rubrique_id'] ?? '') == $rub['id']) ? 'selected' : '' ?>><?= htmlspecialchars($rub['libelle']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Axe 3 : Pays CEMAC</label>
        <select name="pays" class="form-control">
          <option value="">Tous les pays</option>
          <?php foreach (['GABON','CAMEROUN','CONGO','GUINEE_EQUATORIALE','REPUBLIQUE_CENTRAFRICAINE','TCHAD'] as $p): ?>
            <option value="<?= $p ?>" <?= (($_GET['pays'] ?? '') === $p) ? 'selected' : '' ?>><?= $p ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Filtrer</button>
    <a href="recherche.php" class="btn btn-sm" style="border:1px solid #cbd5e1; color:#1e293b; margin-left:8px;">Réinitialiser</a>
  </form>
</div>

<div class="card">
  <div class="card-header">
    <h3>Documents enregistrés (<?= count($documents) ?>)</h3>
    <?php if (peutTeleverserOuModifier($currentUser)): ?>
      <a href="televerser.php" class="btn btn-primary btn-sm">+ Téléverser</a>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Titre</th>
          <th>Année</th>
          <th>Thème</th>
          <th>Pays</th>
          <th>Date d'ajout</th>
          <th>Actions autorisées (<?= htmlspecialchars($currentUser['role']) ?>)</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($documents)): ?>
          <tr><td colspan="6" style="text-align:center;color:#64748b;">Aucun document trouvé.</td></tr>
        <?php else: ?>
          <?php foreach ($documents as $doc): ?>
          <tr>
            <td><strong><?= htmlspecialchars($doc['titre']) ?></strong></td>
            <td><span class="badge badge-blue"><?= htmlspecialchars($doc['annee']) ?></span></td>
            <td><?= htmlspecialchars($doc['rubrique_nom']) ?></td>
            <td><span class="badge badge-green"><?= htmlspecialchars($doc['pays']) ?></span></td>
            <td><?= htmlspecialchars($doc['date_ajout']) ?></td>
            <td class="actions-cell">
              <?php if (peutConsulterEtTelecharger($currentUser)): ?>
                <a href="telecharger.php?id=<?= $doc['id'] ?>" class="btn btn-success btn-sm">Consulter / Télécharger</a>
              <?php endif; ?>

              <?php if (peutTeleverserOuModifier($currentUser)): ?>
                <a href="modifier_document.php?id=<?= $doc['id'] ?>" class="btn btn-warning btn-sm">Modifier</a>
              <?php endif; ?>

              <?php if (peutSupprimer($currentUser)): ?>
                <a href="recherche.php?delete_id=<?= $doc['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Confirmer la suppression définitive ?');">Supprimer</a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
