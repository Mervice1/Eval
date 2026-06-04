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
$anomalies_risque = [];
$indicateurs_risque = [];

$score = 0;
$max = 1;
$score_ocr = 100;

$impact_total = 1;
$probabilite_total = 1;
$mode_evaluation = $_POST['mode_evaluation'] ?? ($_SESSION['mode_evaluation'] ?? 'complete');

if(!in_array($mode_evaluation, ['complete', 'processus', 'documents'])){
    $mode_evaluation = 'complete';
}

$_SESSION['mode_evaluation'] = $mode_evaluation;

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
    $compact = str_replace(' ', '', $texte);

    if(
        str_contains($compact, 'paiementnon') &&
        (
            str_contains($compact, 'autorise') ||
            str_contains($compact, 'autoris') ||
            str_contains($compact, 'autorisa')
        )
    ){
        return 'paiement non autorise';
    }

    if(str_contains($compact, 'encaissement') && str_contains($compact, 'client')){
        return 'retard d encaissement client';
    }

    if(str_contains($compact, 'saisie') && str_contains($compact, 'paiement')){
        return 'erreur de saisie des paiements';
    }

    if(str_contains($compact, 'fraude') && str_contains($compact, 'paiement')){
        return 'fraude interne sur les paiements';
    }

    if(
        str_contains($compact, 'suivi') &&
        str_contains($compact, 'flux') &&
        (
            str_contains($compact, 'tresorerie') ||
            str_contains($compact, 'trsorerie') ||
            str_contains($compact, 'sorerie')
        )
    ){
        return 'manque de suivi des flux de tresorerie';
    }

    if(
        str_contains($compact, 'solde') &&
        (
            str_contains($compact, 'budget') ||
            str_contains($compact, 'budg')
        ) &&
        str_contains($compact, 'insuffisant')
    ){
        return 'solde budgetaire insuffisant';
    }

    if(
        (
            str_contains($compact, 'budget') ||
            str_contains($compact, 'budg')
        ) &&
        (
            str_contains($compact, 'depassement') ||
            str_contains($compact, 'dpassement') ||
            str_contains($compact, 'epassement')
        )
    ){
        return 'depassement de budget';
    }

    if(
        (
            str_contains($compact, 'budget') ||
            str_contains($compact, 'budg')
        ) &&
        (
            str_contains($compact, 'prevision') ||
            str_contains($compact, 'prvisions') ||
            str_contains($compact, 'prvision') ||
            str_contains($compact, 'revision') ||
            str_contains($compact, 'visions')
        )
    ){
        return 'previsions budgetaires incorrectes';
    }

    if(str_contains($compact, 'allocation') && str_contains($compact, 'ressources')){
        return 'mauvaise allocation des ressources';
    }

    if(
        str_contains($compact, 'absence') &&
        str_contains($compact, 'suivi') &&
        (
            str_contains($compact, 'depense') ||
            str_contains($compact, 'dpense') ||
            str_contains($compact, 'pense')
        )
    ){
        return 'absence de suivi des depenses';
    }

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

    if(str_contains($texte, 'encaissement') && str_contains($texte, 'client')){
        return 'retard d encaissement client';
    }

    if(str_contains($texte, 'saisie') && str_contains($texte, 'paiement')){
        return 'erreur de saisie des paiements';
    }

    if(str_contains($texte, 'fraude') && str_contains($texte, 'paiement')){
        return 'fraude interne sur les paiements';
    }

    if(str_contains($texte, 'suivi') && str_contains($texte, 'flux') && str_contains($texte, 'tresorerie')){
        return 'manque de suivi des flux de tresorerie';
    }

    if(str_contains($texte, 'solde') && str_contains($texte, 'budget') && str_contains($texte, 'insuffisant')){
        return 'solde budgetaire insuffisant';
    }

    if(
        str_contains($texte, 'budget') &&
        (
            str_contains($texte, 'depassement') ||
            str_contains($texte, 'epassement')
        )
    ){
        return 'depassement de budget';
    }

    if(
        str_contains($texte, 'budget') &&
        (
            str_contains($texte, 'prevision') ||
            str_contains($texte, 'revision')
        )
    ){
        return 'previsions budgetaires incorrectes';
    }

    if(str_contains($texte, 'allocation') && str_contains($texte, 'ressources')){
        return 'mauvaise allocation des ressources';
    }

    if(str_contains($texte, 'absence') && str_contains($texte, 'suivi') && str_contains($texte, 'depense')){
        return 'absence de suivi des depenses';
    }

    return $texte;
}

function ajouterAnomalieRisque(&$anomalies, &$indicateurs, $code, $libelle, $points, $preuve = ""){
    $points = max(0, (int)$points);
    $indicateurs[$code] = true;
    $anomalies[] = [
        'code' => $code,
        'libelle' => $libelle,
        'points' => $points,
        'preuve' => $preuve
    ];
}

function calculerScoreRisque($anomalies){
    $penalites = 0;

    foreach($anomalies as $anomalie){
        $penalites += (int)$anomalie['points'];
    }

    return max(0, min(100, 100 - $penalites));
}

function niveauScoreRisque($score){
    if($score >= 80){
        return "Risque faible";
    }

    if($score >= 50){
        return "Risque moyen";
    }

    return "Risque eleve";
}

function causePreciseRisque($risque_key, $indicateurs){
    if(empty($indicateurs)){
        return "Aucune cause critique identifiee";
    }

    $regles = [
        "retard d encaissement client" => [
            "Mauvais suivi des paiements des clients" => [
                'retard_paiement' => 70
            ],
            "Incohérences dans les noms des sociétés, vérifiez les documents" => [
                'beneficiaire_incoherent' => 70
            ],
            "Incohérences dans les références, vérifiez les documents" => [
                'reference_incoherente' => 70
            ],
            "Incohérence de dates, vérifiez les documents" => [
                'date_incoherente' => 70
            ]
        ],
        "paiement non autorise" => [
            "Paiement non autorisé : détournement dans le montant" => [
                'montant_incoherent' => 70
            ],
            "Absence d'autorisation préalable" => [
                'signature_absente' => 70
            ],
            "Non-respect du circuit de validation" => [
                'signature_non_conforme' => 70
            ]
        ],
        "erreur de saisie des paiements" => [
            "Erreur de saisie comptable" => [
                'montant_incoherent' => 70
            ],
            "Référence facture absente du registre comptable" => [
                'reference_absente' => 70
            ]
        ],
        "fraude interne sur les paiements" => [
            "Modification suspecte du bénéficiaire" => [
                'beneficiaire_incoherent' => 70
            ],
            "Paiement non justifié, tentative de fraude" => [
                'pieces_manquantes' => 45,
                'montant_incoherent' => 45
            ]
        ],
        "manque de suivi des flux de tresorerie" => [
            "Absence de rapprochement régulier" => [
                'montant_incoherent' => 35,
                'operation_absente_suivi' => 35,
                'operation_absente_justificatif' => 35
            ]
        ],
        "solde budgetaire insuffisant" => [
            "Mauvaise utilisation des ressources budgétaires" => [
                'solde_insuffisant' => 70
            ],
            "Données budgétaires incomplètes" => [
                'budget_illisible' => 70
            ]
        ],
        "depassement de budget" => [
            "Absence de contrôle budgétaire avant dépense" => [
                'depassement_budget' => 70
            ],
            "Dépense non prévue au budget" => [
                'depense_hors_budget' => 70
            ]
        ],
        "previsions budgetaires incorrectes" => [
            "Prévisions mal estimées ou données de base incorrectes" => [
                'ecart_prevision' => 70
            ],
            "Données prévisionnelles incomplètes" => [
                'prevision_illisible' => 70
            ]
        ],
        "mauvaise allocation des ressources" => [
            "Mauvaise priorisation des ressources" => [
                'allocation_incoherente' => 70
            ],
            "Classification des ressources impossible" => [
                'allocation_illisible' => 70
            ]
        ],
        "absence de suivi des depenses" => [
            "Archivage défaillant ou dépense non contrôlée" => [
                'justificatif_non_enregistre' => 70,
                'pieces_manquantes' => 45
            ]
        ]
    ];

    $libelles_indicateurs = [
        'date_incoherente' => "Incohérence de date",
        'reference_incoherente' => "Référence documentaire incohérente",
        'beneficiaire_incoherent' => "Bénéficiaire ou société incohérent",
        'retard_paiement' => "Retard de paiement",
        'signature_non_conforme' => "Signature non conforme",
        'signature_absente' => "Signature ou visa absent",
        'montant_incoherent' => "Montant incohérent",
        'pieces_manquantes' => "Pièces justificatives manquantes",
        'reference_absente' => "Référence absente",
        'operation_absente_suivi' => "Opération absente du suivi",
        'operation_absente_justificatif' => "Opération sans justificatif",
        'budget_illisible' => "Données budgétaires illisibles",
        'solde_insuffisant' => "Solde budgétaire insuffisant",
        'depense_hors_budget' => "Dépense hors budget",
        'depassement_budget' => "Dépassement budgétaire",
        'prevision_illisible' => "Données prévisionnelles illisibles",
        'ecart_prevision' => "Écart important entre prévision et réel",
        'allocation_illisible' => "Allocation des ressources illisible",
        'allocation_incoherente' => "Allocation des ressources incohérente",
        'justificatif_non_enregistre' => "Justificatif non enregistré"
    ];

    $candidats = $regles[$risque_key] ?? [];

    if(empty($candidats)){
        $causes_indicateurs = [];

        foreach($indicateurs as $code => $actif){
            if(!empty($actif)){
                $causes_indicateurs[] = $libelles_indicateurs[$code] ?? $code;
            }
        }

        return !empty($causes_indicateurs)
            ? implode(" ; ", array_unique($causes_indicateurs))
            : "Anomalie documentaire a verifier";
    }

    $scores_causes = [];

    foreach($candidats as $cause => $criteres){
        $score_cause = 0;
        $criteres_detectes = 0;

        foreach($criteres as $critere => $poids){
            if(!empty($indicateurs[$critere])){
                $score_cause += $poids;
                $criteres_detectes++;
            }
        }

        if($criteres_detectes > 0 && $score_cause > 0){
            $scores_causes[$cause] = $score_cause;
        }
    }

    if(empty($scores_causes)){
        $causes_indicateurs = [];

        foreach($indicateurs as $code => $actif){
            if(!empty($actif)){
                $causes_indicateurs[] = $libelles_indicateurs[$code] ?? $code;
            }
        }

        return !empty($causes_indicateurs)
            ? implode(" ; ", array_unique($causes_indicateurs))
            : "Anomalie documentaire a verifier";
    }

    arsort($scores_causes);

    return implode(" ; ", array_slice(array_keys($scores_causes), 0, 3));
}

function nettoyerCausesPossibles($html){
    $html = (string)$html;

    $html = preg_replace(
        '/<br\s*\/?>\s*Causes possibles\s*:\s*<ul>.*?<\/ul>/is',
        '',
        $html
    );

    return $html;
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
                ajouterAnomalieRisque(
                    $anomalies_risque,
                    $indicateurs_risque,
                    'date_incoherente',
                    'Date de paiement anterieure a la date de facture',
                    20,
                    "Facture : $df | Paiement : $dp"
                );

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
                ajouterAnomalieRisque(
                    $anomalies_risque,
                    $indicateurs_risque,
                    'retard_paiement',
                    'Retard d encaissement client',
                    15,
                    "Retard : $diff jours"
                );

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
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'beneficiaire_incoherent',
                'Societe incoherente entre facture et paiement',
                25,
                "Facture : $societe_f | Paiement : $societe_p | Similarite : $similarite%"
            );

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
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'reference_incoherente',
                'Reference incoherente entre facture et paiement',
                20,
                "Facture : $numero_f | Paiement : $numero_p"
            );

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
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'beneficiaire_incoherent',
                'Beneficiaires incoherents entre demande, ordre et paiement',
                25,
                "Demande : $societe_d | Ordre : $societe_o | Paiement : $societe_p"
            );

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
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'pieces_manquantes',
            'Beneficiaires obligatoires non detectes',
            10,
            "Demande, ordre ou paiement illisible"
        );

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
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'reference_incoherente',
                'References de paiement incoherentes',
                20,
                "Demande : $num_d | Ordre : $num_o | Paiement : $num_p"
            );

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
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'pieces_manquantes',
            'References obligatoires introuvables',
            10,
            "Demande : ".($num_d ?: "Non detecte")." | Ordre : ".($num_o ?: "Non detecte")." | Paiement : ".($num_p ?: "Non detecte")
        );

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
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'montant_incoherent',
                'Montants incoherents entre demande, ordre et paiement',
                20,
                "Demande : $montant_d | Ordre : $montant_o | Paiement : $montant_p"
            );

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
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'pieces_manquantes',
            'Montants non detectes',
            10,
            "Demande, ordre ou paiement sans montant fiable"
        );

        $causes[] = "
        Impossible d’extraire correctement
        les montants des documents.

        ";
    }

    //SIGNATURES
    

    $signature_zone_ordre = extraireZoneSignature($_FILES['ordre']['tmp_name']);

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

        $code_signature = $signature_zone_ordre
            ? 'signature_non_conforme'
            : 'signature_absente';

        $libelle_signature = $signature_zone_ordre
            ? 'Signature non autorisee'
            : 'Signature ou visa absent';

        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            $code_signature,
            $libelle_signature,
            40,
            "Similarite : $signature_ordre% | Seuil : $seuil_signature%"
        );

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

    $refsCompta = chargerExcel($_FILES['compta']['tmp_name']);

    $f = analyserImage($_FILES['facture']);

    $refFacture = extraireReference($f);
    $montantFacture = extraireMontantErreur($f);
    $refFactureNormalisee = normaliserReference($refFacture);

    $score = 0;
    $max = 1;

    if($refFactureNormalisee && isset($refsCompta[$refFactureNormalisee])){

        $montantRegistre = normaliserMontant($refsCompta[$refFactureNormalisee]);

        if(abs($montantRegistre - $montantFacture) <= 1){

            $score++;

        }else{
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'montant_incoherent',
                'Montant facture different du registre comptable',
                20,
                "Reference : $refFacture | Registre : $montantRegistre | Facture : $montantFacture"
            );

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
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'reference_absente',
            'Reference facture introuvable dans le registre comptable',
            20,
            "Reference detectee : ".($refFacture ?: "Non detectee")
        );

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
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'beneficiaire_incoherent',
                'Beneficiaire incoherent entre demande, ordre et justificatif',
                25,
                "Demande : $societe_d | Ordre : $societe_o | Justificatif : $societe_j"
            );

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
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'montant_incoherent',
                'Montants incoherents entre demande, ordre et justificatif',
                20,
                "Demande : $montant_d | Ordre : $montant_o | Justificatif : $montant_j"
            );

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
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'pieces_manquantes',
            'Justificatif absent ou invalide',
            10,
            "Texte OCR du justificatif insuffisant"
        );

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

    $operations = [];
    foreach([$caisse, $banque] as $source){
        foreach($source as $key => $montant){
            if(!isset($operations[$key])){
                $operations[$key] = 0;
            }
            $operations[$key] += $montant;
        }
    }

    $score = 0;
    $max = max(1, count(array_unique(array_merge(array_keys($operations), array_keys($suivi)))));

    if(empty($suivi) || empty($operations)){
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'pieces_manquantes',
            'Donnees de tresorerie insuffisantes',
            10,
            "Tableau de suivi ou operations caisse/banque illisibles"
        );

        $causes[] = "
        Donnees de tresorerie insuffisantes.<br><br>

        L'analyse n'a pas pu lire correctement le tableau de suivi,
        le journal de caisse ou le releve bancaire.<br><br>

        Causes possibles :
        <ul>
            <li>colonnes date, reference ou montant introuvables</li>
            <li>fichier vide ou format non compatible</li>
            <li>document de tresorerie incomplet</li>
        </ul>
        ";
    }

    if(empty($caisse)){
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'pieces_manquantes',
            'Journal de caisse illisible ou vide',
            10,
            "Aucune operation caisse exploitable"
        );

        $causes[] = "
        Journal de caisse illisible ou vide.<br><br>

        Causes possibles :
        <ul>
            <li>colonnes date, reference ou montant introuvables</li>
            <li>aucune operation exploitable</li>
            <li>format du document non compatible</li>
        </ul>
        ";
    }

    if(empty($banque)){
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'pieces_manquantes',
            'Releve bancaire illisible ou vide',
            10,
            "Aucune operation banque exploitable"
        );

        $causes[] = "
        Releve bancaire illisible ou vide.<br><br>

        Causes possibles :
        <ul>
            <li>colonnes date, reference ou montant introuvables</li>
            <li>aucune operation exploitable</li>
            <li>format du document non compatible</li>
        </ul>
        ";
    }

    foreach($operations as $key => $montant){

        if(!isset($suivi[$key])){

            list($date, $ref) = explode('|', $key);
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'operation_absente_suivi',
                'Operation absente du suivi de tresorerie',
                15,
                "Date : $date | Reference : $ref | Montant : $montant"
            );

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

        }elseif(abs($suivi[$key] - $montant) > 1){

            list($date, $ref) = explode('|', $key);
            $ecart = abs($suivi[$key] - $montant);
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'montant_incoherent',
                'Ecart de montant dans le suivi de tresorerie',
                20,
                "Date : $date | Reference : $ref | Ecart : $ecart"
            );

            $causes[] = "
            Ecart de montant detecte dans le suivi de tresorerie.<br><br>

            Date : <b>$date</b><br>
            Reference : <b>$ref</b><br>
            Montant suivi : <b>{$suivi[$key]}</b><br>
            Montant caisse/banque : <b>$montant</b><br>
            Ecart : <b>$ecart</b><br><br>

            Causes possibles :
            <ul>
                <li>erreur de saisie</li>
                <li>rapprochement bancaire incorrect</li>
                <li>operation modifiee ou incomplete</li>
            </ul>
            ";

        }else{

            $score++;
        }
    }

    foreach($suivi as $key => $montant){
        if(!isset($operations[$key])){
            list($date, $ref) = explode('|', $key);
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'operation_absente_justificatif',
                'Operation du suivi absente des justificatifs caisse/banque',
                15,
                "Date : $date | Reference : $ref | Montant suivi : $montant"
            );

            $causes[] = "
            Operation du suivi absente des justificatifs caisse/banque.<br><br>

            Date : <b>$date</b><br>
            Reference : <b>$ref</b><br>
            Montant suivi : <b>$montant</b><br><br>

            Causes possibles :
            <ul>
                <li>operation non rapprochee</li>
                <li>piece bancaire ou caisse manquante</li>
                <li>suivi de tresorerie non fiable</li>
            </ul>
            ";
        }
    }

break;

// 6 - SOLDE BUDGETAIRE INSUFFISANT
case "solde budgetaire insuffisant":

    $budgetNet = chargerBudgetExcelRobuste($_FILES['budget']['tmp_name']);
    $resultatNet = chargerResultatExcelRobuste($_FILES['resultat']['tmp_name']);

    $score = 1;
    $max = 1;

    $ecart = $resultatNet - $budgetNet;

    if($budgetNet <= 0 || $resultatNet <= 0){

        $score = 0;
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'budget_illisible',
            'Donnees budgetaires illisibles ou incompletes',
            15,
            "Budget : $budgetNet | Resultat : $resultatNet"
        );

        $causes[] = "
        Donnees budgetaires illisibles ou incompletes.<br><br>

        Budget detecte : <b>$budgetNet</b><br>
        Resultat detecte : <b>$resultatNet</b><br><br>

        Causes possibles :
        <ul>
            <li>total budget ou resultat net absent du document</li>
            <li>montant non reconnu</li>
            <li>format Excel non conforme</li>
        </ul>
        ";
    }
    elseif($resultatNet < $budgetNet){

        $score = 0;
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'solde_insuffisant',
            'Solde budgetaire insuffisant',
            25,
            "Budget : $budgetNet | Resultat reel : $resultatNet | Ecart : $ecart"
        );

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
    $max = max(1, count(array_unique(array_merge(array_keys($budget), array_keys($depenses)))));

    if(empty($budget)){
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'pieces_manquantes',
            'Budget par poste introuvable',
            10,
            "Fichier budget vide ou non compatible"
        );

        $causes[] = "
        Budget par poste introuvable.<br><br>

        Causes possibles :
        <ul>
            <li>colonnes poste/libelle ou montant non reconnues</li>
            <li>fichier budget vide</li>
            <li>format non compatible avec l'analyse</li>
        </ul>
        ";
    }

    if(empty($depenses)){
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'pieces_manquantes',
            'Depenses reelles introuvables',
            10,
            "Fichier depenses vide ou non compatible"
        );

        $causes[] = "
        Depenses reelles introuvables.<br><br>

        Causes possibles :
        <ul>
            <li>colonnes poste/libelle ou montant non reconnues</li>
            <li>fichier depenses vide</li>
            <li>format non compatible avec l'analyse</li>
        </ul>
        ";
    }

    foreach($budget as $poste => $montantBudget){

        $montantReel = $depenses[$poste] ?? 0;

        if($montantReel > $montantBudget){

            $ecart = $montantReel - $montantBudget;
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'depassement_budget',
                'Depassement budgetaire detecte',
                20,
                "Poste : $poste | Budget : $montantBudget | Reel : $montantReel | Ecart : $ecart"
            );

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

    foreach($depenses as $poste => $montantReel){
        if(!isset($budget[$poste])){
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'depense_hors_budget',
                'Depense non prevue au budget',
                15,
                "Poste : $poste | Depenses reelles : $montantReel"
            );

            $causes[] = "
            Depense non prevue au budget detectee.<br><br>

            Poste : <b>$poste</b><br>
            Depenses reelles : <b>$montantReel</b><br><br>

            Causes possibles :
            <ul>
                <li>depense hors budget</li>
                <li>poste budgetaire manquant</li>
                <li>absence de validation prealable</li>
            </ul>
            ";
        }
    }

break;


//8 - PREVISIONS INCORRECTES
case "previsions budgetaires incorrectes":

    $prevision = chargerPrevisionAuto($_FILES['prevision']['tmp_name']);
    $reel = chargerReelAuto($_FILES['reel']['tmp_name']);

    $resultats = analyserPrevisions($prevision, $reel);

    list($score, $max) = calculScorePrevision($resultats);
    $max = max(1, $max);

    if(empty($prevision) || empty($reel) || empty($resultats)){
        $score = 0;
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'prevision_illisible',
            'Donnees de prevision ou de reel illisibles',
            15,
            "Comparaison des postes budgetaires impossible"
        );

        $causes[] = "
        Donnees de prevision ou de reel illisibles.<br><br>

        L'analyse n'a pas pu comparer les postes budgetaires.<br><br>

        Causes possibles :
        <ul>
            <li>colonnes poste/libelle ou montant introuvables</li>
            <li>postes budgetaires non concordants</li>
            <li>fichier vide ou format incorrect</li>
        </ul>
        ";
    }

    foreach($resultats as $poste => $r){

        if(abs($r['pct']) > 20){
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'ecart_prevision',
                'Ecart important entre prevision et reel',
                15,
                "Poste : $poste | Prevision : {$r['prevu']} | Reel : {$r['reel']} | Variation : ".round($r['pct'],2)." %"
            );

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

    $depenses = analyserAllocationRessourcesRobuste($_FILES['depenses']['tmp_name']);

    $critique = $depenses['critique'];
    $nonCritique = $depenses['non_critique'];

    $score = 1;
    $max = 1;

    if($critique <= 0 && $nonCritique <= 0){

        $score = 0;
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'allocation_illisible',
            'Classification des depenses impossible',
            15,
            "Depenses critiques : $critique | Depenses non critiques : $nonCritique"
        );

        $causes[] = "
        Impossible de classer les depenses entre critiques et non critiques.<br><br>

        Causes possibles :
        <ul>
            <li>libelles de depenses absents ou non reconnus</li>
            <li>montants introuvables</li>
            <li>fichier de depenses vide ou non conforme</li>
        </ul>
        ";
    }
    elseif($nonCritique > $critique){

        $score = 0;
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'allocation_incoherente',
            'Depenses non critiques superieures aux depenses critiques',
            20,
            "Critiques : $critique | Non critiques : $nonCritique"
        );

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
    $max = max(1, count($justifs));

    if(empty($depenses) || empty($justifs)){
        ajouterAnomalieRisque(
            $anomalies_risque,
            $indicateurs_risque,
            'pieces_manquantes',
            'Donnees de depenses ou justificatifs insuffisants',
            10,
            "Registre depenses ou justificatifs non exploitables"
        );

        $causes[] = "
        Donnees de depenses ou justificatifs insuffisants.<br><br>

        Causes possibles :
        <ul>
            <li>fichier de depenses vide ou colonnes non reconnues</li>
            <li>aucun justificatif lisible</li>
            <li>OCR impossible sur les pieces jointes</li>
        </ul>
        ";
    }

    foreach($justifs as $j){

        if(pieceExisteDansExcel($j, $depenses)){

            $score++;

        }else{
            ajouterAnomalieRisque(
                $anomalies_risque,
                $indicateurs_risque,
                'justificatif_non_enregistre',
                'Justificatif non enregistre dans le suivi des depenses',
                15,
                "Piece detectee : $j"
            );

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

$score_regles = calculerScoreRisque($anomalies_risque);
$niveau_regles_label = niveauScoreRisque($score_regles);
$cause_identifiee = causePreciseRisque($risque_key, $indicateurs_risque);

if($score_regles >= 80){
    $niveau_regles = "Faible";
}
elseif($score_regles >= 50){
    $niveau_regles = "Moyen";
}
else{
    $niveau_regles = "Eleve";
}

$rapport_score = "
<h3>Evaluation terminée</h3>
<p><b>Score :</b> ".round($score_regles, 2)."/100</p>
<p><b>Niveau :</b> $niveau_regles_label</p>
";

if(empty($anomalies_risque)){
    $rapport_score .= "<p>Aucune anomalie majeure detectee.</p>";
}

$causes_identifiees = array_values(array_filter(array_map('trim', explode(' ; ', $cause_identifiee))));

$rapport_causes_identifiees = "
<div style='
    background:#eaf4ff;
    padding:15px;
    margin:15px 0;
    border-left:5px solid #007BFF;
    border-radius:8px;
'>
    <h3 style='margin-top:0;'>Causes identifiées</h3>
";

if(count($causes_identifiees) > 1){
    $rapport_causes_identifiees .= "<ul>";

    foreach($causes_identifiees as $cause_exacte){
        $rapport_causes_identifiees .= "<li><b>".htmlspecialchars($cause_exacte, ENT_QUOTES, 'UTF-8')."</b></li>";
    }

    $rapport_causes_identifiees .= "</ul>";
}else{
    $rapport_causes_identifiees .= "<p><b>".htmlspecialchars($cause_identifiee, ENT_QUOTES, 'UTF-8')."</b></p>";
}

$rapport_causes_identifiees .= "</div>";

//RAPPORT DETAILLE


if(empty($causes)){

    $rapport_detail = "
    Aucune anomalie majeure détectée.

    Les documents analysés sont cohérents.
    ";

}else{

    $rapport_detail = "<h3>Anomalies détectées</h3>";

    foreach($causes as $c){
        $c = nettoyerCausesPossibles($c);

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

    $rapport_detail .= $rapport_causes_identifiees;
}

$rapport_detail = $rapport_score . $rapport_detail;

// SCORE OCR


$score_calcule = ($max > 0)
    ? ($score / $max) * 100
    : 0;

$score_ocr_normalise = max(
    0,
    min(
        100,
        $score_regles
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
$score_final = $score_regles;
$niveau_final = $niveau_regles;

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
    'cause_identifiee' => $cause_identifiee,
    'niveau_documentaire' => $niveau_regles_label,
    'anomalies_risque' => $anomalies_risque,
    'mode_evaluation' => $mode_evaluation,

    'score_final' => $score_final,
    'niveau_final' => $niveau_final
];

// REDIRECTION


header("Location: rapport.php");
exit;
?>



