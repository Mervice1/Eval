<?php
require_once "auth.php";

requireRole([
    'Administrateur',
    'Controleur',
    'Lecteur'
]);

include("config/ma_base.php");

$selected_id = isset($_GET['id']) ? (int)$_GET['id'] : null;

$columns = [];
$columns_result = $conn->query("SHOW COLUMNS FROM historique");

if($columns_result){
    while($column = $columns_result->fetch_assoc()){
        $columns[] = $column['Field'];
    }
}

$has_score_theorique = in_array('score_theorique', $columns);
$has_niveau_theorique = in_array('niveau_theorique', $columns);
$has_score_ocr = in_array('score_ocr', $columns);
$has_rapport_detail = in_array('rapport_detail', $columns);
$has_utilisateur_nom = in_array('utilisateur_nom', $columns);

$evaluations = [];
$result = $conn->query("SELECT * FROM historique ORDER BY date_eval DESC");

if($result){
    while($row = $result->fetch_assoc()){
        $evaluations[] = $row;
    }
}

if(!$selected_id && count($evaluations) > 0){
    $selected_id = (int)$evaluations[0]['id_eval'];
}

$selected = null;

if($selected_id){
    $stmt = $conn->prepare("SELECT * FROM historique WHERE id_eval = ? LIMIT 1");
    $stmt->bind_param("i", $selected_id);
    $stmt->execute();
    $selected_result = $stmt->get_result();

    if($selected_result && $selected_result->num_rows > 0){
        $selected = $selected_result->fetch_assoc();
    }
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function displayText($value)
{
    $value = (string)$value;

    return str_replace(
        ['Eleve', 'Elevé', 'Elévé', 'ElevÃ©', 'Risque eleve', 'Risque Elevé'],
        ['Élevé', 'Élevé', 'Élevé', 'Élevé', 'Risque élevé', 'Risque élevé'],
        $value
    );
}

function badgeClass($niveau)
{
    $niveau = strtolower((string)$niveau);

    if(strpos($niveau, 'moyen') !== false){
        return 'moyen';
    }

    if(strpos($niveau, 'eleve') !== false || strpos($niveau, 'elev') !== false){
        return 'eleve';
    }

    return 'faible';
}

function evaluationUserName($evaluation, $has_utilisateur_nom)
{
    if($has_utilisateur_nom && !empty($evaluation['utilisateur_nom'])){
        return $evaluation['utilisateur_nom'];
    }

    return 'Non enregistré';
}

$role = $_SESSION['user']['role'] ?? '';
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Historique des rapports</title>
    <link rel="stylesheet" href="Style/StyleRapports.css">
</head>

<body>
<?php include("nav.php"); ?>

<main class="reports-page">
    <section class="reports-header">
        <div>
            <p class="eyebrow">Historique</p>
            <h1>Rapports des évaluations précédentes</h1>
        </div>

        <?php if($role === 'Controleur'): ?>
            <a class="primary-link" href="evaluation.php">Nouvelle évaluation</a>
        <?php endif; ?>
    </section>

    <section class="reports-layout">
        <aside class="reports-list">
            <h2>Évaluations</h2>

            <?php if(count($evaluations) === 0): ?>
                <p class="empty">Aucune évaluation enregistrée.</p>
            <?php endif; ?>

            <?php foreach($evaluations as $evaluation): ?>
                <?php $active = ((int)$evaluation['id_eval'] === (int)$selected_id) ? 'active' : ''; ?>

                <a class="report-item <?php echo $active; ?>" href="rapports.php?id=<?php echo (int)$evaluation['id_eval']; ?>">
                    <span class="report-date"><?php echo e($evaluation['date_eval']); ?></span>
                    <strong><?php echo e($evaluation['risque']); ?></strong>
                    <small><?php echo e($evaluation['processus']); ?></small>
                    <small>Par <?php echo e(evaluationUserName($evaluation, $has_utilisateur_nom)); ?></small>
                    <span class="mini-badge <?php echo badgeClass($evaluation['niveau']); ?>">
                        <?php echo e(displayText($evaluation['niveau'])); ?>
                    </span>
                </a>
            <?php endforeach; ?>
        </aside>

        <section class="report-detail">
            <?php if(!$selected): ?>
                <div class="detail-card">
                    <h2>Aucun rapport sélectionné</h2>
                    <p>Sélectionnez une évaluation dans la liste pour afficher son rapport complet.</p>
                </div>
            <?php else: ?>
                <div class="detail-card hero-card">
                    <div>
                        <p class="eyebrow">Rapport du <?php echo e($selected['date_eval']); ?></p>
                        <h2><?php echo e($selected['risque']); ?></h2>
                        <p><?php echo e($selected['processus']); ?></p>
                        <p>Évaluation faite par <?php echo e(evaluationUserName($selected, $has_utilisateur_nom)); ?></p>
                    </div>

                    <span class="status-badge <?php echo badgeClass($selected['niveau']); ?>">
                        <?php echo e(displayText($selected['niveau'])); ?>
                    </span>
                </div>

                <div class="metrics-grid">
                    <div class="metric-card">
                        <span>Impact</span>
                        <strong><?php echo e($selected['impact_total']); ?></strong>
                    </div>

                    <div class="metric-card">
                        <span>Probabilité</span>
                        <strong><?php echo e($selected['probabilite_total']); ?></strong>
                    </div>

                    <div class="metric-card">
                        <span>Score final</span>
                        <strong><?php echo e($selected['score']); ?></strong>
                    </div>

                    <div class="metric-card">
                        <span>Évaluateur</span>
                        <strong><?php echo e(evaluationUserName($selected, $has_utilisateur_nom)); ?></strong>
                    </div>

                    <div class="metric-card">
                        <span>Score théorique</span>
                        <strong>
                            <?php echo $has_score_theorique ? e($selected['score_theorique']) : 'Non enregistré'; ?>
                        </strong>
                    </div>

                    <div class="metric-card">
                        <span>Niveau théorique</span>
                        <strong>
                            <?php echo $has_niveau_theorique ? e(displayText($selected['niveau_theorique'])) : 'Non enregistré'; ?>
                        </strong>
                    </div>

                    <div class="metric-card">
                        <span>Score OCR</span>
                        <strong>
                            <?php echo $has_score_ocr ? e($selected['score_ocr']) . '%' : 'Non enregistré'; ?>
                        </strong>
                    </div>
                </div>

                <div class="detail-card">
                    <h2>Détails des anomalies</h2>

                    <div class="rich-text">
                        <?php if($has_rapport_detail && !empty($selected['rapport_detail'])): ?>
                            <?php echo $selected['rapport_detail']; ?>
                        <?php else: ?>
                            <p>Les détails OCR ne sont pas disponibles pour cette ancienne évaluation.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="detail-card">
                    <h2>Recommandation</h2>
                    <p class="recommendation"><?php echo e($selected['recommandation']); ?></p>
                </div>
            <?php endif; ?>
        </section>
    </section>
</main>

</body>
</html>

<?php $conn->close(); ?>
