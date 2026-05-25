<?php
require_once "auth.php";

requireRole([
    'Controleur',
    
]);

if(session_status() === PHP_SESSION_NONE){
    session_start();
}

include("config/ma_base.php");
include("fonctions_ocr.php");

require __DIR__ . '/vendor/autoload.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

// INITIALISATION


$rapport_detail = "";
$causes = [];

$score = 0;
$max = 1;
$score_ocr = 100;

$impact_total = 1;
$probabilite_total = 1;

$risque_id = (int)$_POST['risque'];
//NOM RISQUE


$stmt = $conn->prepare("SELECT nom FROM risque WHERE id_risque = ?");
$stmt->bind_param("i", $risque_id);
$stmt->execute();
$res = $stmt->get_result();

if(!$res || $res->num_rows == 0){
    die("Risque introuvable");
}

$row = $res->fetch_assoc();
$risque = strtolower(trim($row['nom']));
$risque_key = normaliserRisqueAnalyse($risque);

function normaliserRisqueAnalyse($texte){
    $texte = trim((string)$texte);

    $texte = str_replace(
        [
            'Ã©', 'Ã¨', 'Ãª', 'Ã«',
            'Ã‰', 'Ãˆ', 'ÃŠ', 'Ã‹',
            'Ã´', 'Ã¶', 'Ã»', 'Ã¼',
            'Ã§',
            'ÃƒÂ©', 'ÃƒÂ¨', 'ÃƒÂª', 'ÃƒÂ«',
            'ÃƒÂ´', 'ÃƒÂ¶', 'ÃƒÂ»', 'ÃƒÂ¼',
            'ÃƒÂ§'
        ],
        [
            'e', 'e', 'e', 'e',
            'e', 'e', 'e', 'e',
            'o', 'o', 'u', 'u',
            'c',
            'e', 'e', 'e', 'e',
            'o', 'o', 'u', 'u',
            'c'
        ],
        $texte
    );

    $texte = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texte);
    $texte = strtolower($texte);
    $texte = preg_replace('/[^a-z0-9]+/', ' ', $texte);
    $texte = trim(preg_replace('/\s+/', ' ', $texte));

    if(
        str_contains($texte, 'paiement non') &&
        (
            str_contains($texte, 'autorise') ||
            str_contains($texte, 'autoris') ||
            str_contains($texte, 'autorisa')
        )
    ){
        return 'paiement non autorise';
    }

    return $texte;
}

// SCORE QUESTIONNAIRE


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
    $niveau_theorique = "Elevé";
}


// ANALYSE PAR RISQUE


switch($risque_key){

// 1 - RETARD D'ENCAISSEMENT CLIENT
case "retard d encaissement client":

    $f = analyserImage($_FILES['facture']);
    $p = analyserImage($_FILES['paiement']);

    $df = extraireDate($f);
    $dp = extraireDate($p);

    $societe_f = extraireSocieteCorps($f);
    $societe_p = extraireSocieteCorps($p);

    $numero_f = extraireNumero($f);
    $numero_p = extraireNumero($p);

    $score = 0;
    $max = 3;

    // DATES
    if($df && $dp){

        $df_time = strtotime(str_replace('/', '-', $df));
        $dp_time = strtotime(str_replace('/', '-', $dp));

        if($df_time && $dp_time){

            $diff = ($dp_time - $df_time) / 86400;

            if($diff < 0){

                $causes[] = "
                Incohérence de dates détectée.<br><br>

                Date facture : <b>$df</b><br>
                Date paiement : <b>$dp</b><br><br>

                La date de paiement est inférieure à la date de facture.<br><br>

                Causes possibles :
                <ul>
                    <li>erreur de saisie de date</li>
                    <li>document de paiement incorrect</li>
                    <li>incohérence documentaire</li>
                    <li>risque de fraude documentaire</li>
                </ul>
                ";

            }elseif($diff > 5){

                $causes[] = "
                Retard d'encaissement detecte.<br><br>

                Date facture : <b>$df</b><br>
                Date paiement : <b>$dp</b><br>
                Retard : <b>$diff jours</b><br><br>

                La date de paiement est superieure a la date de facture avec un delai superieur a 5 jours.<br><br>

                Causes possibles :
                <ul>
                    <li>retard client</li>
                    <li>mauvais suivi des creances</li>
                    <li>validation tardive du paiement</li>
                </ul>
                ";

            }else{

                $score++;

            }

            /* Ancienne logique de retard remplacee par le bloc superieur ci-dessus.

                $causes[] = "
                Retard d’encaissement détecté.<br><br>

                Date facture : <b>$df</b><br>
                Date paiement : <b>$dp</b><br>
                Retard : <b>$diff jours</b><br><br>

                Causes possibles :
                <ul>
                    <li>retard client</li>
                    <li>mauvais suivi des créances</li>
                    <li>validation tardive du paiement</li>
                </ul>
                ";
            */
        }
        
    }

    // SOCIETE
    if($societe_f && $societe_p){

        $similarite = calculSimilarite($societe_f, $societe_p);

        if($similarite >= 80){

            $score++;

        }else{

            $causes[] = "
            Incohérence société détectée.<br><br>

            Société facture : <b>$societe_f</b><br>
            Société paiement : <b>$societe_p</b><br><br>

            Causes possibles :
            <ul>
                <li>erreur documentaire</li>
                <li>mauvais bénéficiaire</li>
                <li>fraude documentaire</li>
            </ul>
            ";
        }
    }

    // REFERENCE
    if($numero_f && $numero_p){

        if(normaliserTexte($numero_f) == normaliserTexte($numero_p)){

            $score++;

        }else{

            $causes[] = "
            Références incohérentes détectées.<br><br>

            Référence facture : <b>$numero_f</b><br>
            Référence paiement : <b>$numero_p</b><br><br>

            Causes possibles :
            <ul>
                <li>erreur de saisie</li>
                <li>mauvais rapprochement</li>
                <li>incohérence documentaire</li>
            </ul>
            ";
        }
    }

break;

//2 - PAIEMENT NON AUTORISE
case "paiement non autorise":

    //OCR DOCUMENTS
    

    $d = analyserImage($_FILES['demande']);
    $o = analyserImage($_FILES['ordre']);
    $p = analyserImage($_FILES['paiement']);

    // BENEFICIAIRES
    

    $societe_d = extraireSocieteCorps($d);
    $societe_o = extraireSocieteCorps($o);
    $societe_p = extraireSocieteCorps($p);

    //EXTRACTION REFERENCES
    

    $num_d = extraireReference($d);
    $num_o = extraireReference($o);
    $num_p = extraireReference($p);

   //EXTRACTION MONTANTS
   

    $montant_d = extraireMontantFiable($d);
    $montant_o = extraireMontantFiable($o);
    $montant_p = extraireMontantFiable($p);

    // INITIALISATION SCORE
    

    $score = 0;
    $max = 4;

   // BENEFICIAIRE
    

    if($societe_d && $societe_o && $societe_p){

        $sim1 =
            calculSimilarite(
                $societe_d,
                $societe_o
            );

        $sim2 =
            calculSimilarite(
                $societe_d,
                $societe_p
            );

        if($sim1 >= 80 && $sim2 >= 80){

            $score++;

        }else{

            $score_ocr -= 25;

            $causes[] = "
            Incohérence des bénéficiaires détectée.<br><br>

            Demande paiement :
            <b>$societe_d</b><br>

            Ordre de paiement :
            <b>$societe_o</b><br>

            Paiement de facture :
            <b>$societe_p</b><br><br>

            

            Causes possibles :
            <ul>
                <li>paiement vers un mauvais bénéficiaire</li>
                <li>documents modifiés</li>
                <li>fraude interne</li>
                <li>substitution de fournisseur</li>
            </ul>

            ";
        }

    }else{

        $score_ocr -= 10;

        $causes[] = "
        Impossible d’extraire correctement
        les bénéficiaires des documents.

        ";
    }

    //REFERENCES
    

    if($num_d && $num_o && $num_p){

        $ref_facture_demande = normaliserReference($num_d);
        $ref_ordre = normaliserReference($num_o);
        $ref_paiement = normaliserReference($num_p);

        if($ref_ordre == $ref_facture_demande && $ref_paiement == $ref_facture_demande){

            $score++;

        }else{

            $score_ocr -= 20;

            $causes[] = "
            Références de paiement incohérentes.<br><br>

            Numero de facture dans la demande :
            <b>$num_d</b><br>

            Reference dans l'ordre :
            <b>$num_o</b><br>

            Reference dans la preuve de paiement :
            <b>$num_p</b><br><br>

            Causes possibles :
            <ul>
                <li>erreur de traitement</li>
                <li>modification documentaire</li>
                <li>paiement non autorisé</li>
                <li>documents incompatibles</li>
            </ul>
            ";
        }

    }else{

        $score_ocr -= 10;

        $causes[] = "
        References obligatoires introuvables.<br><br>

        Numero de facture dans la demande :
        <b>".($num_d ?: "Non detecte")."</b><br>

        Reference dans l'ordre :
        <b>".($num_o ?: "Non detectee")."</b><br>

        Reference dans la preuve de paiement :
        <b>".($num_p ?: "Non detectee")."</b><br><br>

        La reference doit etre presente dans l'ordre et dans la preuve de paiement,
        et elle doit correspondre au numero de facture de la demande.

        ";
    }

    //MONTANTS
    

    if(
        $montant_d > 0 &&
        $montant_o > 0 &&
        $montant_p > 0
    ){

        if(
            abs($montant_d - $montant_o) < 1 &&
            abs($montant_d - $montant_p) < 1
        ){

            $score++;

        }else{

            $score_ocr -= 25;

            $causes[] = "
            Incohérence des montants détectée.<br><br>

            Demande :
            <b>$montant_d</b><br>

            Ordre :
            <b>$montant_o</b><br>

            Paiement :
            <b>$montant_p</b><br><br>

            Causes possibles :
            <ul>
                <li>montant modifié</li>
                <li>erreur comptable</li>
                <li>fraude financière</li>
                <li>paiement partiel non justifié</li>
            </ul>
            ";
        }

    }else{

        $score_ocr -= 10;

        $causes[] = "
        Impossible d’extraire correctement
        les montants des documents.

        ";
    }

    //SIGNATURES
    

    $signature_ordre =
        verifierSignatureOrdreAutorisee(
            $_FILES['ordre']['tmp_name']
        );

    $seuil_signature = 70;

    $statut_signature_ordre = ($signature_ordre >= $seuil_signature)
        ? "Conforme"
        : "Non conforme";

    if($signature_ordre >= $seuil_signature){

        $score++;

    }else{

        $score_ocr -= 40;

        $causes[] = "
        Signature de l'ordre non autorisee.<br><br>

        Seuil de conformite signature : <b>$seuil_signature%</b><br><br>

        Similarite avec la signature stockee dans la base :
        <b>$signature_ordre%</b>
        - <b>$statut_signature_ordre</b><br><br>

        Causes possibles :
        <ul>
            <li>la signature de l'ordre ne correspond pas a signatures_ordre</li>
            <li>falsification documentaire</li>
            <li>signature non autorisee</li>
            <li>fraude interne</li>
            <li>document modifie</li>
        </ul>
        ";
    }
    // FINAL CASE
    

    $score_case =
        round(
            ($score / $max) * 100,
            2
        );

    //AJUSTEMENT OCR GLOBAL
   

    if($score_case < 100){

        $score_ocr =
            min(
                $score_ocr,
                $score_case
            );
    }


break;


// 3 - ERREUR DE SAISIE DES PAIEMENTS

case "erreur de saisie des paiements":

    $refsCompta = chargerExcel("registre.xlsx");

    $f = analyserImage($_FILES['facture']);

    $refFacture = extraireReference($f);
    $montantFacture = extraireMontantErreur($f);

    $score = 0;
    $max = 1;

    if(isset($refsCompta[$refFacture])){

        $montantRegistre = normaliserMontant($refsCompta[$refFacture]);

        if(abs($montantRegistre - $montantFacture) <= 1){

            $score++;

        }else{

            $causes[] = "
            Erreur de montant détectée.<br><br>

            Référence : <b>$refFacture</b><br>
            Montant registre : <b>$montantRegistre</b><br>
            Montant facture : <b>$montantFacture</b><br><br>

            Causes possibles :
            <ul>
                <li>erreur de saisie comptable</li>
                <li>erreur OCR</li>
                <li>mauvaise saisie du paiement</li>
            </ul>
            ";
        }

    }else{

        $causes[] = "
        Référence introuvable dans le registre comptable.<br><br>

        Référence détectée : <b>$refFacture</b><br><br>

        Causes possibles :
        <ul>
            <li>facture non enregistrée</li>
            <li>erreur de référence</li>
            <li>anomalie comptable</li>
        </ul>
        ";
    }

break;


// 4 - FRAUDE INTERNE
case "fraude interne sur les paiements":

    $d = analyserImage($_FILES['demande']);
    $o = analyserImage($_FILES['ordre']);
    $j = analyserImage($_FILES['justificatif']);

    // EXTRACTIONS
    $societe_d = extraireSocieteCorps($d);
    $societe_o = extraireSocieteCorps($o);
    $societe_j = extraireSocieteCorps($j);

    $montant_d = extraireMontantFiable($d);
    $montant_o = extraireMontantFiable($o);
    $montant_j = extraireMontantFiable($j);

  
    //1. VERIFICATION BENEFICIAIRE
    

    if($societe_d && $societe_o && $societe_j){

        $sim1 = calculSimilarite($societe_d, $societe_o);
        $sim2 = calculSimilarite($societe_d, $societe_j);

        if($sim1 < 80 || $sim2 < 80){

            $score_ocr -= 40;

            $causes[] = "
            Incohérence du bénéficiaire.<br><br>

            Demande : <b>$societe_d</b><br>
            Ordre : <b>$societe_o</b><br>
            Justificatif : <b>$societe_j</b><br><br>

            Causes précises :
            <ul>
                <li>paiement vers un mauvais bénéficiaire</li>
                <li>modification des documents</li>
                <li>fraude interne probable</li>
            </ul>
            ";
        }
    }

   //2. VERIFICATION MONTANT
    

    if($montant_d && $montant_o && $montant_j){

        if(
            abs($montant_d - $montant_o) > 1
            ||
            abs($montant_d - $montant_j) > 1
        ){

            $score_ocr -= 35;

            $causes[] = "
            Incohérence des montants.<br><br>

            Demande : <b>$montant_d</b><br>
            Ordre : <b>$montant_o</b><br>
            Justificatif : <b>$montant_j</b><br><br>

            Causes précises :
            <ul>
                <li>montant modifié</li>
                <li>erreur de saisie</li>
                <li>tentative de fraude</li>
            </ul>
            ";
        }
    }

   //3. VERIFICATION JUSTIFICATIF
    

    if(empty($j) || strlen(trim($j)) < 20){

        $score_ocr -= 30;

        $causes[] = "
        Absence ou invalidité du justificatif.<br><br>

        Causes précises :
        <ul>
            <li>aucune facture ou contrat fourni</li>
            <li>document illisible</li>
            <li>pièce non valide</li>
        </ul>
        ";
    }

   //4. CAS NORMAL
    

    if(empty($causes)){

        $causes[] = "
        Aucun signe de fraude détecté.<br><br>

        Contrôles validés :
        <ul>
            <li>bénéficiaire cohérent</li>
            <li>montant conforme</li>
            <li>justificatif valide</li>
        </ul>
        ";
    }
    

break;


// 5 - MANQUE DE SUIVI DES FLUX DE TRESORERIE
case "manque de suivi des flux de tresorerie":

    $suivi  = chargerExcelTresorerie($_FILES['suivi']['tmp_name']);
    $caisse = chargerExcelTresorerie($_FILES['caisse']['tmp_name']);
    $banque = chargerExcelTresorerie($_FILES['banque']['tmp_name']);

    $operations = $caisse + $banque;

    $score = 0;
    $max = count($operations);

    foreach($operations as $key => $montant){

        if(!isset($suivi[$key])){

            list($date, $ref) = explode('|', $key);

            $causes[] = "
            Opération absente du suivi.<br><br>

            Date : <b>$date</b><br>
            Référence : <b>$ref</b><br>
            Montant : <b>$montant</b><br><br>

            Causes possibles :
            <ul>
                <li>oubli d’enregistrement</li>
                <li>absence de rapprochement</li>
                <li>dissimulation d’opération</li>
            </ul>
            ";

        }else{

            $score++;
        }
    }

break;

// 6 - SOLDE BUDGETAIRE INSUFFISANT
case "solde budgetaire insuffisant":

    $budgetNet = chargerBudgetExcel($_FILES['budget']['tmp_name']);
    $resultatNet = chargerResultatExcel($_FILES['resultat']['tmp_name']);

    $score = 1;
    $max = 1;

    $ecart = $resultatNet - $budgetNet;

    if($resultatNet < $budgetNet){

        $score = 0;

        $causes[] = "
        Solde budgétaire insuffisant.<br><br>

        Budget attendu : <b>$budgetNet</b><br>
        Résultat réel : <b>$resultatNet</b><br>
        Écart : <b>$ecart</b><br><br>

        Causes possibles :
        <ul>
            <li>charges excessives</li>
            <li>revenus insuffisants</li>
            <li>mauvaise prévision</li>
            <li>problème de trésorerie</li>
        </ul>
        ";
    }

break;


//7 - DEPASSEMENT DE BUDGET
case "depassement de budget":

    $budget = chargerBudgetParPoste($_FILES['budget']['tmp_name']);
    $depenses = chargerDepensesParPoste($_FILES['depenses']['tmp_name']);

    $score = 0;
    $max = count($budget);

    foreach($budget as $poste => $montantBudget){

        $montantReel = $depenses[$poste] ?? 0;

        if($montantReel > $montantBudget){

            $ecart = $montantReel - $montantBudget;

            $causes[] = "
            Dépassement budgétaire détecté.<br><br>

            Poste : <b>$poste</b><br>
            Budget prévu : <b>$montantBudget</b><br>
            Dépenses réelles : <b>$montantReel</b><br>
            Écart : <b>$ecart</b><br><br>

            Causes possibles :
            <ul>
                <li>dépenses imprévues</li>
                <li>absence de validation</li>
                <li>contrôle budgétaire insuffisant</li>
            </ul>
            ";

        }else{

            $score++;
        }
    }

break;


//8 - PREVISIONS INCORRECTES
case "previsions budgetaires incorrectes":

    $prevision = chargerPrevisionAuto($_FILES['prevision']['tmp_name']);
    $reel = chargerReelAuto($_FILES['reel']['tmp_name']);

    $resultats = analyserPrevisions($prevision, $reel);

    list($score, $max) = calculScorePrevision($resultats);

    foreach($resultats as $poste => $r){

        if(abs($r['pct']) > 20){

            $causes[] = "
            Prévision budgétaire incorrecte.<br><br>

            Poste : <b>$poste</b><br>
            Prévision : <b>{$r['prevu']}</b><br>
            Réel : <b>{$r['reel']}</b><br>
            Variation : <b>".round($r['pct'],2)." %</b><br><br>

            Causes possibles :
            <ul>
                <li>mauvaise estimation</li>
                <li>variation d’activité</li>
                <li>données historiques insuffisantes</li>
            </ul>
            ";
        }
    }

break;


// 9 - MAUVAISE ALLOCATION DES RESSOURCES
case "mauvaise allocation des ressources":

    $depenses = analyserAllocationRessources($_FILES['depenses']['tmp_name']);

    $critique = $depenses['critique'];
    $nonCritique = $depenses['non_critique'];

    $score = 1;
    $max = 1;

    if($nonCritique > $critique){

        $score = 0;

        $causes[] = "
        Mauvaise allocation des ressources détectée.<br><br>

        Dépenses critiques : <b>$critique</b><br>
        Dépenses non critiques : <b>$nonCritique</b><br><br>

        Causes possibles :
        <ul>
            <li>mauvaise priorisation</li>
            <li>pilotage budgétaire inefficace</li>
            <li>absence d’arbitrage financier</li>
        </ul>
        ";
    }

break;

// 10 ABSENCE DE SUIVI DES DEPENSES
case "absence de suivi des depenses":

    $depenses = chargerDepenses($_FILES['depenses']['tmp_name']);
    $justifs = chargerJustificatifsImages($_FILES['justificatifs']);

    $score = 0;
    $max = count($justifs);

    foreach($justifs as $j){

        if(pieceExisteDansExcel($j, $depenses)){

            $score++;

        }else{

            $causes[] = "
            Justificatif non enregistré.<br><br>

            Pièce détectée : <b>$j</b><br><br>

            Causes possibles :
            <ul>
                <li>dépense non comptabilisée</li>
                <li>oubli d’enregistrement</li>
                <li>absence de contrôle documentaire</li>
                <li>risque de fraude</li>
            </ul>
            ";
        }
    }

break;

}

//RAPPORT DETAILLE


if(empty($causes)){

    $rapport_detail = "
    Aucune anomalie majeure détectée.

    Les documents analysés sont cohérents.
    ";

}else{

    $rapport_detail = "<h3>Causes des anomalies détectées</h3>";

    foreach($causes as $c){

        $rapport_detail .= "
        <div style='
            background:#fff3cd;
            padding:15px;
            margin-bottom:15px;
            border-left:5px solid orange;
            border-radius:8px;
        '>
            $c
        </div>
        ";
    }
}

// SCORE OCR


$score_calcule = ($max > 0)
    ? ($score / $max) * 100
    : 0;

$score_ocr_normalise = max(
    0,
    min(
        100,
        min($score_calcule, $score_ocr)
    )
);

// SCORE RETENU POUR LE RAPPORT


$score_final = $score_theorique;

if($score_final < 40){

    $niveau_final = "Faible";

}
elseif($score_final < 70){

    $niveau_final = "Moyen";

}
else{

    $niveau_final = "Elevé";
}

$niveau_final = $niveau_theorique;

//SESSION RAPPORT


$_SESSION['rapport'] = [

    'risque_id' => $risque_id,

    'risque' => $risque,

    'impact_total' => $impact_total,
    'probabilite_total' => $probabilite_total,

    'score_theorique' => $score_theorique,
    'niveau_theorique' => $niveau_theorique,

    'score_ocr' => $score_ocr_normalise,

    'rapport_detail' => $rapport_detail,

    'score_final' => $score_final,
    'niveau_final' => $niveau_final
];

// REDIRECTION


header("Location: rapport.php");
exit;
?>

