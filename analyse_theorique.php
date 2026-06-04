<?php
require_once "auth.php";

requireRole([
    'Controleur',
]);

if(session_status() === PHP_SESSION_NONE){
    session_start();
}

include("config/ma_base.php");

$risque_id = isset($_POST['risque']) ? (int)$_POST['risque'] : 0;

if($risque_id <= 0){
    die("Risque introuvable");
}

$stmt = $conn->prepare("SELECT nom FROM risque WHERE id_risque = ? LIMIT 1");
$stmt->bind_param("i", $risque_id);
$stmt->execute();
$res = $stmt->get_result();

if(!$res || $res->num_rows === 0){
    die("Risque introuvable");
}

$risque = strtolower(trim($res->fetch_assoc()['nom']));

$impact_total = 1;
$probabilite_total = 1;

if(isset($_POST['reponses'])){
    $stmt_q = $conn->prepare("SELECT type, poids FROM questions WHERE id_question = ?");

    foreach($_POST['reponses'] as $id_question => $valeur){
        $id_question = (int)$id_question;
        $valeur = (int)$valeur;

        $stmt_q->bind_param("i", $id_question);
        $stmt_q->execute();
        $res_q = $stmt_q->get_result();

        if($res_q && $res_q->num_rows > 0){
            $q = $res_q->fetch_assoc();

            if(strtolower($q['type']) == "impact"){
                $impact_total += ($valeur * $q['poids']);
            }

            if(strtolower($q['type']) == "probabilite"){
                $probabilite_total += ($valeur * $q['poids']);
            }
        }
    }
}

$score_theorique = $impact_total * $probabilite_total;

if($score_theorique <= 50){
    $niveau_theorique = "Faible";
}
elseif($score_theorique <= 80){
    $niveau_theorique = "Moyen";
}
else{
    $niveau_theorique = "Élevé";
}

$rapport_detail = "
<h3>Évaluation du processus</h3>
<p>Cette évaluation repose uniquement sur les réponses du questionnaire théorique.</p>
";

$_SESSION['rapport'] = [
    'risque_id' => $risque_id,
    'risque' => $risque,
    'impact_total' => $impact_total,
    'probabilite_total' => $probabilite_total,
    'score_theorique' => $score_theorique,
    'niveau_theorique' => $niveau_theorique,
    'score_ocr' => 0,
    'rapport_detail' => $rapport_detail,
    'cause_identifiee' => '',
    'niveau_documentaire' => '',
    'anomalies_risque' => [],
    'score_final' => $score_theorique,
    'niveau_final' => $niveau_theorique,
    'mode_evaluation' => 'processus'
];

header("Location: rapport.php");
exit;
?>
