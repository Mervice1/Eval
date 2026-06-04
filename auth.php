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
    header("Location: /Evalution_app/index.php");
    exit;
}
