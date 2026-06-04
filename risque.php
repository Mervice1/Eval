<?php include("config/ma_base.php");
require_once "auth.php";
 ?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Choix du risque</title>
    <link rel="stylesheet" href="Style/Style.css">

    <script>
        function validerFormulaire() {
            const radios = document.getElementsByName("risque");
            let choisi = false;

            for (let i = 0; i < radios.length; i++) {
                if (radios[i].checked) {
                    choisi = true;
                    break;
                }
            }

            if (!choisi) {
                document.getElementById("messageErreur").style.display = "block";
                return false;
            }
            return true;
        }
    </script>
</head>

<body>
<?php include("nav.php"); ?>

<div class="container">

<?php
if (isset($_GET['processus']) && !empty($_GET['processus'])) {

    $processus_choisi = $_GET['processus'];
    $mode_evaluation = $_GET['mode'] ?? ($_SESSION['mode_evaluation'] ?? 'complete');

    if(!in_array($mode_evaluation, ['complete', 'processus', 'documents'])){
        $mode_evaluation = 'complete';
    }

    $_SESSION['mode_evaluation'] = $mode_evaluation;
    $action = ($mode_evaluation === 'documents') ? 'documents.php' : 'questionnaire.php';

    echo "<h2>Choisissez un risque</h2>";
    echo "<p class='processus'>Processus : <strong>".htmlspecialchars($processus_choisi, ENT_QUOTES, 'UTF-8')."</strong></p>";

    //  Requête préparée
    $stmt = $conn->prepare("SELECT id_risque, nom FROM risque WHERE processus = ?");
    $stmt->bind_param("s", $processus_choisi);
    $stmt->execute();
    $result = $stmt->get_result();

    echo "<form method='post' action='".$action."' onsubmit='return validerFormulaire()'>";
    echo "<input type='hidden' name='processus' value='".htmlspecialchars($processus_choisi, ENT_QUOTES, 'UTF-8')."'>";
    echo "<input type='hidden' name='mode_evaluation' value='".htmlspecialchars($mode_evaluation, ENT_QUOTES, 'UTF-8')."'>";

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            echo "<label class='risque'>
                    <input type='radio' name='risque' value='".(int)$row['id_risque']."'>
                    <span>".htmlspecialchars($row['nom'], ENT_QUOTES, 'UTF-8')."</span>
                  </label>";
        }
    } else {
        echo "<p class='error'>Aucun risque trouvé pour ce processus.</p>";
    }

    echo "<p id='messageErreur' class='error'>Veuillez choisir un risque.</p>";

   
    echo "<div class='actions'>";
    echo "<a href='processus.php?mode=".urlencode($mode_evaluation)."' class='btn-retour'>Retour</a>";
    echo "<button type='submit'>Évaluer</button>";
    echo "</div>";

    echo "</form>";

    $stmt->close();

} else {
    echo "<p class='error'>Aucun processus sélectionné. <a href='processus.php'>Retour</a></p>";
}
?>

</div>
</body>
</html>

<?php $conn->close(); ?>
