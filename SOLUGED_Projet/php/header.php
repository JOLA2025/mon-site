<?php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SOLUGED — <?= htmlspecialchars($pageTitle ?? 'BEAC DAQSO') ?></title>
  <link rel="stylesheet" href="../style_css/style.css">
</head>
<body>
  <div class="app-layout">
    <aside class="sidebar">
      <div class="sidebar-brand">
        <h2>SOLUGED</h2>
        <span>BEAC • DAQSO Libreville</span>
      </div>
      <ul class="nav-menu">
        <li><a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Tableau de bord</a></li>

        <?php if (peutTeleverserOuModifier($currentUser)): ?>
          <li><a href="televerser.php" class="<?= $currentPage === 'televerser.php' ? 'active' : '' ?>">Téléverser un document</a></li>
        <?php endif; ?>

        <li><a href="recherche.php" class="<?= in_array($currentPage, ['recherche.php', 'modifier_document.php']) ? 'active' : '' ?>">
          <?= $currentUser['role'] === 'economiste_archiviste' ? 'Gérer / Modifier documents' : 'Recherche & Consultation' ?>
        </a></li>

        <?php if (estAdmin($currentUser)): ?>
          <li><a href="utilisateurs.php" class="<?= $currentPage === 'utilisateurs.php' ? 'active' : '' ?>">Habilitations &amp; Audit</a></li>
        <?php endif; ?>

        <li><a href="aide.php" class="<?= $currentPage === 'aide.php' ? 'active' : '' ?>">Guide &amp; Vidéos</a></li>
        <li><a href="logout.php">Déconnexion</a></li>
      </ul>
      <div class="sidebar-footer">
        Profil : <strong><?= htmlspecialchars($currentUser['role']) ?></strong><br>
        Matricule : <?= htmlspecialchars($currentUser['matricule']) ?>
      </div>
    </aside>
    <div class="main-content">
      <header class="topbar">
        <div class="topbar-title"><?= htmlspecialchars($pageTitle ?? '') ?></div>
        <div class="user-pill">
          <div>
            <strong><?= htmlspecialchars($currentUser['nom_complet']) ?></strong><br>
            <span class="role-badge"><?= htmlspecialchars($currentUser['role']) ?></span>
          </div>
          <img src="../images/avatar-user.png" alt="Profil">
        </div>
      </header>
      <main class="container">
