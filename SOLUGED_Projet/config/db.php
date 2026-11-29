<?php
$host = '127.0.0.1';
$dbname = 'soluged_db';
$username = 'root';
$password = '';

try {
    $pdoInit = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);

    $stmt = $pdoInit->query("SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = '$dbname'");
    if (!$stmt->fetch()) {
        $sqlFile = __DIR__ . '/../database/soluged_db.sql';
        if (file_exists($sqlFile)) {
            $pdoInit->exec(file_get_contents($sqlFile));
        }
    }

    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    $checkUser = $pdo->query("SELECT COUNT(*) FROM utilisateurs")->fetchColumn();
    if ($checkUser == 0) {
        $defaultHash = password_hash('BEAC2026', PASSWORD_DEFAULT);
        $ins = $pdo->prepare("INSERT INTO utilisateurs (matricule, nom_complet, email, code_acces, role) VALUES (?, ?, ?, ?, ?)");
        $ins->execute(['BEAC-ADM-001', 'Administrateur DAQSO', 'admin@beac.int', $defaultHash, 'administrateur']);
        $ins->execute(['BEAC-ARC-002', 'Économiste Archiviste Libreville', 'archiviste@beac.int', $defaultHash, 'economiste_archiviste']);
        $ins->execute(['BEAC-CON-003', 'Économiste Consultant CEMAC', 'consultant@beac.int', $defaultHash, 'economiste_consultant']);
    }
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;padding:20px;background:#fee2e2;color:#991b1b;border-radius:8px;margin:20px;'>
            <h3>Erreur de connexion à WampServer (MySQL)</h3>
            <p>Vérifiez que l'icône <strong>WampServer est bien VERTE</strong> dans la barre des tâches.</p>
            <p>Détail : " . htmlspecialchars($e->getMessage()) . "</p>
         </div>");
}

function enregistrerAudit($pdo, $utilisateur_id, $action, $entite = 'Document') {
    $stmt = $pdo->prepare("INSERT INTO journal_activite (utilisateur_id, action, entite) VALUES (?, ?, ?)");
    $stmt->execute([$utilisateur_id, $action, $entite]);
}
?>
