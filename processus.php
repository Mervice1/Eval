<?php include("config/ma_base.php"); 
require_once "auth.php";

requireRole([
    'Controleur',
    
]);?>
<?php
$mode_evaluation = $_GET['mode'] ?? ($_SESSION['mode_evaluation'] ?? 'complete');

if(!in_array($mode_evaluation, ['complete', 'processus', 'documents'])){
    $mode_evaluation = 'complete';
}

$_SESSION['mode_evaluation'] = $mode_evaluation;

$sql_processus = "SELECT DISTINCT processus FROM risque";
$result_processus = $conn->query($sql_processus);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Choix du processus</title>
    <link rel="stylesheet" href="Style/StyleProcessus.css">
    <script>
        function validerFormulaire() {
            const radios = document.getElementsByName("processus");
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

    <div class="card">
        <h2>Choisissez un processus</h2>
        <form method="get" action="risque.php" onsubmit="return validerFormulaire()">
            <input type="hidden" name="mode" value="<?php echo htmlspecialchars($mode_evaluation, ENT_QUOTES, 'UTF-8'); ?>">
            <?php
            if ($result_processus->num_rows > 0) {
                while($row = $result_processus->fetch_assoc()) {
                    $processus = htmlspecialchars($row['processus'], ENT_QUOTES, 'UTF-8');
                    echo "<div class='option'>
                            <input type='radio' name='processus' value='".$processus."'> 
                            <label>".$processus."</label>
                          </div>";
                }
            } else {
                echo "<p style='color:red;'>Aucun processus trouvé.</p>";
            }
            ?>
            <p id="messageErreur" class="error">Veuillez choisir un processus avant de continuer.</p>
            <?php
            echo "<div class='actions'>";
            echo "<a href='evaluation.php' class='btn-retour'>Retour</a>";
            echo "<button type='submit'>Afficher les risques</button>";
            echo "</div>";
            ?>
        </form>
    </div>
</body>
</html>

<?php
$conn->close();
?>
