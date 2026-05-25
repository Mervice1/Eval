<?php

if(session_status() === PHP_SESSION_NONE){

    session_start();
}
// UTILISATEUR CONNECTE


if(!isset($_SESSION['user'])){

    header("Location: /Evalution_app/login.php");
    exit;
}

// ROLE


function userRole(){

    return $_SESSION['user']['role'] ?? null;
}

// VERIFICATION ROLE


function requireRole($roles = []){

    $userRole = userRole();

    if(!in_array($userRole, $roles)){

        http_response_code(403);

        die("
        <h1>403 - Accès refusé</h1>

        Vous n'avez pas les permissions nécessaires.
        ");
    }
}
function redirectByRole(){

    $role = userRole();
    // echo "Role : $role";

    switch($role){

        case 'Administrateur':

            header(
                "Location: admin/index.php"
            );

        break;

        case 'Controleur':

            header(
                "Location: processus.php"
            );

        break;

        case 'Lecteur':

            header(
                "Location: tableau_de_bord.php"
            );

        break;

        default:

            header(
                "Location: index.php"
            );

        break;
    }

    exit;
}
