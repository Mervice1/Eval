<?php
require_once "../auth.php";
requireRole(['Administrateur']);

require_once "../config/ma_base.php";

$totalUsers = 0;
$activeUsers = 0;
$inactiveUsers = 0;
$totalEvaluations = 0;
$recentUsers = [];
$roles = [
    'Administrateur' => 0,
    'Controleur' => 0,
    'Lecteur' => 0
];

$resultUsers = $conn->query("SELECT COUNT(*) AS total FROM utilisateurs");
if($resultUsers){
    $totalUsers = (int)$resultUsers->fetch_assoc()['total'];
}

$resultActive = $conn->query("SELECT is_active, COUNT(*) AS total FROM utilisateurs GROUP BY is_active");
if($resultActive){
    while($row = $resultActive->fetch_assoc()){
        if((int)$row['is_active'] === 1){
            $activeUsers = (int)$row['total'];
        }else{
            $inactiveUsers += (int)$row['total'];
        }
    }
}

$resultRoles = $conn->query("SELECT role, COUNT(*) AS total FROM utilisateurs GROUP BY role");
if($resultRoles){
    while($row = $resultRoles->fetch_assoc()){
        $roles[$row['role']] = (int)$row['total'];
    }
}

$resultEvaluations = $conn->query("SELECT COUNT(*) AS total FROM historique");
if($resultEvaluations){
    $totalEvaluations = (int)$resultEvaluations->fetch_assoc()['total'];
}

$resultRecentUsers = $conn->query("SELECT nom, email, role, is_active FROM utilisateurs ORDER BY id DESC LIMIT 5");
if($resultRecentUsers){
    while($row = $resultRecentUsers->fetch_assoc()){
        $recentUsers[] = $row;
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
    <title>Administration</title>
    <link rel="stylesheet" href="../Style/adminIndex.css">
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
            <a href="index.php" class="active">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 13h6V4H4z"/><path d="M14 20h6V4h-6z"/><path d="M4 20h6v-3H4z"/></svg>
                Tableau de bord
            </a>
            <a href="users.php">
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
        <header class="admin-header">
            <div>
                <p class="eyebrow">Espace admin</p>
                <h1>Tableau de bord administrateur</h1>
                <p class="subtitle">Vue rapide sur les utilisateurs, les roles et les evaluations.</p>
            </div>

            <a class="primary-action" href="users.php">Gerer les utilisateurs</a>
        </header>

        <section class="stats-grid">
            <article class="stat-card">
                <span>Utilisateurs</span>
                <strong><?php echo $totalUsers; ?></strong>
                <small>Total des comptes crees</small>
            </article>

            <article class="stat-card success">
                <span>Comptes actifs</span>
                <strong><?php echo $activeUsers; ?></strong>
                <small>Acces autorises</small>
            </article>

            <article class="stat-card warning">
                <span>Comptes inactifs</span>
                <strong><?php echo $inactiveUsers; ?></strong>
                <small>Acces suspendus</small>
            </article>

            <article class="stat-card blue">
                <span>Evaluations</span>
                <strong><?php echo $totalEvaluations; ?></strong>
                <small>Rapports en historique</small>
            </article>
        </section>

        <section class="content-grid">
            <article class="panel">
                <div class="panel-header">
                    <h2>Repartition des roles</h2>
                    <a href="users.php">Voir tout</a>
                </div>

                <div class="role-list">
                    <?php foreach($roles as $role => $count): ?>
                        <?php
                            $percent = $totalUsers > 0 ? round(($count / $totalUsers) * 100) : 0;
                        ?>
                        <div class="role-row">
                            <div class="role-label">
                                <span><?php echo e($role); ?></span>
                                <strong><?php echo $count; ?></strong>
                            </div>
                            <div class="progress">
                                <span style="width: <?php echo $percent; ?>%"></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>

            <article class="panel">
                <div class="panel-header">
                    <h2>Actions rapides</h2>
                </div>

                <div class="quick-actions">
                    <a href="users.php">
                        <strong>Utilisateurs</strong>
                        <span>Consulter et organiser les comptes.</span>
                    </a>

                    <a href="../rapports.php">
                        <strong>Rapports</strong>
                        <span>Verifier les evaluations precedentes.</span>
                    </a>

                    <a href="../index.php">
                        <strong>Accueil</strong>
                        <span>Retourner a la page principale.</span>
                    </a>
                </div>
            </article>
        </section>

        <section class="panel">
            <div class="panel-header">
                <h2>Derniers utilisateurs</h2>
                <a href="users.php">Gestion complete</a>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($recentUsers) === 0): ?>
                            <tr>
                                <td colspan="4">Aucun utilisateur trouve.</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach($recentUsers as $user): ?>
                            <tr>
                                <td><?php echo e($user['nom']); ?></td>
                                <td><?php echo e($user['email']); ?></td>
                                <td><?php echo e($user['role']); ?></td>
                                <td>
                                    <?php if((int)$user['is_active'] === 1): ?>
                                        <span class="badge active">Actif</span>
                                    <?php else: ?>
                                        <span class="badge inactive">Inactif</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <script>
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
