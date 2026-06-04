<?php
require_once "auth.php";

requireRole([
    'Controleur',
  
]);
if(session_status() === PHP_SESSION_NONE){

    session_start();
}

include("config/ma_base.php");

if(!isset($_SESSION['rapport'])){
    die("Aucun rapport disponible");
}

$data = $_SESSION['rapport'];


//VARIABLES


$risque               = $data['risque'];
$risque_id            = isset($data['risque_id']) ? (int)$data['risque_id'] : 0;
$impact_total         = $data['impact_total'];
$probabilite_total    = $data['probabilite_total'];

$score_theorique      = $data['score_theorique'];
$niveau_theorique     = $data['niveau_theorique'];

$score_ocr            = $data['score_ocr'];

$rapport_detail       = $data['rapport_detail'];

$score_final          = $data['score_final'];
$niveau_final         = $data['niveau_final'];
$cause_identifiee     = $data['cause_identifiee'] ?? '';
$niveau_documentaire  = $data['niveau_documentaire'] ?? '';
$mode_evaluation      = $data['mode_evaluation'] ?? ($_SESSION['mode_evaluation'] ?? 'complete');

if(!in_array($mode_evaluation, ['complete', 'processus', 'documents'])){
    $mode_evaluation = 'complete';
}

function afficherNiveauTexte($niveau){
    $niveau = (string)$niveau;

    return str_replace(
        ['Eleve', 'Elevé', 'Elévé', 'ElevÃ©', 'Risque eleve', 'Risque Elevé'],
        ['Élevé', 'Élevé', 'Élevé', 'Élevé', 'Risque élevé', 'Risque élevé'],
        $niveau
    );
}

$message_theorique = "Le processus est correctement géré en théorie.";

if($niveau_theorique == "Moyen"){
    $message_theorique = "Le processus est partiellement géré en théorie. Certaines réponses montrent des points de contrôle à renforcer.";
}

if($niveau_theorique == "Élevé" || $niveau_theorique == "Elevé" || $niveau_theorique == "Eleve"){
    $message_theorique = "Le processus est insuffisamment géré en théorie. Les réponses indiquent un niveau de risque important avant même l'analyse documentaire.";
}

/*
RECOMMANDATION
*/

function normaliserCleRapport($texte){
    $texte = (string)$texte;
    $texte = str_replace(
        ['Ã©', 'Ã¨', 'Ãª', 'Ã«', 'Ã‰', 'É', 'È', 'Ê', 'Ë', 'é', 'è', 'ê', 'ë'],
        ['e', 'e', 'e', 'e', 'e', 'e', 'e', 'e', 'e', 'e', 'e', 'e', 'e'],
        $texte
    );
    $texte = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte);
    $texte = strtolower($texte);
    $texte = preg_replace('/[^a-z0-9]+/', ' ', $texte);

    return trim(preg_replace('/\s+/', ' ', $texte));
}

$recommandation = "";

$id_risque = $risque_id;

if($id_risque <= 0){
    $stmt_risque = $conn->prepare(
        "
        SELECT id_risque
        FROM risque
        WHERE LOWER(nom) = LOWER(?)
        OR LOWER(REPLACE(REPLACE(REPLACE(nom, 'é', 'e'), 'è', 'e'), 'É', 'e')) = LOWER(?)
        "
    );
    $risque_normalise = str_replace(['é', 'è', 'É'], 'e', $risque);
    $stmt_risque->bind_param("ss", $risque, $risque_normalise);
    $stmt_risque->execute();
    $res_risque = $stmt_risque->get_result();

    if($res_risque && $res_risque->num_rows > 0){
        $row_risque = $res_risque->fetch_assoc();
        $id_risque = (int)$row_risque['id_risque'];
    }
}

if($id_risque <= 0){
    $res_risque_fallback = $conn->query("SELECT id_risque, nom FROM risque");
    $risque_normalise = normaliserCleRapport($risque);

    if($res_risque_fallback){
        while($row_risque_fallback = $res_risque_fallback->fetch_assoc()){
            if(normaliserCleRapport($row_risque_fallback['nom']) == $risque_normalise){
                $id_risque = (int)$row_risque_fallback['id_risque'];
                break;
            }
        }
    }

    if($id_risque <= 0 && str_contains($risque_normalise, 'paiement non autor')){
        $id_risque = 1;
    }
}

if($id_risque > 0){

    $stmt_rec = $conn->prepare(
        "
        SELECT texte
        FROM recommandations
        WHERE id_risque = ?
        AND niveau = ?
        "
    );
    $stmt_rec->bind_param("is", $id_risque, $niveau_final);
    $stmt_rec->execute();
    $res_rec = $stmt_rec->get_result();

    if($res_rec && $res_rec->num_rows > 0){

        $recommandation =
            $res_rec->fetch_assoc()['texte'];

    }else{

        $stmt_rec_default = $conn->prepare(
            "
            SELECT texte
            FROM recommandations
            WHERE id_risque = ?
            ORDER BY
                CASE
                    WHEN niveau = 'Moyen' THEN 1
                    WHEN niveau = 'Faible' THEN 2
                    WHEN niveau = 'Eleve' OR niveau = 'Elevé' THEN 3
                    ELSE 4
                END
            LIMIT 1
            "
        );
        $stmt_rec_default->bind_param("i", $id_risque);
        $stmt_rec_default->execute();
        $res_rec_default = $stmt_rec_default->get_result();

        if($res_rec_default && $res_rec_default->num_rows > 0){
            $recommandation =
                $res_rec_default->fetch_assoc()['texte'];
        }else{
            $recommandation =
                "Aucune recommandation disponible.";
        }
    }
}

if($recommandation === ""){
    $risque_normalise = normaliserCleRapport($risque);

    if(str_contains($risque_normalise, 'paiement non autor')){
        $res_rec_paiement = $conn->query(
            "SELECT texte FROM recommandations WHERE id_risque = 1 LIMIT 1"
        );

        if($res_rec_paiement && $res_rec_paiement->num_rows > 0){
            $recommandation = $res_rec_paiement->fetch_assoc()['texte'];
        }
    }

    if($recommandation === ""){
        $recommandation = "Aucune recommandation disponible.";
    }
}

/*
 ENREGISTREMENT HISTORIQUE
*/

$processus = $_SESSION['processus'] ?? '';
$utilisateur_id = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : null;
$utilisateur_nom = $_SESSION['user']['nom'] ?? 'Utilisateur inconnu';

$columns = [];
$column_types = [];
$columns_result = $conn->query("SHOW COLUMNS FROM historique");

if($columns_result){
    while($column = $columns_result->fetch_assoc()){
        $columns[] = $column['Field'];
        $column_types[$column['Field']] = $column['Type'];
    }
}

$missing_columns = [
    'utilisateur_id' => "ALTER TABLE historique ADD utilisateur_id INT NULL AFTER id_eval",
    'utilisateur_nom' => "ALTER TABLE historique ADD utilisateur_nom VARCHAR(150) NULL AFTER utilisateur_id",
    'score_theorique' => "ALTER TABLE historique ADD score_theorique DECIMAL(10,2) NULL AFTER probabilite_total",
    'niveau_theorique' => "ALTER TABLE historique ADD niveau_theorique VARCHAR(20) NULL AFTER score_theorique",
    'score_ocr' => "ALTER TABLE historique ADD score_ocr DECIMAL(10,2) NULL AFTER niveau_theorique",
    'rapport_detail' => "ALTER TABLE historique ADD rapport_detail TEXT NULL AFTER recommandation"
];

foreach($missing_columns as $column => $sql){
    if(!in_array($column, $columns)){
        $conn->query($sql);
    }
}

if(isset($column_types['score']) && strpos($column_types['score'], 'decimal') === false){
    $conn->query("ALTER TABLE historique MODIFY score DECIMAL(10,2) NULL");
}

if(empty($_SESSION['rapport']['historique_id'])){

    $stmt_insert = $conn->prepare(
        "
        INSERT INTO historique
        (
            utilisateur_id,
            utilisateur_nom,
            processus,
            risque,
            impact_total,
            probabilite_total,
            score_theorique,
            niveau_theorique,
            score_ocr,
            score,
            niveau,
            recommandation,
            rapport_detail
        )
        VALUES
        (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        "
    );

    $stmt_insert->bind_param(
        "isssiidsddsss",
        $utilisateur_id,
        $utilisateur_nom,
        $processus,
        $risque,
        $impact_total,
        $probabilite_total,
        $score_theorique,
        $niveau_theorique,
        $score_ocr,
        $score_final,
        $niveau_final,
        $recommandation,
        $rapport_detail
    );

    $stmt_insert->execute();

    $_SESSION['rapport']['historique_id'] = $conn->insert_id;
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>

<meta charset="UTF-8">

<title>Rapport d'évaluation</title>

<style>

body{
    font-family: 'Segoe UI', sans-serif;
    margin:0;
    padding:0;
    background: linear-gradient(135deg, rgb(170, 186, 238), #ffffff);
  
}

.container{
    width:1100px;
    margin:30px auto;
}

.card{
    background:white;
    padding:35px;
    border-radius:12px;
    box-shadow:0 5px 10px rgba(0,0,0,0.08);
    margin-bottom:25px;
}

h1{
    margin-top:0;
    color:#1e3a8a;
}

h2{
    color:#007BFF;
    margin-top:0;
}

h3{
    color:#444;
}

.risque{
    font-size:24px;
    color:#dc3545;
    margin-bottom:25px;
}

.grid{
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:20px;
}

.box{
    background:#f8f9fa;
    padding:20px;
    border-radius:10px;
    text-align:center;
}

.box span{
    display:block;
    color:#666;
    margin-bottom:10px;
}

.box strong{
    font-size:28px;
    color:#007BFF;
}

.badge{
    display:inline-block;
    padding:12px 20px;
    border-radius:30px;
    color:white;
    font-weight:bold;
    margin-top:20px;
}

.faible{
    background:#28a745;
}

.moyen{
    background:#ffc107;
    color:#222;
}

.eleve{
    background:#dc3545;
}

.detail{
    margin-top:20px;
    line-height:1.7;
}

.recommandation{
    background:#eef7ff;
    border-left:5px solid #007BFF;
    padding:20px;
    border-radius:8px;
    line-height:1.7;
}

.btns{
    margin-top:30px;
    display:flex;
    flex-wrap:wrap;
    gap:10px;
    align-items:center;
}

if($recommandation === ""){
    $recommandation = "Aucune recommandation disponible.";
}

.btn{
    appearance:none;
    border:0;
    cursor:pointer;
    font:700 13px/1 'Segoe UI', sans-serif;
    text-decoration:none;
    padding:7px 12px 7px 8px;
    border-radius:10px;
    color:white;
    display:inline-flex;
    align-items:center;
    gap:9px;
    min-height:42px;
    letter-spacing:.01em;
    box-shadow:0 10px 22px rgba(15,23,42,.14), inset 0 1px 0 rgba(255,255,255,.24);
    transition:transform .18s ease, box-shadow .18s ease, filter .18s ease;
}

.btn-icon{
    width:28px;
    height:28px;
    flex:0 0 28px;
    padding:6px;
    border-radius:8px;
    background:rgba(255,255,255,.18);
    box-shadow:inset 0 0 0 1px rgba(255,255,255,.22);
    stroke-linecap:round;
    stroke-linejoin:round;
}

.btn:hover{
    transform:translateY(-1px);
    filter:saturate(1.08);
    box-shadow:0 14px 28px rgba(15,23,42,.18), inset 0 1px 0 rgba(255,255,255,.3);
}

.btn:active{
    transform:translateY(0);
    box-shadow:0 7px 16px rgba(15,23,42,.14), inset 0 1px 0 rgba(255,255,255,.18);
}

.btn:focus-visible{
    outline:3px solid rgba(37,99,235,.28);
    outline-offset:3px;
}

.pdf{
    background:linear-gradient(135deg,#b91c1c,#ef4444);
}

.retour{
    background:linear-gradient(135deg,#334155,#64748b);
}

.footer{
    text-align:center;
    color:#666;
    margin-top:20px;
}

</style>

</head>

<body>

<div class="container">

<!-- HEADER -->

<div class="card">

    <h1>Rapport d’évaluation du risque</h1>

    <div class="risque">
        <?php echo ucfirst($risque); ?>
    </div>

</div>

<?php if($mode_evaluation !== 'documents'): ?>
<!-- QUESTIONNAIRE -->

<div class="card">

    <h2>Résultat du questionnaire théorique</h2>

    <div class="grid">

        <div class="box">
            <span>Impact</span>
            <strong>
                <?php echo $impact_total; ?>
            </strong>
        </div>

        <div class="box">
            <span>Probabilité</span>
            <strong>
                <?php echo $probabilite_total; ?>
            </strong>
        </div>

        <div class="box">
            <span>Score théorique</span>
            <strong>
                <?php echo round($score_theorique,2); ?>
            </strong>
        </div>

    </div>

    <?php

    $classeTheo = "faible";

    if($niveau_theorique == "Moyen"){
        $classeTheo = "moyen";
    }

    if($niveau_theorique == "Élevé" || $niveau_theorique == "Elevé"){
        $classeTheo = "eleve";
    }

    ?>

    <div class="badge <?php echo $classeTheo; ?>">
        Niveau théorique :
        <?php echo afficherNiveauTexte($niveau_theorique); ?>
    </div>

    <div class="recommandation" style="margin-top:20px;">
        <?php echo htmlspecialchars($message_theorique); ?>
    </div>

</div>
<?php endif; ?>

<?php if($mode_evaluation !== 'processus'): ?>
<!-- ANALYSE DOCUMENTAIRE -->

<div class="card">

    <h2>Analyse documentaire intelligente</h2>

    <div class="grid">

        <div class="box">
            <span>Indicateur documentaire</span>

            <strong>
                <?php echo round($score_ocr,2); ?>%
            </strong>
        </div>

        <div class="box">
            <span>Score retenu</span>

            <strong>
                <?php echo round($score_final,2); ?>/100
            </strong>
        </div>

        <div class="box">

            <span>Niveau documentaire</span>

            <?php

            $classeFinal = "faible";

            if($niveau_final == "Moyen"){
                $classeFinal = "moyen";
            }

            if($niveau_final == "Elevé"){
                $classeFinal = "élevé";
            }

            if($niveau_final == "Elevé"){
                $classeFinal = "élevé";
            }

          ?>

            <strong class="<?php echo $classeFinal; ?>" style="display:inline-block;color:white;border-radius:30px;padding:10px 16px;font-size:16px;">
                <?php echo htmlspecialchars(afficherNiveauTexte($niveau_documentaire ?: $niveau_final)); ?>
            </strong>


        </div>

    </div>

</div>

<!-- DETAILS ANALYSE DOCUMENTAIRE -->

<div class="card">

    <h2>Détails de l'analyse documentaire</h2>

    <div class="detail">

        <?php echo $rapport_detail; ?>

    </div>

</div>
<?php endif; ?>

<!-- RECOMMANDATIONS -->

<div class="card">

    <h2>Recommandations</h2>

    <div class="recommandation">

        <?php echo $recommandation; ?>

    </div>

</div>

<!-- ACTIONS -->

<div class="card">

    <h2>Actions</h2>

    <div class="btns">

        <form method="post" action="Telecharger.php">

            <input
                type="hidden"
                name="risque"
                value="<?php echo htmlspecialchars($risque); ?>"
            >

            <input
                type="hidden"
                name="impact"
                value="<?php echo $impact_total; ?>"
            >

            <input
                type="hidden"
                name="probabilite"
                value="<?php echo $probabilite_total; ?>"
            >

            <input
                type="hidden"
                name="score_theorique"
                value="<?php echo $score_theorique; ?>"
            >

            <input
                type="hidden"
                name="score_ocr"
                value="<?php echo $score_ocr; ?>"
            >

            <input
                type="hidden"
                name="score_final"
                value="<?php echo $score_final; ?>"
            >

            <input
                type="hidden"
                name="niveau"
                value="<?php echo $niveau_final; ?>"
            >

            <input
                type="hidden"
                name="rapport_detail"
                value="<?php echo htmlspecialchars($rapport_detail); ?>"
            >

            <input
                type="hidden"
                name="recommandation"
                value="<?php echo htmlspecialchars($recommandation); ?>"
            >

            <button class="btn pdf">
                <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M7 3h7l4 4v14H7z"/><path d="M14 3v5h5"/><path d="M10 13h4"/><path d="M12 11v6"/><path d="m9.5 14.8 2.5 2.5 2.5-2.5"/></svg>
                Télécharger PDF
            </button>

        </form>

        <a href="evaluation.php" class="btn retour">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M15 6 9 12l6 6"/><path d="M10 12h10"/><path d="M4 5v14"/></svg>
            Nouvelle évaluation
        </a>
        <a href="index.php" class="btn retour">
            <svg class="btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M21 3v18"/></svg>
            Quitter
        </a>
    </div>

</div>

<div class="footer">

    Système d’évaluation des risques financiers

</div>

</div>

</body>
</html>

<?php
$conn->close();
?>

