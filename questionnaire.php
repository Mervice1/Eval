<?php
session_start();
include("config/ma_base.php");
require_once "auth.php";

requireRole([
    'Controleur',

]);

$initialQuestion = max(0, (int)($_POST['restore_step'] ?? 0));
$savedResponses = $_POST['reponses'] ?? [];
$mode_evaluation = $_POST['mode_evaluation'] ?? ($_SESSION['mode_evaluation'] ?? 'complete');

if(!in_array($mode_evaluation, ['complete', 'processus', 'documents'])){
    $mode_evaluation = 'complete';
}

$_SESSION['mode_evaluation'] = $mode_evaluation;

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
<meta charset="UTF-8">
<title>Questionnaire</title>

<link rel="stylesheet" href="style/StyleQuestionnaire.css">

<script>

let currentQuestion = <?php echo $initialQuestion; ?>;

const processus = "<?php echo htmlspecialchars($_POST['processus'] ?? '', ENT_QUOTES); ?>";
const modeEvaluation = "<?php echo htmlspecialchars($mode_evaluation, ENT_QUOTES); ?>";

/*
|--------------------------------------------------------------------------
| AFFICHER QUESTION
|--------------------------------------------------------------------------
*/

function showQuestion(index){

    const questions = document.getElementsByClassName("question");

    for(let i = 0; i < questions.length; i++){
        questions[i].style.display = "none";
    }

    if(index < questions.length){

        questions[index].style.display = "block";

        const actions = questions[index].querySelector(".actions");

        if(index === questions.length - 1){
            const labelFinal = modeEvaluation === "processus"
                ? "Voir le rapport"
                : "Continuer vers l'analyse";

            actions.innerHTML = `
                <button type="button" class="btn back" onclick="prevQuestion()">
                    Retour
                </button>

                <button type="submit" class="btn next">
                    ${labelFinal}
                </button>
            `;

        }else{

            actions.innerHTML = `
                <button type="button" class="btn back" onclick="prevQuestion()">
                    Retour
                </button>

                <button type="button" class="btn next" onclick="nextQuestion()">
                    Suivant
                </button>
            `;
        }
    }
}

/*
|--------------------------------------------------------------------------
| QUESTION SUIVANTE
|--------------------------------------------------------------------------
*/

function nextQuestion(){

    const questions = document.getElementsByClassName("question");

    const current = questions[currentQuestion];

    const radios = current.querySelectorAll("input[type='radio']");

    let choisi = false;

    radios.forEach(r => {

        if(r.checked){
            choisi = true;
        }
    });

    if(!choisi){

        current.querySelector(".error").style.display = "block";
        return;
    }

    current.querySelector(".error").style.display = "none";

    currentQuestion++;

    showQuestion(currentQuestion);
}

/*
|--------------------------------------------------------------------------
| QUESTION PRÉCÉDENTE
|--------------------------------------------------------------------------
*/

function prevQuestion(){

    if(currentQuestion === 0){

        window.location.href =
            "risque.php?processus=" +
            encodeURIComponent(processus);

    }else{

        currentQuestion--;

        showQuestion(currentQuestion);
    }
}

/*
|--------------------------------------------------------------------------
| CHARGEMENT
|--------------------------------------------------------------------------
*/

window.onload = () => showQuestion(currentQuestion);

</script>


</head>

<body>

<?php include("nav.php"); ?>

<div class="container">

<?php

/*
|--------------------------------------------------------------------------
| RISQUE
|--------------------------------------------------------------------------
*/

if(isset($_POST['risque'])){

    $id_risque = (int)$_POST['risque'];

    $processus = $_POST['processus'] ?? '';

    /*
    |--------------------------------------------------------------------------
    | NOM RISQUE
    |--------------------------------------------------------------------------
    */

    $stmt_risque = $conn->prepare(
        "SELECT nom
         FROM risque
         WHERE id_risque = ?"
    );
    $stmt_risque->bind_param("i", $id_risque);
    $stmt_risque->execute();
    $result_risque = $stmt_risque->get_result();

    if(!$result_risque || $result_risque->num_rows == 0){

        echo "<p class='error'>Risque introuvable</p>";
        exit;
    }

    $row_risque = $result_risque->fetch_assoc();

    $nom_risque = $row_risque['nom'];

    /*
    |--------------------------------------------------------------------------
    | TITRE
    |--------------------------------------------------------------------------
    */

    echo "<h2>Questionnaire d’évaluation</h2>";

    echo "<p class='titre'>".e($nom_risque)."</p>";

    /*
    |--------------------------------------------------------------------------
    | FORMULAIRE
    |--------------------------------------------------------------------------
    */

    $action_questionnaire = ($mode_evaluation === 'processus')
        ? 'analyse_theorique.php'
        : 'documents.php';

    echo "
    <form
        method='post'
        action='".$action_questionnaire."'
    >
    ";

    /*
    |--------------------------------------------------------------------------
    | HIDDEN
    |--------------------------------------------------------------------------
    */

    echo "
    <input
        type='hidden'
        name='processus'
        value='".e($processus)."'
    >
    ";

    echo "
    <input
        type='hidden'
        name='risque'
        value='".$id_risque."'
    >
    ";

    echo "
    <input
        type='hidden'
        name='mode_evaluation'
        value='".e($mode_evaluation)."'
    >
    ";

    /*
    |--------------------------------------------------------------------------
    | QUESTIONS
    |--------------------------------------------------------------------------
    */

    $stmt_q = $conn->prepare(
        "SELECT
            id_question,
            text,
            type,
            poids
         FROM questions
         WHERE id_risque = ?"
    );
    $stmt_q->bind_param("i", $id_risque);
    $stmt_q->execute();
    $result_q = $stmt_q->get_result();


    if($result_q && $result_q->num_rows > 0){

        while($q = $result_q->fetch_assoc()){

            $id_question = (int)$q['id_question'];

            $texte = e($q['text']);

            $type = e(ucfirst($q['type']));

            $poids = e($q['poids']);

            echo "

            <div class='question'>

                <div class='progress'>
                    <div class='progress-bar'></div>
                </div>

                <p class='question-text'>
                    $texte
                </p>

                <!-- <p>
                    <b>Type :</b> $type
                    |
                    <b>Poids :</b> $poids
                </p>
                 -->

                <label class='choix'>

                    <input
                        type='radio'
                        name='reponses[$id_question]'
                        value='1'
                        ".((isset($savedResponses[$id_question]) && (string)$savedResponses[$id_question] === '1') ? 'checked' : '')."
                    >

                    Oui

                </label>

                <label class='choix'>

                    <input
                        type='radio'
                        name='reponses[$id_question]'
                        value='0'
                        ".((isset($savedResponses[$id_question]) && (string)$savedResponses[$id_question] === '0') ? 'checked' : '')."
                    >

                    Non

                </label>

                <p class='error'>
                    Veuillez répondre avant de continuer.
                </p>

                <div class='actions'></div>

            </div>
            ";
        }

    }else{

        echo "
        <p class='error'>
            Aucune question trouvée pour ce risque.
        </p>
        ";
    }

    /*
    |--------------------------------------------------------------------------
    | FIN FORMULAIRE
    |--------------------------------------------------------------------------
    */

    echo "</form>";

}else{

    echo "
    <p class='error'>
        Aucun risque sélectionné.
    </p>
    ";
}

$conn->close();

?>

</div>

<script>

/*
|--------------------------------------------------------------------------
| BARRE PROGRESSION
|--------------------------------------------------------------------------
*/

function updateProgress(){

    const questions =
        document.getElementsByClassName("question");

    const bars =
        document.getElementsByClassName("progress-bar");

    const progress =
        ((currentQuestion + 1) / questions.length) * 100;

    for(let i = 0; i < bars.length; i++){

        bars[i].style.width = progress + "%";
    }
}

const originalShowQuestion = showQuestion;

showQuestion = function(index){

    originalShowQuestion(index);

    updateProgress();
};

</script>

</body>
</html>
