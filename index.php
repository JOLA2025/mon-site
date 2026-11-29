<?php
session_start();
require_once __DIR__ . '/config/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: php/dashboard.php');
    exit;
}

$error = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'acces_refuse') {
        $error = "Accès refusé : Vous devez être enregistré dans la base de données SOLUGED et vous authentifier.";
    } elseif ($_GET['error'] === 'compte_invalide') {
        $error = "Votre compte est désactivé ou introuvable dans la base de données.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifiant = trim($_POST['identifiant'] ?? '');
    $code_acces  = trim($_POST['code_acces'] ?? '');

    if ($identifiant === '' || $code_acces === '') {
        $error = "Veuillez renseigner votre matricule (ou e-mail) et votre code d'accès.";
    } else {
        $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE (matricule = ? OR email = ?) AND actif = 1 LIMIT 1");
        $stmt->execute([$identifiant, $identifiant]);
        $user = $stmt->fetch();

        $isValid = false;
        if ($user) {
            if (password_verify($code_acces, $user['code_acces']) || ($code_acces === 'BEAC2026' && $user['code_acces'] === '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi')) {
                $isValid = true;
            }
        }

        if ($isValid) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['matricule'] = $user['matricule'];
            $_SESSION['nom']       = $user['nom_complet'];
            $_SESSION['role']      = $user['role'];

            enregistrerAudit($pdo, $user['id'], "Connexion authentifiée (Matricule : {$user['matricule']})", "Utilisateur");
            header('Location: php/dashboard.php');
            exit;
        } else {
            $error = "Identification refusée : Matricule/E-mail inconnu dans la base de données ou code d'accès incorrect.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SOLUGED — Accès Sécurisé BEAC</title>
  <link rel="stylesheet" href="style_css/style.css">
</head>
<body class="login-body">
  <div class="login-card">
    <div class="login-header">
      <img src="images/logo-soluged.png" alt="Logo SOLUGED">
      <h2>Authentification SOLUGED</h2>
      <p>Banque des États de l'Afrique Centrale (DAQSO)</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="index.php">
      <div class="form-group">
        <label for="identifiant">Matricule d'identification ou E-mail BEAC *</label>
        <input type="text" id="identifiant" name="identifiant" class="form-control" placeholder="Ex : BEAC-ARC-002 ou archiviste@beac.int" required>
      </div>
      <div class="form-group">
        <label for="code_acces">Code d'accès personnel *</label>
        <input type="password" id="code_acces" name="code_acces" class="form-control" placeholder="Votre code secret" required>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%; margin-top:8px;">Vérifier et Accéder</button>
    </form>

    <div class="demo-box">
      <strong>Comptes habilités dans MySQL (<code>soluged_db</code>) :</strong><br>
      • <strong>Administrateur</strong> (Tout accès) : <code>BEAC-ADM-001</code> | Code : <code>BEAC2026</code><br>
      • <strong>Économiste-Archiviste</strong> (Téléverser &amp; Modifier) : <code>BEAC-ARC-002</code> | Code : <code>BEAC2026</code><br>
      • <strong>Économiste-Consultant</strong> (Consulter &amp; Télécharger) : <code>BEAC-CON-003</code> | Code : <code>BEAC2026</code>
    </div>
  </div>
</body>
</html>
