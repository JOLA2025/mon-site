<?php
session_start();
require_once __DIR__ . '/../config/db.php';
if (isset($_SESSION['user_id'])) {
    enregistrerAudit($pdo, $_SESSION['user_id'], "Déconnexion du système SOLUGED", "Utilisateur");
}
session_destroy();
header('Location: ../index.php');
exit;
?>
