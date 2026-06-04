<?php
session_start();
/*if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}*/

include("../config/ma_base.php");

// Récupérer les utilisateurs
$stmt = $db->query("SELECT * FROM utilisateurs");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Gestion Utilisateurs</title>

<style>
body { font-family: Arial; background:#f4f6f9; margin:0; }

.container { margin:30px; }

h2 { color:#1e293b; }

table {
    width:100%;
    border-collapse: collapse;
    background:white;
    border-radius:10px;
    overflow:hidden;
}

th, td {
    padding:12px;
    border-bottom:1px solid #ddd;
    text-align:left;
}

th {
    background:#1e293b;
    color:white;
}

.btn {
    padding:6px 10px;
    border-radius:5px;
    text-decoration:none;
    color:white;
    font-size:14px;
}

.add { background:green; }
.edit { background:orange; }
.delete { background:red; }
</style>
</head>

<body>

<div class="container">

<h2>👤 Gestion des Utilisateurs</h2>

<a class="btn add" href="add_user.php">+ Ajouter utilisateur</a>

<br><br>

<table>
<tr>
    <th>ID</th>
    <th>Nom</th>
    <th>Email</th>
    <th>Actions</th>
</tr>

<?php foreach ($users as $u): ?>
<tr>
    <td><?= $u['id'] ?></td>
    <td><?= htmlspecialchars($u['nom']) ?></td>
    <td><?= htmlspecialchars($u['email']) ?></td>
    <td>
        <a class="btn edit" href="edit_user.php?id=<?= $u['id'] ?>">Modifier</a>
        <a class="btn delete" href="delete_user.php?id=<?= $u['id'] ?>" onclick="return confirm('Supprimer cet utilisateur ?')">Supprimer</a>
    </td>
</tr>
<?php endforeach; ?>

</table>

</div>

</body>
</html>
