<?php include("config/ma_base.php"); 
require_once "auth.php";

requireRole([
    'Controleur',
    
]);?>
<?php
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
        <h2>Choisissez un processus </h2>
        <form method="get" action="risque.php" onsubmit="return validerFormulaire()">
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
            echo "<a href='index.php' class='btn-retour'><svg class='action-icon' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' aria-hidden='true'><path d='m12 19-7-7 7-7'/><path d='M19 12H5'/></svg>Retour</a>";
            echo "<button type='submit'><svg class='action-icon' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' aria-hidden='true'><path d='M5 12h14'/><path d='m12 5 7 7-7 7'/></svg>Afficher les risques</button>";
            echo "</div>";
            ?>
        </form>
    </div>
</body>
</html>

<?php
$conn->close();
?>
