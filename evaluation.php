<?php
require_once "auth.php";

requireRole([
    'Controleur',
]);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Type d'évaluation</title>
    <link rel="stylesheet" href="Style/StyleProcessus.css">
    <script>
        function validerFormulaire() {
            const radios = document.getElementsByName("mode");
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
        <h2>Choisissez le type d'évaluation</h2>

        <form method="get" action="processus.php" onsubmit="return validerFormulaire()">
            <div class="option">
                <input type="radio" name="mode" value="complete">
                <label>Évaluation complète</label>
            </div>

            <div class="option">
                <input type="radio" name="mode" value="processus">
                <label>Évaluation du processus</label>
            </div>

            <div class="option">
                <input type="radio" name="mode" value="documents">
                <label>Évaluation des documents</label>
            </div>

            <p id="messageErreur" class="error">Veuillez choisir un type d'évaluation avant de continuer.</p>

            <div class="actions">
                <a href="index.php" class="btn-retour">Retour</a>
                <button type="submit">Continuer</button>
            </div>
        </form>
    </div>
</body>
</html>
