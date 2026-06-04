<?php include("config/ma_base.php"); ?>
<?php include("fonctions/verification.php"); ?>
<?php
$historique_columns = [];
$columns_result = $conn->query("SHOW COLUMNS FROM historique");

if ($columns_result) {
    while ($column = $columns_result->fetch_assoc()) {
        $historique_columns[] = $column['Field'];
    }
}

$has_utilisateur_nom = in_array('utilisateur_nom', $historique_columns);

function historiqueUtilisateurNom($row, $has_utilisateur_nom)
{
    if ($has_utilisateur_nom && !empty($row['utilisateur_nom'])) {
        return $row['utilisateur_nom'];
    }

    return 'Non enregistre';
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
<title>Tableau de Bord</title>
<link rel="stylesheet" href="Style/StyleDashboard.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    
<!-- Sidebar -->
<div class="sidebar">
    <h2>Menu</h2>
    <ul>
        <li><a href="Tableau_de_bord.php" class="active"><svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 13h6V4H4z"/><path d="M14 20h6V4h-6z"/><path d="M4 20h6v-3H4z"/></svg>Dashboard</a></li>
        <li><a href="rapport.php"><svg class="sidebar-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5"/><path d="M10 13h6"/><path d="M10 17h6"/></svg>Rapport</a></li>
        <li><a href="evaluation.php">Nouvelle évaluation</a></li>
        <li><a href="parametres.php">Paramètres</a></li>
    </ul>
</div>

<!-- Contenu principal -->
<div class="main-content">

    <div class="dashboard">

        <!-- Header -->
        <div class="header">
            <h2>Tableau de Bord</h2>
            <p class="subtitle">Vue d'ensemble des évaluations de risques</p>
            <a href="evaluation.php" class="btn">Nouvelle évaluation</a>
        </div>

        <!-- Summary cards -->
        <div class="summary">
            <?php
            $sql_count = "SELECT niveau, COUNT(*) as total FROM historique GROUP BY niveau";
            $result_count = $conn->query($sql_count);

            $faible = $moyen = $eleve = 0;
            $total = 0;

            if ($result_count->num_rows > 0) {
                while ($row = $result_count->fetch_assoc()) {
                    if ($row['niveau'] == 'Faible') $faible = $row['total'];
                    if ($row['niveau'] == 'Moyen') $moyen = $row['total'];
                    if ($row['niveau'] == 'Élevé') $eleve = $row['total'];
                    $total += $row['total'];
                }
            }
            ?>
            <div class="card small faible"><h3>Faibles</h3><p><?php echo $faible; ?></p></div>
            <div class="card small moyen"><h3>Moyens</h3><p><?php echo $moyen; ?></p></div>
            <div class="card small eleve"><h3>Élevés</h3><p><?php echo $eleve; ?></p></div>
            <div class="card small total"><h3>Total</h3><p><?php echo $total; ?></p></div>
        </div>

        
    
        <!-- Charts -->
        <div class="charts">
            <div class="chart-block small">
                <h3>Répartition des risques</h3>
                <canvas id="niveauChart"></canvas>
            </div>
            <div class="chart-block large">
                <h3>Scores par risque</h3>
                <canvas id="scoreChart"></canvas>
            </div>
        </div>

        <!-- Historique -->
        <div class="card full">
            <h3>Évaluations récentes</h3>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Utilisateur</th>
                        <th>Processus</th>
                        <th>Risque</th>
                        <th>Impact</th>
                        <th>Probabilité</th>
                        <th>Score</th>
                        <th>Niveau</th>
                        <th>Recommandation</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $scores = [];
                    $labels = [];
                    $niveau_counts = ["Faible"=>0,"Moyen"=>0,"Élevé"=>0];

                    $sql = "SELECT * FROM historique ORDER BY date_eval DESC LIMIT 15";
                    $result = $conn->query($sql);

                    if ($result->num_rows > 0) {
                        while ($row = $result->fetch_assoc()) {
                            $class = strtolower($row['niveau']);
                            echo "<tr>
                                    <td>".e($row['date_eval'])."</td>
                                    <td>".e(historiqueUtilisateurNom($row, $has_utilisateur_nom))."</td>
                                    <td>".e($row['processus'])."</td>
                                    <td>".e($row['risque'])."</td>
                                    <td>".e($row['impact_total'])."</td>
                                    <td>".e($row['probabilite_total'])."</td>
                                    <td>".e($row['score'])."</td>
                                    <td><span class='badge ".e($class)."'>".e($row['niveau'])."</span></td>
                                    <td>".e($row['recommandation'])."</td>
                                  </tr>";

                            $labels[] = $row['risque'];
                            $scores[] = $row['score'];
                            if (isset($niveau_counts[$row['niveau']])) {
                                $niveau_counts[$row['niveau']]++;
                            }
                        }
                    } else {
                        echo "<tr><td colspan='9'>Aucun historique disponible</td></tr>";
                    }

                    $conn->close();
                    ?>
                </tbody>
            </table>

        </div>

    </div>
</div>

<script>
// Camembert
new Chart(document.getElementById('niveauChart'), {
    type: 'pie',
    data: {
        labels: ['Faible','Moyen','Élevé'],
        datasets: [{
            data: [<?php echo $faible; ?>, <?php echo $moyen; ?>, <?php echo $eleve; ?>],
            backgroundColor: ['#28a745','#ffc107','#dc3545']
        }]
    },
    options: { responsive: true }
});

// Histogramme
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
    options: { responsive: true, plugins: { legend: { display: false } } }
});
</script>]


</body>
</html>
