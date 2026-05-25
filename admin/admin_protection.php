<?php

function normalizeAdminProtectionValue($value)
{
    $value = strtolower(trim((string)$value));
    $value = str_replace(
        ['Ã¨', 'Ã©', 'Ãª', 'è', 'é', 'ê', '_', '-', '.'],
        ['e', 'e', 'e', 'e', 'e', 'e', ' ', ' ', ' '],
        $value
    );

    return preg_replace('/\s+/', ' ', $value);
}

function isSystemAdminAccount($user)
{
    if(!$user){
        return false;
    }

    $id = (int)($user['id'] ?? 0);
    $role = (string)($user['role'] ?? '');
    $nom = normalizeAdminProtectionValue($user['nom'] ?? '');
    $email = normalizeAdminProtectionValue($user['email'] ?? '');

    if($id === 1 && $role === 'Administrateur'){
        return true;
    }

    return $role === 'Administrateur'
        && (
            in_array($nom, ['admin systeme', 'administrateur systeme', 'admin supreme', 'administrateur supreme'])
            || strpos($email, 'admin systeme') !== false
            || strpos($email, 'admin supreme') !== false
            || strpos($email, 'systeme') !== false
        );
}

function currentUserId()
{
    return (int)($_SESSION['user']['id'] ?? 0);
}

function isCurrentUser($user)
{
    return currentUserId() === (int)($user['id'] ?? 0);
}
