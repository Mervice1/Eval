<?php

if(session_status() === PHP_SESSION_NONE){
    session_start();
}

require(__DIR__ . "/../config/ma_base.php");

$error = "";

function redirectLoginUserByRole($role)
{
    switch (strtolower(trim($role))) {
        case 'administrateur':
        case 'admin':
            header("Location: admin/index.php");
            break;

        case 'controleur':
            header("Location: processus.php");
            break;

        case 'lecteur':
            header("Location: tableau_de_bord.php");
            break;

        default:
            header("Location: index.php");
            break;
    }

    exit;
}



if ($_SERVER['REQUEST_METHOD'] === "POST") {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare(
        "
        SELECT *
        FROM utilisateurs
        WHERE email = ?
        LIMIT 1
        "
    );

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
        $error = "Email incorrect";
    } else {
        $user = $result->fetch_assoc();

        if (!$user['is_active']) {
            $error = "Compte desactive";
        } elseif (password_verify($password, $user['mot_de_passe'])) {
            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id' => $user['id'],
                'nom' => $user['nom'],
                'email' => $user['email'],
                'role' => $user['role']
            ];

            redirectLoginUserByRole($user['role']);
        } else {
            $error = "Mot de passe incorrect";
        }
    }
}

if (isset($_SESSION['user'])) {
    redirectLoginUserByRole($_SESSION['user']['role']);
}
