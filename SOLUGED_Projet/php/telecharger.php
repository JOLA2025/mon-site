<?php
require_once __DIR__ . '/../config/auth.php';

// Strict RBAC : Seuls l'Administrateur et l'Économiste-Consultant peuvent consulter/télécharger les documents
if (!peutConsulterEtTelecharger($currentUser)) {
    header('Location: recherche.php?err=interdit_consultation');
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

$filePath = __DIR__ . '/../' . $doc['chemin_fichier'];
enregistrerAudit($pdo, $currentUser['id'], "Consultation / Téléchargement : '{$doc['titre']}'", "Document");

if (file_exists($filePath)) {
    $filename = basename($filePath);
    header('Content-Description: File Transfer');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    exit;
} else {
    header('Location: recherche.php?err=fichier_introuvable');
    exit;
}
?>
