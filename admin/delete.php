<?php
require_once "../auth.php";
requireRole(['Administrateur']);

require_once "../config/ma_base.php";
require_once "admin_protection.php";

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header("Location: users.php");
    exit;
}

$id = (int)($_POST['id'] ?? 0);
$action = $_POST['action'] ?? '';

if($id <= 0 || !in_array($action, ['activate', 'deactivate'])){
    header("Location: users.php?error=" . urlencode("Action invalide."));
    exit;
}

$isActive = $action === 'activate' ? 1 : 0;

$target = null;
$check = $conn->prepare("SELECT id, nom, email, role, is_active FROM utilisateurs WHERE id = ? LIMIT 1");
$check->bind_param("i", $id);
$check->execute();
$result = $check->get_result();

if($result && $result->num_rows > 0){
    $target = $result->fetch_assoc();
}

if(!$target){
    header("Location: users.php?error=" . urlencode("Utilisateur introuvable."));
    exit;
}

if(isSystemAdminAccount($target) && (!isCurrentUser($target) || $action === 'deactivate')){
    header("Location: users.php?error=" . urlencode("Le compte admin systeme est protege et ne peut pas etre desactive par un autre administrateur."));
    exit;
}

$stmt = $conn->prepare("UPDATE utilisateurs SET is_active = ? WHERE id = ?");
$stmt->bind_param("ii", $isActive, $id);
$stmt->execute();

$message = $isActive ? "Utilisateur active avec succes." : "Utilisateur desactive avec succes.";

header("Location: users.php?message=" . urlencode($message));
exit;
