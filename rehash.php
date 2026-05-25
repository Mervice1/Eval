<?php

include("config/ma_base.php");

$sql = "SELECT * FROM utilisateurs";

$res = $conn->query($sql);

while($u = $res->fetch_assoc()){

    $id = $u['id'];

    $plainPassword =
        $u['mot_de_passe'];

    /*
    |--------------------------------------------------------------------------
    | HASH
    |--------------------------------------------------------------------------
    */

    $hash =
        password_hash(
            $plainPassword,
            PASSWORD_DEFAULT
        );

    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    */

    $stmt = $conn->prepare(
    "
    UPDATE utilisateurs
    SET mot_de_passe = ?
    WHERE id = ?
    "
    );

    $stmt->bind_param(
        "si",
        $hash,
        $id
    );

    $stmt->execute();

    echo "Utilisateur $id migré<br>";
}

echo "<br>Migration terminée";