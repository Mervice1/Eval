<?php
require_once "../auth.php";
requireRole(['Administrateur']);

require_once "../config/ma_base.php";
require_once "admin_protection.php";

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$error = "";

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if($id <= 0){
    header("Location: users.php?error=" . urlencode("Utilisateur introuvable."));
    exit;
}

$targetStmt = $conn->prepare("SELECT id, nom, email, role, is_active, date_creation FROM utilisateurs WHERE id = ? LIMIT 1");
$targetStmt->bind_param("i", $id);
$targetStmt->execute();
$targetResult = $targetStmt->get_result();

if(!$targetResult || $targetResult->num_rows === 0){
    header("Location: users.php?error=" . urlencode("Utilisateur introuvable."));
    exit;
}

$targetUser = $targetResult->fetch_assoc();

if(isSystemAdminAccount($targetUser) && !isCurrentUser($targetUser)){
    header("Location: users.php?error=" . urlencode("Le compte admin systeme est protege et ne peut pas etre modifie par un autre administrateur."));
    exit;
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? '';
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $password = $_POST['password'] ?? '';

    if(isSystemAdminAccount($targetUser)){
        $isActive = 1;
        $role = 'Administrateur';
    }

    if($nom === '' || $email === '' || !in_array($role, ['Administrateur', 'Controleur', 'Lecteur'])){
        $error = "Veuillez remplir correctement tous les champs obligatoires.";
    }elseif($password !== '' && strlen($password) < 6){
        $error = "Le nouveau mot de passe doit contenir au moins 6 caracteres.";
    }else{
        $check = $conn->prepare("SELECT id FROM utilisateurs WHERE email = ? AND id != ? LIMIT 1");
        $check->bind_param("si", $email, $id);
        $check->execute();
        $existing = $check->get_result();

        if($existing && $existing->num_rows > 0){
            $error = "Cet email est deja utilise par un autre utilisateur.";
        }else{
            if($password !== ''){
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "
                    UPDATE utilisateurs
                    SET nom = ?, email = ?, role = ?, is_active = ?, mot_de_passe = ?
                    WHERE id = ?
                    "
                );

                $stmt->bind_param("sssisi", $nom, $email, $role, $isActive, $passwordHash, $id);
            }else{
                $stmt = $conn->prepare(
                    "
                    UPDATE utilisateurs
                    SET nom = ?, email = ?, role = ?, is_active = ?
                    WHERE id = ?
                    "
                );

                $stmt->bind_param("sssii", $nom, $email, $role, $isActive, $id);
            }

            $stmt->execute();

            header("Location: users.php?message=" . urlencode("Utilisateur modifie avec succes."));
            exit;
        }
    }
}

$user = $targetUser;
$isProtectedSystemAdmin = isSystemAdminAccount($user);
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Modifier utilisateur</title>
    <link rel="stylesheet" href="../Style/adminUsers.css">
</head>

<body>
   <button class="sidebar-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false">
        <span></span>
        <span></span>
        <span></span>
    </button>
    <div class="sidebar-overlay" data-sidebar-close></div>

   <aside class="admin-sidebar">
        <div class="brand">
            <div>
                <strong>Administration</strong>
                <small>Evaluation des risques</small>
            </div>
        </div>

        <nav>
            <a href="index.php">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 13h6V4H4z"/><path d="M14 20h6V4h-6z"/><path d="M4 20h6v-3H4z"/></svg>
                Tableau de bord
            </a>
            <a href="users.php" class="active">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Utilisateurs
            </a>
            <!-- <a href="../rapports.php">Rapports</a> -->
            <a href="../index.php">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>
                Accueil
            </a>
        </nav>

        <a class="logout" href="../logout.php">
            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M21 3v18"/></svg>
            Deconnexion
        </a>
    </aside>

    <main class="admin-main">
        <header class="page-header">
            <div>
                <p class="eyebrow">Utilisateur</p>
                <h1>Modifier un compte</h1>
                <p class="subtitle"><?php echo e($user['email']); ?></p>
            </div>

            <a class="secondary-link" href="users.php">Retour aux utilisateurs</a>
        </header>

        <?php if($error): ?>
            <div class="alert error" data-alert><?php echo e($error); ?></div>
        <?php endif; ?>

        <section class="panel edit-panel">
            <div class="panel-header">
                <h2>Informations du compte</h2>
                <span class="badge <?php echo (int)$user['is_active'] === 1 ? 'active' : 'inactive'; ?>">
                    <?php echo (int)$user['is_active'] === 1 ? 'Actif' : 'Inactif'; ?>
                </span>
            </div>

            <form method="POST" action="edit_user.php" class="user-form edit-form">
                <input type="hidden" name="id" value="<?php echo (int)$user['id']; ?>">

                <label>
                    Nom
                    <input type="text" name="nom" value="<?php echo e($user['nom']); ?>" required>
                </label>

                <label>
                    Email
                    <input type="email" name="email" value="<?php echo e($user['email']); ?>" required>
                </label>

                <label>
                    Role
                    <select name="role" required>
                        <option value="Controleur" <?php echo $user['role'] === 'Controleur' ? 'selected' : ''; ?>>Controleur</option>
                        <option value="Lecteur" <?php echo $user['role'] === 'Lecteur' ? 'selected' : ''; ?>>Lecteur</option>
                        <option value="Administrateur" <?php echo $user['role'] === 'Administrateur' ? 'selected' : ''; ?>>Administrateur</option>
                    </select>
                </label>

                <label>
                    Nouveau mot de passe
                    <input type="password" name="password" minlength="6" placeholder="Laisser vide pour ne pas changer">
                </label>

                <label class="checkbox-row">
                    <?php if($isProtectedSystemAdmin): ?>
                        <input type="hidden" name="is_active" value="1">
                    <?php endif; ?>
                    <input type="checkbox" name="is_active" <?php echo (int)$user['is_active'] === 1 ? 'checked' : ''; ?> <?php echo $isProtectedSystemAdmin ? 'disabled' : ''; ?>>
                    Compte actif
                </label>

                <div class="form-actions">
                    <button type="submit">Enregistrer les modifications</button>
                    <a href="users.php">Annuler</a>
                </div>
            </form>
        </section>
    </main>

    <script>
        setTimeout(() => {
            document.querySelectorAll('[data-alert]').forEach((alert) => {
                alert.classList.add('hide');

                setTimeout(() => {
                    alert.remove();
                }, 300);
            });
        }, 3000);

        const sidebarToggle = document.querySelector('.sidebar-toggle');
        const sidebarOverlay = document.querySelector('.sidebar-overlay');

        function closeSidebarOnMobile() {
            document.body.classList.remove('sidebar-open');
            sidebarToggle.setAttribute('aria-expanded', 'false');
        }

        sidebarToggle.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 980px)').matches) {
                const isOpen = document.body.classList.toggle('sidebar-open');
                sidebarToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            } else {
                const isCollapsed = document.body.classList.toggle('sidebar-collapsed');
                sidebarToggle.setAttribute('aria-expanded', isCollapsed ? 'false' : 'true');
            }
        });

        sidebarOverlay.addEventListener('click', closeSidebarOnMobile);

        window.addEventListener('resize', () => {
            if (!window.matchMedia('(max-width: 980px)').matches) {
                document.body.classList.remove('sidebar-open');
            }
        });
    </script>
</body>

</html>

<?php $conn->close(); ?>
