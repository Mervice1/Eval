<?php
include("config/ma_base.php");
require_once "auth.php";

requireRole([
    'Lecteur',
    'Controleur',
    'Administrateur'
]);

$historique_columns = [];
$columns_result = $conn->query("SHOW COLUMNS FROM historique");

if($columns_result){
    while($column = $columns_result->fetch_assoc()){
        $historique_columns[] = $column['Field'];
    }
}

$has_utilisateur_nom = in_array('utilisateur_nom', $historique_columns);

function historiqueUtilisateurNom($row, $has_utilisateur_nom)
{
    if($has_utilisateur_nom && !empty($row['utilisateur_nom'])){
        return $row['utilisateur_nom'];
    }

    return 'Non enregistre';
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Tableau de Bord</title>
    <link rel="stylesheet" href="Style/StyleDashboard.css?v=5">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <button class="sidebar-toggle" type="button" aria-label="Ouvrir le menu" aria-expanded="false">
        <span></span>
        <span></span>
        <span></span>
    </button>
    <div class="sidebar-overlay" data-sidebar-close></div>

    <aside class="sidebar">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3 5 6v5c0 4.5 2.9 8.5 7 10 4.1-1.5 7-5.5 7-10V6z"/><path d="m9 12 2 2 4-5"/></svg>
            </span>
            <div>
                <strong>Evaluation</strong>
                <small>Risques financiers</small>
            </div>
        </div>

        <nav>
            <a href="Tableau_de_bord.php" class="active">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 13h6V4H4z"/><path d="M14 20h6V4h-6z"/><path d="M4 20h6v-3H4z"/></svg>
                Dashboard
            </a>
            <a href="rapports.php">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h6"/><path d="M10 17h6"/></svg>
                Rapports
            </a>
            <a href="index.php">
                <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>
                Accueil
            </a>
        </nav>

        <a class="logout" href="logout.php">
            <svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M21 3v18"/></svg>
            Deconnexion
        </a>
    </aside>

    <div class="main-content">
        <div class="dashboard">
            <div class="header">
                <h2>Tableau de Bord</h2>
                <p class="subtitle">Vue d'ensemble des evaluations de risques</p>
            </div>

            <div class="summary">
                <?php
                $sql_count = "SELECT niveau, COUNT(*) as total FROM historique GROUP BY niveau";
                $result_count = $conn->query($sql_count);

                $faible = $moyen = $eleve = 0;
                $total = 0;

                if($result_count && $result_count->num_rows > 0){
                    while($row = $result_count->fetch_assoc()){
                        if($row['niveau'] == 'Faible') $faible = $row['total'];
                        if($row['niveau'] == 'Moyen') $moyen = $row['total'];
                        if($row['niveau'] == 'Eleve' || $row['niveau'] == 'Elevé' || $row['niveau'] == 'Élevé') $eleve = $row['total'];
                        $total += $row['total'];
                    }
                }
                ?>

                <div class="card small faible"><h3>Faibles</h3><p><?php echo $faible; ?></p></div>
                <div class="card small moyen"><h3>Moyens</h3><p><?php echo $moyen; ?></p></div>
                <div class="card small eleve"><h3>Eleves</h3><p><?php echo $eleve; ?></p></div>
                <div class="card small total"><h3>Total</h3><p><?php echo $total; ?></p></div>
            </div>

            <div class="charts">
                <div class="chart-block small">
                    <h3>Repartition des risques</h3>
                    <canvas id="niveauChart"></canvas>
                </div>

                <div class="chart-block large">
                    <h3>Scores par risque</h3>
                    <canvas id="scoreChart"></canvas>
                </div>
            </div>

            <div class="card full">
                <div class="history-header">
                    <h3>Evaluations recentes</h3>
                    <a href="rapports.php" class="btn">Voir plus</a>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Utilisateur</th>
                            <th>Processus</th>
                            <th>Risque</th>
                            <th>Impact</th>
                            <th>Probabilite</th>
                            <th>Score</th>
                            <th>Niveau</th>
                            <th>Recommandation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $scores = [];
                        $labels = [];

                        $sql = "SELECT * FROM historique ORDER BY date_eval DESC LIMIT 8";
                        $result = $conn->query($sql);

                        if($result && $result->num_rows > 0){
                            while($row = $result->fetch_assoc()){
                                $niveau = strtolower($row['niveau']);
                                $class = (strpos($niveau, 'moyen') !== false) ? 'moyen' : ((strpos($niveau, 'elev') !== false || strpos($niveau, 'eleve') !== false) ? 'eleve' : 'faible');

                                echo "<tr>
                                        <td>".htmlspecialchars($row['date_eval'])."</td>
                                        <td>".htmlspecialchars(historiqueUtilisateurNom($row, $has_utilisateur_nom))."</td>
                                        <td>".htmlspecialchars($row['processus'])."</td>
                                        <td>".htmlspecialchars($row['risque'])."</td>
                                        <td>".htmlspecialchars($row['impact_total'])."</td>
                                        <td>".htmlspecialchars($row['probabilite_total'])."</td>
                                        <td>".htmlspecialchars($row['score'])."</td>
                                        <td><span class='badge ".$class."'>".htmlspecialchars($row['niveau'])."</span></td>
                                        <td>".htmlspecialchars($row['recommandation'])."</td>
                                      </tr>";

                                $labels[] = $row['risque'];
                                $scores[] = $row['score'];
                            }
                        }else{
                            echo "<tr><td colspan='9'>Aucun historique disponible</td></tr>";
                        }

                        $conn->close();
                        ?>
                    </tbody>
                </table>

                <div class="history-actions">
                    <a href="rapports.php" class="btn">Voir plus</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        new Chart(document.getElementById('niveauChart'), {
            type: 'pie',
            data: {
                labels: ['Faible', 'Moyen', 'Eleve'],
                datasets: [{
                    data: [<?php echo $faible; ?>, <?php echo $moyen; ?>, <?php echo $eleve; ?>],
                    backgroundColor: ['#28a745', '#ffc107', '#dc3545']
                }]
            },
            options: { responsive: true }
        });

        new Chart(document.getElementById('scoreChart'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    label: 'Score global',
                    data: <?php echo json_encode($scores); ?>,
                    backgroundColor: '#007BFF'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { display: false }
                }
            }
        });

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
