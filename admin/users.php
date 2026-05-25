<?php
require_once "../auth.php";
requireRole(['Administrateur']);

require_once "../config/ma_base.php";
require_once "admin_protection.php";

$message = $_GET['message'] ?? '';
$error = $_GET['error'] ?? '';
$search = trim($_GET['search'] ?? '');
$roleFilter = $_GET['role'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$where = [];
$params = [];
$types = "";

if($search !== ''){
    $where[] = "(nom LIKE ? OR email LIKE ?)";
    $like = "%".$search."%";
    $params[] = $like;
    $params[] = $like;
    $types .= "ss";
}

if(in_array($roleFilter, ['Administrateur', 'Controleur', 'Lecteur'])){
    $where[] = "role = ?";
    $params[] = $roleFilter;
    $types .= "s";
}

if($statusFilter === 'active' || $statusFilter === 'inactive'){
    $where[] = "is_active = ?";
    $params[] = $statusFilter === 'active' ? 1 : 0;
    $types .= "i";
}

$sql = "SELECT id, nom, email, role, date_creation, is_active FROM utilisateurs";

if(count($where) > 0){
    $sql .= " WHERE " . implode(" AND ", $where);
}

$sql .= " ORDER BY date_creation DESC, id DESC";

$stmt = $conn->prepare($sql);

if(count($params) > 0){
    $bindParams = [$types];

    foreach($params as $key => $value){
        $bindParams[] = &$params[$key];
    }

    call_user_func_array([$stmt, 'bind_param'], $bindParams);
}

$stmt->execute();
$res = $stmt->get_result();

$users = [];
while($row = $res->fetch_assoc()){
    $users[] = $row;
}

$totalUsers = 0;
$activeUsers = 0;
$inactiveUsers = 0;

$stats = $conn->query("SELECT is_active, COUNT(*) AS total FROM utilisateurs GROUP BY is_active");
if($stats){
    while($row = $stats->fetch_assoc()){
        $totalUsers += (int)$row['total'];

        if((int)$row['is_active'] === 1){
            $activeUsers = (int)$row['total'];
        }else{
            $inactiveUsers += (int)$row['total'];
        }
    }
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Gestion utilisateurs</title>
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
                <p class="eyebrow">Administration</p>
                <h1>Gestion des utilisateurs</h1>
                <p class="subtitle">Creer, consulter et controler les acces au logiciel.</p>
            </div>

            <a class="secondary-link" href="index.php">Retour admin</a>
        </header>

        <?php if($message): ?>
            <div class="alert success" data-alert><?php echo e($message); ?></div>
        <?php endif; ?>

        <?php if($error): ?>
            <div class="alert error" data-alert><?php echo e($error); ?></div>
        <?php endif; ?>

        <section class="stats-grid">
            <article class="stat-card">
                <span>Total</span>
                <strong><?php echo $totalUsers; ?></strong>
            </article>

            <article class="stat-card active">
                <span>Actifs</span>
                <strong><?php echo $activeUsers; ?></strong>
            </article>

            <article class="stat-card inactive">
                <span>Inactifs</span>
                <strong><?php echo $inactiveUsers; ?></strong>
            </article>
        </section>

        <section class="layout-grid">
            <article class="panel form-panel">
                <h2>Nouvel utilisateur</h2>

                <form method="POST" action="create.php" class="user-form">
                    <label>
                        Nom
                        <input type="text" name="nom" required>
                    </label>

                    <label>
                        Email
                        <input type="email" name="email" required>
                    </label>

                    <label>
                        Mot de passe
                        <input type="password" name="password" required minlength="6">
                    </label>

                    <label>
                        Role
                        <select name="role" required>
                            <option value="Controleur">Controleur</option>
                            <option value="Lecteur">Lecteur</option>
                            <option value="Administrateur">Administrateur</option>
                        </select>
                    </label>

                    <button type="submit">Creer le compte</button>
                </form>
            </article>

            <article class="panel table-panel">
                <div class="panel-header">
                    <h2>Comptes utilisateurs</h2>
                </div>

                <form method="GET" class="filters">
                    <input type="search" name="search" placeholder="Rechercher nom ou email" value="<?php echo e($search); ?>">

                    <select name="role">
                        <option value="">Tous les roles</option>
                        <option value="Administrateur" <?php echo $roleFilter === 'Administrateur' ? 'selected' : ''; ?>>Administrateur</option>
                        <option value="Controleur" <?php echo $roleFilter === 'Controleur' ? 'selected' : ''; ?>>Controleur</option>
                        <option value="Lecteur" <?php echo $roleFilter === 'Lecteur' ? 'selected' : ''; ?>>Lecteur</option>
                    </select>

                    <select name="status">
                        <option value="">Tous les statuts</option>
                        <option value="active" <?php echo $statusFilter === 'active' ? 'selected' : ''; ?>>Actifs</option>
                        <option value="inactive" <?php echo $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactifs</option>
                    </select>

                    <button type="submit">Filtrer</button>
                    <a href="users.php">Reinitialiser</a>
                </form>

                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Utilisateur</th>
                                <th>Role</th>
                                <th>Date creation</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(count($users) === 0): ?>
                                <tr>
                                    <td colspan="5" class="empty">Aucun utilisateur trouve.</td>
                                </tr>
                            <?php endif; ?>

                            <?php foreach($users as $user): ?>
                                <?php
                                    $isProtectedSystemAdmin = isSystemAdminAccount($user);
                                    $canEdit = !$isProtectedSystemAdmin || isCurrentUser($user);
                                    $canChangeStatus = !$isProtectedSystemAdmin || isCurrentUser($user);
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo e($user['nom']); ?></strong>
                                        <span><?php echo e($user['email']); ?></span>
                                    </td>
                                    <td><?php echo e($user['role']); ?></td>
                                    <td><?php echo e($user['date_creation']); ?></td>
                                    <td>
                                        <?php if((int)$user['is_active'] === 1): ?>
                                            <span class="badge active">Actif</span>
                                        <?php else: ?>
                                            <span class="badge inactive">Inactif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="actions">
                                            <?php if($canEdit): ?>
                                                <a href="edit_user.php?id=<?php echo (int)$user['id']; ?>">Modifier</a>
                                            <?php else: ?>
                                                <span class="locked-action">Protege</span>
                                            <?php endif; ?>

                                            <?php if($canChangeStatus): ?>
                                                <form method="POST" action="delete.php">
                                                    <input type="hidden" name="id" value="<?php echo (int)$user['id']; ?>">
                                                    <input type="hidden" name="action" value="<?php echo (int)$user['is_active'] === 1 ? 'deactivate' : 'activate'; ?>">

                                                    <?php if((int)$user['is_active'] === 1): ?>
                                                        <button type="submit" class="danger" <?php echo $isProtectedSystemAdmin ? 'disabled' : ''; ?>>Desactiver</button>
                                                    <?php else: ?>
                                                        <button type="submit">Activer</button>
                                                    <?php endif; ?>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>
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
