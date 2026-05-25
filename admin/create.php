<?php
require_once "../auth.php";
requireRole(['Administrateur']);

require_once "../config/ma_base.php";

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
    header("Location: users.php");
    exit;
}

$nom = trim($_POST['nom'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';

if($nom === '' || $email === '' || $password === '' || !in_array($role, ['Administrateur', 'Controleur', 'Lecteur'])){
    header("Location: users.php?error=" . urlencode("Veuillez remplir correctement tous les champs."));
    exit;
}

if(strlen($password) < 6){
    header("Location: users.php?error=" . urlencode("Le mot de passe doit contenir au moins 6 caracteres."));
    exit;
}

$check = $conn->prepare("SELECT id FROM utilisateurs WHERE email = ? LIMIT 1");
$check->bind_param("s", $email);
$check->execute();
$existing = $check->get_result();

if($existing && $existing->num_rows > 0){
    header("Location: users.php?error=" . urlencode("Cet email existe deja."));
    exit;
}

$passwordHash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "
    INSERT INTO utilisateurs
    (
        nom,
        email,
        mot_de_passe,
        role,
        is_active
    )
    VALUES
    (?, ?, ?, ?, 1)
    "
);

$stmt->bind_param("ssss", $nom, $email, $passwordHash, $role);
$stmt->execute();

header("Location: users.php?message=" . urlencode("Utilisateur cree avec succes."));
exit;
