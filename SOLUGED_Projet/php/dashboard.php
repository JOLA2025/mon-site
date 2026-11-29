<?php
require_once __DIR__ . '/../config/auth.php';
$pageTitle = "Tableau de bord général";

$totalDocs  = $pdo->query("SELECT COUNT(*) FROM documents")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE actif = 1")->fetchColumn();
$totalLogs  = $pdo->query("SELECT COUNT(*) FROM journal_activite")->fetchColumn();

$recentDocs = $pdo->query("
    SELECT d.*, r.libelle AS rubrique_nom, u.nom_complet AS auteur_nom, u.matricule
    FROM documents d
    JOIN rubriques r ON d.rubrique_id = r.id
    JOIN utilisateurs u ON d.utilisateur_id = u.id
    ORDER BY d.date_ajout DESC LIMIT 6
")->fetchAll();

require_once __DIR__ . '/header.php';
?>
<div style="margin-bottom: 24px;">
  <img src="../images/IMAGE1.png" alt="Bannière SOLUGED BEAC" style="width:100%; border-radius:12px;">
</div>

<div class="alert alert-info">
  <strong>Vos droits d'accès actifs (<?= htmlspecialchars($currentUser['role']) ?>) :</strong>
  <?php if (estAdmin($currentUser)): ?>
    Accès complet : Téléversement, Modification, Suppression, Consultation, Gestion des utilisateurs et Journal d'audit.
  <?php elseif ($currentUser['role'] === 'economiste_archiviste'): ?>
    Archivage : Vous pouvez <strong>téléverser</strong> de nouveaux documents et <strong>modifier</strong> les métadonnées/fichiers existants (la consultation/téléchargement public est réservée aux consultants et à l'administrateur).
  <?php else: ?>
    Consultation : Vous pouvez <strong>rechercher, consulter et télécharger</strong> tous les documents archivés (ajout et modification non autorisés).
  <?php endif; ?>
</div>

<div class="stats-grid">
  <div class="stat-card"><div class="label">Documents Archivés</div><div class="value"><?= $totalDocs ?></div></div>
  <div class="stat-card"><div class="label">Agents Habilités</div><div class="value"><?= $totalUsers ?></div></div>
  <div class="stat-card"><div class="label">Pays Membres CEMAC</div><div class="value">6</div></div>
  <?php if (estAdmin($currentUser)): ?>
    <div class="stat-card"><div class="label">Traces d'Audit</div><div class="value"><?= $totalLogs ?></div></div>
  <?php endif; ?>
</div>

<div class="card">
  <div class="card-header">
    <h3>Derniers documents indexés (Classification Tri-Axe)</h3>
    <?php if (peutTeleverserOuModifier($currentUser)): ?>
      <a href="televerser.php" class="btn btn-primary btn-sm">+ Téléverser un document</a>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table>
      <thead>
        <tr>
          <th>Titre du document</th>
          <th>Axe 1 : Année</th>
          <th>Axe 2 : Thème</th>
          <th>Axe 3 : Pays</th>
          <th>Archivé par</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($recentDocs as $doc): ?>
        <tr>
          <td><strong><?= htmlspecialchars($doc['titre']) ?></strong></td>
          <td><span class="badge badge-blue"><?= htmlspecialchars($doc['annee']) ?></span></td>
          <td><?= htmlspecialchars($doc['rubrique_nom']) ?></td>
          <td><span class="badge badge-green"><?= htmlspecialchars($doc['pays']) ?></span></td>
          <td><?= htmlspecialchars($doc['auteur_nom']) ?> (<code><?= htmlspecialchars($doc['matricule']) ?></code>)</td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require_once __DIR__ . '/footer.php'; ?>
