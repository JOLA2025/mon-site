<?php
session_start();
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../index.php?error=acces_refuse');
    exit;
}

$stmtAuth = $pdo->prepare("SELECT id, matricule, nom_complet, email, role, actif FROM utilisateurs WHERE id = ? AND actif = 1");
$stmtAuth->execute([$_SESSION['user_id']]);
$currentUser = $stmtAuth->fetch();

if (!$currentUser) {
    session_destroy();
    header('Location: ../index.php?error=compte_invalide');
    exit;
}

// Helpers RBAC stricts selon le cahier des charges
function estAdmin($user) {
    return $user['role'] === 'administrateur';
}
function peutTeleverserOuModifier($user) {
    return in_array($user['role'], ['administrateur', 'economiste_archiviste']);
}
function peutSupprimer($user) {
    return $user['role'] === 'administrateur';
}
function peutConsulterEtTelecharger($user) {
    return in_array($user['role'], ['administrateur', 'economiste_consultant']);
}
?>
