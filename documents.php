<?php
require_once "auth.php";

requireRole([
    'Controleur',
]);

include("config/ma_base.php");

$id_risque = isset($_POST['risque']) ? (int)$_POST['risque'] : (isset($_GET['risque']) ? (int)$_GET['risque'] : null);

if(!$id_risque){
    die("<h3 style='color:red;text-align:center;'>Aucun risque selectionne</h3>");
}

$stmt = $conn->prepare("SELECT nom FROM risque WHERE id_risque = ?");
$stmt->bind_param("i", $id_risque);
$stmt->execute();
$result = $stmt->get_result();

if(!$result || $result->num_rows === 0){
    die("<h3 style='color:red;text-align:center;'>Risque introuvable</h3>");
}

$row = $result->fetch_assoc();
$risque = $row['nom'];
$risque_lower = strtolower(trim($risque ?? ''));
$processus = $_POST['processus'] ?? $_GET['processus'] ?? '';
$responses = $_POST['reponses'] ?? [];
$restoreStep = max(0, count($responses) - 1);
$mode_evaluation = $_POST['mode_evaluation'] ?? ($_GET['mode_evaluation'] ?? ($_SESSION['mode_evaluation'] ?? 'complete'));

if(!in_array($mode_evaluation, ['complete', 'processus', 'documents'])){
    $mode_evaluation = 'complete';
}

$_SESSION['mode_evaluation'] = $mode_evaluation;

$documents = [];

switch($risque_lower){
    case "retard d'encaissement client":
        $documents = [
            ['name' => 'facture', 'label' => 'Facture'],
            ['name' => 'paiement', 'label' => 'Preuve de paiement'],
        ];
        break;

    case "paiement non autorisé":
    case "paiement non autorisÃ©":
        $documents = [
            ['name' => 'demande', 'label' => 'Demande de paiement'],
            ['name' => 'ordre', 'label' => 'Ordre de paiement'],
            ['name' => 'paiement', 'label' => 'Preuve de paiement'],
        ];
        break;

    case "erreur de saisie des paiements":
        $documents = [
            ['name' => 'facture', 'label' => 'Facture'],
            ['name' => 'compta', 'label' => 'Enregistrement comptable'],
        ];
        break;

    case "fraude interne sur les paiements":
        $documents = [
            ['name' => 'demande', 'label' => 'Demande de paiement'],
            ['name' => 'ordre', 'label' => 'Ordre de paiement'],
            ['name' => 'justificatif', 'label' => 'Justificatif'],
        ];
        break;

    case "manque de suivi des flux de trésorerie":
    case "manque de suivi des flux de trÃ©sorerie":
        $documents = [
            ['name' => 'suivi', 'label' => 'Tableau de tresorerie'],
            ['name' => 'caisse', 'label' => 'Journal de caisse'],
            ['name' => 'banque', 'label' => 'Releve bancaire'],
        ];
        break;

    case "solde budgétaire insuffisant":
    case "solde budgÃ©taire insuffisant":
        $documents = [
            ['name' => 'budget', 'label' => 'Budget previsionnel'],
            ['name' => 'resultat', 'label' => 'Compte de resultat'],
        ];
        break;

    case "dépassement de budget":
    case "dÃ©passement de budget":
        $documents = [
            ['name' => 'budget', 'label' => 'Budget'],
            ['name' => 'depenses', 'label' => 'Depenses'],
        ];
        break;

    case "prévisions budgétaires incorrectes":
    case "prÃ©visions budgÃ©taires incorrectes":
        $documents = [
            ['name' => 'prevision', 'label' => 'Previsions budgetaires'],
            ['name' => 'reel', 'label' => 'Resultats reels'],
        ];
        break;

    case "mauvaise allocation des ressources":
        $documents = [
            ['name' => 'plan', 'label' => 'Plan budgetaire'],
            ['name' => 'depenses', 'label' => 'Depenses'],
        ];
        break;

    case "absence de suivi des dépenses":
    case "absence de suivi des dÃ©penses":
        $documents = [
            ['name' => 'depenses', 'label' => 'Depenses', 'hint' => 'Fichier Excel recommande'],
            ['name' => 'justificatifs', 'label' => 'Justificatifs', 'multiple' => true],
        ];
        break;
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
    <title>Documents a fournir</title>
    <link rel="stylesheet" href="Style/StyleDocuments.css">
</head>

<body>
    <main class="documents-page">
        <section class="documents-card">
            <header class="documents-header">
                <p class="eyebrow">Analyse documentaire</p>
                <h1>Documents requis</h1>
                <p>
                    Risque :
                    <strong><?php echo e($risque); ?></strong>
                </p>
            </header>

            <?php if(count($documents) === 0): ?>
                <div class="alert">
                    Aucun document configure pour ce risque.
                </div>
            <?php else: ?>
                <form method="post" action="analyse_ocr.php" enctype="multipart/form-data">
                    <?php if(count($responses) > 0): ?>
                        <?php foreach($responses as $id => $valeur): ?>
                            <input
                                type="hidden"
                                name="reponses[<?php echo (int)$id; ?>]"
                                value="<?php echo e($valeur); ?>"
                            >
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <input type="hidden" name="risque" value="<?php echo (int)$id_risque; ?>">
                    <input type="hidden" name="processus" value="<?php echo e($processus); ?>">
                    <input type="hidden" name="restore_step" value="<?php echo (int)$restoreStep; ?>">
                    <input type="hidden" name="mode_evaluation" value="<?php echo e($mode_evaluation); ?>">
                    <input type="hidden" name="mode" value="<?php echo e($mode_evaluation); ?>">

                    <div class="upload-grid">
                        <?php foreach($documents as $document): ?>
                            <?php
                                $multiple = !empty($document['multiple']);
                                $name = $multiple ? $document['name'] . "[]" : $document['name'];
                            ?>
                            <label class="file-box">
                                <span><?php echo e($document['label']); ?></span>
                                <?php if(!empty($document['hint'])): ?>
                                    <small><?php echo e($document['hint']); ?></small>
                                <?php else: ?>
                                    <small>PDF, image ou fichier compatible</small>
                                <?php endif; ?>

                                <input
                                    type="file"
                                    name="<?php echo e($name); ?>"
                                    <?php echo $multiple ? 'multiple' : ''; ?>
                                    onchange="previewFile(this)"
                                >

                                <div class="file-state">
                                    <strong>Choisir un fichier</strong>
                                    <em>Aucun fichier selectionne</em>
                                </div>

                                <div class="preview"></div>
                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div class="actions">
                        <?php if($mode_evaluation === 'documents'): ?>
                            <button
                                type="submit"
                                class="btn secondary"
                                formaction="risque.php"
                                formmethod="get"
                                formnovalidate
                            >
                                Retour
                            </button>
                        <?php else: ?>
                            <button
                                type="submit"
                                class="btn secondary"
                                formaction="questionnaire.php"
                                formmethod="post"
                                formnovalidate
                            >
                                Retour
                            </button>
                        <?php endif; ?>

                        <button type="submit" class="btn primary">
                            Analyser les documents
                        </button>
                    </div>
                </form>
            <?php endif; ?>
        </section>
    </main>

    <script>
        function previewFile(input){
            const files = Array.from(input.files || []);
            const box = input.closest('.file-box');
            const state = box.querySelector('.file-state em');
            const preview = box.querySelector('.preview');

            preview.innerHTML = "";

            if(files.length === 0){
                state.textContent = "Aucun fichier selectionne";
                return;
            }

            state.textContent = files.length === 1 ? files[0].name : files.length + " fichiers selectionnes";

            const file = files[0];
            const reader = new FileReader();

            reader.onload = function(e){
                if(file.type.includes("image")){
                    preview.innerHTML = `<img src="${e.target.result}" alt="Apercu du fichier">`;
                }else if(file.type === "application/pdf"){
                    preview.innerHTML = `<iframe src="${e.target.result}" title="Apercu PDF"></iframe>`;
                }else{
                    preview.innerHTML = `<div class="preview-file">${file.name}</div>`;
                }
            };

            reader.readAsDataURL(file);
        }
    </script>
</body>

</html>

<?php $conn->close(); ?>
