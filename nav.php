<?php
$role = $_SESSION['user']['role'] ?? '';
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');

function navActive($pages)
{
    global $currentPage, $currentScript;

    if(!is_array($pages)){
        $pages = [$pages];
    }

    foreach($pages as $page){
        $page = str_replace('\\', '/', $page);

        if(str_contains($page, '/')){
            if(str_ends_with($currentScript, $page)){
                return 'active';
            }
        }elseif($currentPage === $page && !str_contains($currentScript, '/admin/')){
            return 'active';
        }
    }

    return '';
}
?>

<style>
/* RESET IMPORTANT */
body {
    margin: 0;
}

/* NAVBAR */
.navbar {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 60px;

    background: rgba(30, 58, 138, 0.95);
    color: white;

    display: flex;
    justify-content: space-between;
    align-items: center;

    padding: 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.1);

    z-index: 1000;
}

/* TITRE */
.navbar h2 {
    margin: 0;
    font-size: 18px;
    color: white;
}

/* LIENS */
.navbar div {
    display: flex;
    align-items: center;
}

.navbar a {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: white;
    margin-left: 20px;
    text-decoration: none;
    font-size: 14px;
    transition: 0.3s;
    padding: 9px 10px;
    border-radius: 9px;
}

.navbar .nav-icon {
    width: 17px;
    height: 17px;
    flex: 0 0 auto;
}

.navbar a:hover {
    color: #93c5fd;
}

.navbar a.active {
    color: #1e3a8a;
    background: #ffffff;
    box-shadow: 0 8px 18px rgba(15, 23, 42, 0.16);
}

.navbar a.active .nav-icon {
    color: #2563eb;
}
</style>

<div class="navbar">
    <h2>Logiciel d'evaluation de Risque</h2>

    <div>
        <a class="<?php echo navActive('index.php'); ?>" href="index.php">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>
            Accueil
        </a>

        <?php if($role === 'Administrateur'): ?>
            <a class="<?php echo navActive('/admin/index.php'); ?>" href="admin/index.php">
                <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 13h6V4H4z"/><path d="M14 20h6V4h-6z"/><path d="M4 20h6v-3H4z"/></svg>
                Administration
            </a>
        <?php endif; ?>

        <a class="<?php echo navActive('tableau_de_bord.php'); ?>" href="tableau_de_bord.php">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 13h6V4H4z"/><path d="M14 20h6V4h-6z"/><path d="M4 20h6v-3H4z"/></svg>
            Tableau de bord
        </a>
        <a class="<?php echo navActive(['rapports.php', 'rapport.php']); ?>" href="rapports.php">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h6"/><path d="M10 17h6"/></svg>
            Rapports
        </a>
        <a class="<?php echo navActive('logout.php'); ?>" href="logout.php">
            <svg class="nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M21 3v18"/></svg>
            Deconnexion
        </a>
    </div>
</div>
