<?php
 $score=0;

function analyserImage($file){
    $tesseract = '"C:\\Program Files\\Tesseract-OCR\\tesseract.exe"';

    $uploadDir = __DIR__ . "/uploads/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Vérifie si on a bien reçu un tableau $_FILES
    if (!isset($file['name']) || !isset($file['tmp_name'])) {
        return "";
    }

    $filename = basename($file['name']);
    $path = $uploadDir . $filename;

    if (!copy($file['tmp_name'], $path)) {
        return "";
    }

    // OCR avec Tesseract
    $output = shell_exec("$tesseract \"$path\" stdout -l fra");

    return $output ? strtolower(trim($output)) : "";
}

function extraireSocieteCorps($texte){

    $texte = strtolower($texte);

    // Corriger erreurs OCR fréquentes
    $texte = str_replace(
        ["societu", "sociâté", "societé", "societe"],
        "societe",
        $texte
    );

    // Chercher "societe : xxx"
    if(preg_match('/societe\s*[:\-]?\s*(.+)/', $texte, $match)){

        $ligne = trim($match[1]);

        // couper à la fin de ligne
        $ligne = explode("\n", $ligne)[0];

        return trim($ligne);
    }

    // fallback : chercher ligne avec "entreprise"
    if(preg_match('/(entreprise\s+[a-z0-9 ]+)/', $texte, $match)){

        return trim($match[1]);
    }

    // fallback : chercher "à l’ordre de"
    if(preg_match('/ordre de\s*:\s*(.+)/', $texte, $match)){

        return trim(explode("\n", $match[1])[0]);
    }

    return "";
}




function normaliserTexte($texte){
    $texte = mb_strtolower($texte, 'UTF-8');
    $texte = preg_replace('/\s+/', ' ', $texte);
    // Supprimer accents pour comparaison
    $texte = iconv('UTF-8', 'ASCII//TRANSLIT', $texte);
    return trim($texte);
}

function calculSimilarite($texte1, $texte2){
    $t1 = normaliserTexte($texte1);
    $t2 = normaliserTexte($texte2);

    $distance = levenshtein($t1, $t2);
    $longueur = max(strlen($t1), strlen($t2));
    if($longueur == 0) return 0;

    $similarite = (1 - $distance / $longueur) * 100;
    return round($similarite, 2);
}



function extraireNumero($texte){
    // Cherche N° ou NUMERO suivi d’un identifiant
    if(preg_match('/(facture N°|facture NUMERO|référence de paiement|reference de paiement|reférence de paiement)\s*[:\-]?\s*([A-Za-z0-9\-]+)/i', $texte, $m)){
        return trim($m[2]);
    }
    return null;
}



function extraireMontant($text){
    // Capture tous les nombres avec séparateurs possibles
    preg_match_all('/\d{1,3}(?:[ .]\d{3})*(?:[.,]\d+)?/', $text, $matches);

    if (!empty($matches[0])) {
        // Nettoyer et convertir en float
        $montants = array_map(function($m){
            $m = str_replace([' ', '.'], ['', ''], $m); // enlever espaces et points
            return floatval(str_replace(',', '.', $m));
        }, $matches[0]);

        // Retourner le plus grand montant trouvé
        return max($montants);
    }
    return 0;
}


function extraireDate($text){
    preg_match('/\d{2}[\/\-\.]\d{2}[\/\-\.]\d{4}/', $text, $m);
    return $m[0] ?? null;
}

function verifierSignature($texte){
    // Cherche mot clé
    if(preg_match('/signature|signé|sceau|visa|autorisation|validé|approuvé/i', $texte)){
        // Bonus : motif irrégulier simulant une signature manuscrite
        if(preg_match('/[a-z]{2,}\s*[~_\-]{2,}\s*[a-z]{2,}/i', $texte)){
            return true;
        }
        return true;
    }
    return false;
}
function extraireSignataire($texte){
    if(preg_match('/(nom\s*(du)?\s*signataire|signataire|signature)\s*[:=]?\s*([A-Za-zÀ-ÖØ-öø-ÿ\s]+)/iu', $texte, $m)){
        return trim($m[3]);
    }
    return null;
}

function getSignatureOrdreReference(){
    $pdo = new PDO("mysql:host=localhost;dbname=evalution_db", "root", "");
    $stmt = $pdo->query("SELECT nom FROM signatures_ordre ORDER BY date_enregistrement DESC LIMIT 1");
    return $stmt->fetchColumn(); // retourne le dernier nom enregistré
}

function getSignatureOrdreImage(){
    $pdo = new PDO("mysql:host=localhost;dbname=evalution_db", "root", "");
    $stmt = $pdo->query("SELECT image FROM signatures_ordre ORDER BY date_enregistrement DESC LIMIT 1");
    return $stmt->fetchColumn(); // retourne le contenu binaire
}

function getSignaturesOrdreImages(){
    $pdo = new PDO("mysql:host=localhost;dbname=evalution_db", "root", "");
    $stmt = $pdo->query("SELECT image FROM signatures_ordre ORDER BY date_enregistrement DESC");

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
function compareImages($img1, $img2){

    $im1 = imagecreatefromstring($img1);
    $im2 = imagecreatefromstring($img2);

    if(!$im1 || !$im2){
        return 0;
    }

    $w = 200;
    $h = 80;

    // redimensionnement
    $r1 = imagecreatetruecolor($w, $h);
    $r2 = imagecreatetruecolor($w, $h);

    imagecopyresampled(
        $r1,
        $im1,
        0,0,0,0,
        $w,$h,
        imagesx($im1),
        imagesy($im1)
    );

    imagecopyresampled(
        $r2,
        $im2,
        0,0,0,0,
        $w,$h,
        imagesx($im2),
        imagesy($im2)
    );

    // niveaux de gris
    imagefilter($r1, IMG_FILTER_GRAYSCALE);
    imagefilter($r2, IMG_FILTER_GRAYSCALE);

    // contraste
    imagefilter($r1, IMG_FILTER_CONTRAST, -80);
    imagefilter($r2, IMG_FILTER_CONTRAST, -80);

    $diff = 0;

    for($x = 0; $x < $w; $x++){

        for($y = 0; $y < $h; $y++){

            $rgb1 = imagecolorat($r1, $x, $y);
            $rgb2 = imagecolorat($r2, $x, $y);

            $g1 = $rgb1 & 0xFF;
            $g2 = $rgb2 & 0xFF;

            $diff += abs($g1 - $g2);
        }
    }

    $maxDiff = 255 * $w * $h;

    $similarity =
        100 - (($diff / $maxDiff) * 100);

    return round($similarity, 2);
}

function compareSignatures($img1, $img2){

    $im1 = imagecreatefromstring($img1);
    $im2 = imagecreatefromstring($img2);

    if(!$im1 || !$im2){
        return 0;
    }

    $w = 220;
    $h = 90;

    $r1 = normaliserImageSignature($im1, $w, $h);
    $r2 = normaliserImageSignature($im2, $w, $h);

    if(!$r1 || !$r2){
        return 0;
    }

    $intersection = 0;
    $union = 0;
    $pixels1 = 0;
    $pixels2 = 0;
    $tolerance = 3;

    for($x = 0; $x < $w; $x++){
        for($y = 0; $y < $h; $y++){
            $g1 = imagecolorat($r1, $x, $y) & 0xFF;
            $g2 = imagecolorat($r2, $x, $y) & 0xFF;

            $dark1 = $g1 < 185;
            $dark2 = $g2 < 185;

            if($dark1){
                $pixels1++;
            }

            if($dark2){
                $pixels2++;
            }

            if($dark1 || $dark2){
                $union++;
            }

            if(
                ($dark1 && pixelFonceProche($r2, $x, $y, $w, $h, $tolerance)) ||
                ($dark2 && pixelFonceProche($r1, $x, $y, $w, $h, $tolerance))
            ){
                $intersection++;
            }
        }
    }

    if($union == 0 || $pixels1 == 0 || $pixels2 == 0){
        return 0;
    }

    $scoreForme = ($intersection / $union) * 100;
    $scoreDensite = (min($pixels1, $pixels2) / max($pixels1, $pixels2)) * 100;

    return round(($scoreForme * 0.8) + ($scoreDensite * 0.2), 2);
}

function normaliserImageSignature($im, $targetW, $targetH){
    imagefilter($im, IMG_FILTER_GRAYSCALE);
    imagefilter($im, IMG_FILTER_CONTRAST, -80);

    $w = imagesx($im);
    $h = imagesy($im);
    $minX = $w;
    $minY = $h;
    $maxX = 0;
    $maxY = 0;

    for($x = 0; $x < $w; $x++){
        for($y = 0; $y < $h; $y++){
            $g = imagecolorat($im, $x, $y) & 0xFF;

            if($g < 200){
                $minX = min($minX, $x);
                $minY = min($minY, $y);
                $maxX = max($maxX, $x);
                $maxY = max($maxY, $y);
            }
        }
    }

    if($maxX <= $minX || $maxY <= $minY){
        return null;
    }

    $padding = 8;
    $srcX = max(0, $minX - $padding);
    $srcY = max(0, $minY - $padding);
    $srcW = min($w - $srcX, ($maxX - $minX) + ($padding * 2));
    $srcH = min($h - $srcY, ($maxY - $minY) + ($padding * 2));

    $scale = min(($targetW - 20) / $srcW, ($targetH - 20) / $srcH);
    $dstW = max(1, intval($srcW * $scale));
    $dstH = max(1, intval($srcH * $scale));
    $dstX = intval(($targetW - $dstW) / 2);
    $dstY = intval(($targetH - $dstH) / 2);

    $out = imagecreatetruecolor($targetW, $targetH);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));

    imagecopyresampled($out, $im, $dstX, $dstY, $srcX, $srcY, $dstW, $dstH, $srcW, $srcH);
    imagefilter($out, IMG_FILTER_GRAYSCALE);
    imagefilter($out, IMG_FILTER_CONTRAST, -80);

    return $out;
}

function pixelFonceProche($im, $x, $y, $w, $h, $rayon){
    for($dx = -$rayon; $dx <= $rayon; $dx++){
        for($dy = -$rayon; $dy <= $rayon; $dy++){
            $nx = $x + $dx;
            $ny = $y + $dy;

            if($nx < 0 || $ny < 0 || $nx >= $w || $ny >= $h){
                continue;
            }

            if((imagecolorat($im, $nx, $ny) & 0xFF) < 185){
                return true;
            }
        }
    }

    return false;
}

function compterPixelsSignature($im, $x, $y, $w, $h){
    $dark = 0;
    $total = max(1, $w * $h);

    for($px = $x; $px < $x + $w; $px += 2){
        for($py = $y; $py < $y + $h; $py += 2){
            $rgb = imagecolorat($im, $px, $py);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            $gray = intval(($r + $g + $b) / 3);

            if($gray < 170){
                $dark++;
            }
        }
    }

    return ($dark * 4) / $total;
}

function extraireZoneSignatureManuscrite($filePath){
    if(!file_exists($filePath)){
        return null;
    }

    $im = chargerImageDocument($filePath);

    if(!$im){
        return null;
    }

    $largeur = imagesx($im);
    $hauteur = imagesy($im);

    $startY = intval($hauteur * 0.68);
    $endY = intval($hauteur * 0.93);
    $mask = [];
    $visited = [];

    for($y = $startY; $y < $endY; $y++){
        for($x = 0; $x < $largeur; $x++){
            $rgb = imagecolorat($im, $x, $y);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            $gray = intval(($r + $g + $b) / 3);

            $bleuSignature = ($b > $r + 8 && $b >= $g && $r < 180 && $g < 190 && $b < 240);
            $encreFoncee = ($gray < 95);
            $mask[$y][$x] = ($bleuSignature || $encreFoncee);
        }
    }

    $best = null;
    $directions = [[1,0],[-1,0],[0,1],[0,-1]];

    for($y = $startY; $y < $endY; $y += 2){
        for($x = 0; $x < $largeur; $x += 2){
            if(empty($mask[$y][$x]) || !empty($visited[$y][$x])){
                continue;
            }

            $queue = [[$x, $y]];
            $visited[$y][$x] = true;
            $minX = $x;
            $maxX = $x;
            $minY = $y;
            $maxY = $y;
            $pixelsEncre = 0;

            while($queue){
                [$cx, $cy] = array_pop($queue);
                $pixelsEncre++;
                $minX = min($minX, $cx);
                $maxX = max($maxX, $cx);
                $minY = min($minY, $cy);
                $maxY = max($maxY, $cy);

                foreach($directions as $direction){
                    $nx = $cx + $direction[0];
                    $ny = $cy + $direction[1];

                    if($nx < 0 || $ny < $startY || $nx >= $largeur || $ny >= $endY){
                        continue;
                    }

                    if(empty($mask[$ny][$nx]) || !empty($visited[$ny][$nx])){
                        continue;
                    }

                    $visited[$ny][$nx] = true;
                    $queue[] = [$nx, $ny];
                }
            }

            $boxW = $maxX - $minX + 1;
            $boxH = $maxY - $minY + 1;
            $density = $pixelsEncre / max(1, $boxW * $boxH);
            $aspect = $boxW / max(1, $boxH);

            if(
                $pixelsEncre < 80 ||
                $boxW < intval($largeur * 0.08) ||
                $boxH < 18 ||
                $density > 0.65 ||
                $aspect < 1.4
            ){
                continue;
            }

            $score = $pixelsEncre + ($boxW * 1.5) - ($density * 120);

            if(!$best || $score > $best['score']){
                $best = [
                    'score' => $score,
                    'minX' => $minX,
                    'minY' => $minY,
                    'maxX' => $maxX,
                    'maxY' => $maxY
                ];
            }
        }
    }

    if(!$best){
        return null;
    }

    $padding = 30;
    $cropX = max(0, $best['minX'] - $padding);
    $cropY = max(0, $best['minY'] - $padding);
    $cropW = min($largeur - $cropX, ($best['maxX'] - $best['minX']) + ($padding * 2));
    $cropH = min($hauteur - $cropY, ($best['maxY'] - $best['minY']) + ($padding * 2));

    $signature = imagecreatetruecolor($cropW, $cropH);
    imagefill($signature, 0, 0, imagecolorallocate($signature, 255, 255, 255));
    imagecopy($signature, $im, 0, 0, $cropX, $cropY, $cropW, $cropH);

    imagefilter($signature, IMG_FILTER_GRAYSCALE);
    imagefilter($signature, IMG_FILTER_CONTRAST, -80);

    ob_start();
    imagepng($signature);
    $data = ob_get_clean();

    file_put_contents(__DIR__ . "/debug_signature.png", $data);

    return $data;
}

function extraireZoneSignature($filePath){
    if(!file_exists($filePath)){
        return null;
    }

    $zoneManuscrite = extraireZoneSignatureManuscrite($filePath);

    if($zoneManuscrite){
        return $zoneManuscrite;
    }

    $im = chargerImageDocument($filePath);

    if(!$im){
        return null;
    }

    imagefilter($im, IMG_FILTER_GRAYSCALE);
    imagefilter($im, IMG_FILTER_CONTRAST, -60);

    $largeur = imagesx($im);
    $hauteur = imagesy($im);

    $scanY = intval($hauteur * 0.45);
    $zoneW = max(80, intval($largeur * 0.32));
    $zoneH = max(45, intval($hauteur * 0.18));
    $stepX = max(20, intval($zoneW / 4));
    $stepY = max(15, intval($zoneH / 4));

    $best = [
        'score' => 0,
        'x' => intval($largeur * 0.55),
        'y' => intval($hauteur * 0.75),
        'w' => min($zoneW, intval($largeur * 0.35)),
        'h' => min($zoneH, intval($hauteur * 0.18))
    ];

    for($y = $scanY; $y <= $hauteur - $zoneH; $y += $stepY){
        for($x = 0; $x <= $largeur - $zoneW; $x += $stepX){
            $density = compterPixelsSignature($im, $x, $y, $zoneW, $zoneH);

            if($density > $best['score'] && $density < 0.45){
                $best = [
                    'score' => $density,
                    'x' => $x,
                    'y' => $y,
                    'w' => $zoneW,
                    'h' => $zoneH
                ];
            }
        }
    }

    if($best['score'] < 0.01){
        return null;
    }

    $signature = imagecreatetruecolor($best['w'], $best['h']);
    imagecopy(
        $signature,
        $im,
        0,
        0,
        $best['x'],
        $best['y'],
        $best['w'],
        $best['h']
    );

    imagefilter($signature, IMG_FILTER_GRAYSCALE);
    imagefilter($signature, IMG_FILTER_CONTRAST, -80);

    ob_start();
    imagepng($signature);
    $data = ob_get_clean();

    file_put_contents(__DIR__ . "/debug_signature.png", $data);

    return $data;
}
function chargerImageDocument($filePath){

    $info = mime_content_type($filePath);

    /*
    |--------------------------------------------------------------------------
    | PDF
    |--------------------------------------------------------------------------
    */

    if($info == 'application/pdf'){

        $output =
            sys_get_temp_dir()
            . "/pdf_"
            . uniqid()
            . ".png";

        $imagick = new Imagick();

        $imagick->setResolution(200,200);

        $imagick->readImage($filePath."[0]");

        $imagick->setImageFormat("png");

        $imagick->writeImage($output);

        return imagecreatefrompng($output);
    }

    /*
    |--------------------------------------------------------------------------
    | IMAGES
    |--------------------------------------------------------------------------
    */

    switch($info){

        case 'image/jpeg':
            return imagecreatefromjpeg($filePath);

        case 'image/png':
            return imagecreatefrompng($filePath);

        case 'image/webp':
            return imagecreatefromwebp($filePath);

        default:
            return null;
    }
}

function normalizeImageToPng($binary){

    if(!$binary){
        return null;
    }

    $im = imagecreatefromstring($binary);

    if(!$im){
        return null;
    }

    imagefilter($im, IMG_FILTER_GRAYSCALE);

    imagefilter($im, IMG_FILTER_CONTRAST, -80);

    ob_start();

    imagepng($im);

    return ob_get_clean();
}
function verifierSignatureDocument($tmpFile, $texte = '', $strict = false){

    $imageRef =
        normalizeImageToPng(
            getSignatureOrdreImage()
        );

    $imageOCR =
        extraireZoneSignature($tmpFile);

    if(!$imageRef){
        return 0;
    }

    if(!$imageOCR){

        if(verifierSignature($texte)){
            if($strict){
                return 0;
            }

            return 65;
        }

        return 0;
    }

    $similarity =
        compareImages(
            $imageOCR,
            $imageRef
        );

    return $similarity;
}

function verifierSignatureOrdreAutorisee($tmpFile){
    $imageOCR = extraireZoneSignature($tmpFile);

    if(!$imageOCR){
        return 0;
    }

    $meilleureSimilarite = 0;
    $imagesReference = getSignaturesOrdreImages();

    foreach($imagesReference as $imageReference){
        $imageRef = normalizeImageToPng($imageReference);

        if(!$imageRef){
            continue;
        }

        $similarite = compareSignatures($imageOCR, $imageRef);

        if($similarite > $meilleureSimilarite){
            $meilleureSimilarite = $similarite;
        }
    }

    return round($meilleureSimilarite, 2);
}

function chargerExcel($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();

    $data = [];
    $mapping = [];
    $headerRow = 1;

    foreach ($sheet->getRowIterator() as $rowIndex => $row) {
        if($rowIndex > 10) break;

        $candidate = [];
        $i = 0;

        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(false);

        foreach ($cellIterator as $cell) {
            $col = nettoyerColonne($cell->getValue());

            if(preg_match('/ref|reference|facture|piece|numero|num/', $col)){
                $candidate['ref'] = $i;
            }

            if(preg_match('/montant|ttc|total|paiement|valeur/', $col)){
                $candidate['montant'] = $i;
            }

            $i++;
        }

        if(isset($candidate['ref']) && isset($candidate['montant'])){
            $mapping = $candidate;
            $headerRow = $rowIndex;
            break;
        }
    }

    $refIndex = $mapping['ref'] ?? 1;
    $montantIndex = $mapping['montant'] ?? 4;

    foreach ($sheet->getRowIterator() as $row) {

        if($row->getRowIndex() <= $headerRow){
            continue;
        }

        $cells = [];

        foreach ($row->getCellIterator() as $cell) {
            $cells[] = $cell->getValue();
        }

        // sécurisation
        if(!isset($cells[$refIndex]) || !isset($cells[$montantIndex])) continue;

        $ref = strtoupper(trim($cells[1]));      // colonne Référence
        $montant = $cells[4];                    // colonne 5 (index 4)

        $ref = normaliserReference($cells[$refIndex]);
        $montant = $cells[$montantIndex];
        $montant = normaliserMontant($montant);

        if($ref != '' && $montant != 0){
            $data[$ref] = $montant;
        }
    }

    return $data;
}

function normaliserDateTresorerie($date){

    if(!$date) return null;

    if($date instanceof DateTimeInterface){
        return $date->format('Y-m-d');
    }

    // si Excel donne un nombre (date Excel)
    if(is_numeric($date)){
        return date('Y-m-d', \PhpOffice\PhpSpreadsheet\Shared\Date::excelToTimestamp($date));
    }

    $date = trim($date);
    $date = str_replace(['/', '.'], '-', $date);

    $formats = ['d-m-Y', 'Y-m-d', 'm-d-Y', 'd-m-y', 'd/m/Y', 'Y/m/d', 'm/d/Y'];

    foreach ($formats as $format) {
        $d = DateTime::createFromFormat($format, $date);
        if ($d && $d->format($format) === $date) {
            return $d->format('Y-m-d');
        }
    }

    return null; 
}

function normaliserRefTresorerie($ref){
    $ref = strtoupper($ref);
    $ref = preg_replace('/[^A-Z0-9]/', '', $ref);
    return $ref;
}

function normaliserMontantTresorerie($m){
    return round(normaliserMontant($m), 2);
}
function detecterColonnes($sheet){

    $mapping = [];

    // Lire la première ligne (header)
    $row = $sheet->getRowIterator()->current();

    $headers = [];

    foreach ($row->getCellIterator() as $cell) {
        $headers[] = strtolower(trim($cell->getValue()));
    }

    // Analyse des colonnes
    foreach ($headers as $i => $col) {

        // DATE
        if(preg_match('/date|jour|operation/', $col)){
            $mapping['date'] = $i;
        }

        // REFERENCE
        if(preg_match('/ref|reference|facture|piece|référence|numero/', $col)){
            $mapping['ref'] = $i;
        }

        // LIBELLE (fallback si pas de ref)
        if(preg_match('/libelle|description|motif/', $col)){
            $mapping['libelle'] = $i;
        }

        // DEBIT
        if(preg_match('/debit|débit|sortie/', $col)){
            $mapping['debit'] = $i;
        }

        // CREDIT
        if(preg_match('/credit|crédit|entrée/', $col)){
            $mapping['credit'] = $i;
        }

        // MONTANT GLOBAL
        if(preg_match('/montant|ttc|total|montant ttc/', $col)){
            $mapping['montant'] = $i;
        }
    }

    return $mapping;
}

function detecterColonnesTresorerieRobuste($sheet){

    $mapping = [];
    $bestCount = 0;

    foreach ($sheet->getRowIterator() as $rowIndex => $row) {
        if($rowIndex > 10) break;

        $candidate = [];
        $i = 0;

        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(false);

        foreach ($cellIterator as $cell) {
            $col = nettoyerColonne($cell->getValue());
            $compact = str_replace(' ', '', $col);

            if(preg_match('/date|jour/', $compact)){
                $candidate['date'] = $i;
            }

            if(
                preg_match('/ref|reference|rfrence|facture|piece|numero|num/', $compact) ||
                str_contains($compact, 'inv') ||
                str_contains($compact, 'trx')
            ){
                $candidate['ref'] = $i;
            }

            if(preg_match('/libell|lbell|description|motif|designation|operation|tiers|client|fournisseur/', $compact)){
                $candidate['libelle'] = $i;
            }

            if(preg_match('/debit|dbit|sortie|decaissement|dcaissement|depense|dpense|retrait|charge|paiement/', $compact)){
                $candidate['debit'] = $i;
            }

            if(preg_match('/credit|crdit|entree|entre|encaissement|recette|versement|depot|reglement|rglement/', $compact)){
                $candidate['credit'] = $i;
            }

            if(preg_match('/montant|ttc|total|valeur|somme|amount/', $compact)){
                $candidate['montant'] = $i;
            }

            $i++;
        }

        $count = count($candidate);
        if($count > $bestCount){
            $candidate['_header_row'] = $rowIndex;
            $mapping = $candidate;
            $bestCount = $count;
        }

        if(isset($candidate['date']) && (isset($candidate['ref']) || isset($candidate['libelle'])) && (isset($candidate['montant']) || isset($candidate['debit']) || isset($candidate['credit']))){
            $candidate['_header_row'] = $rowIndex;
            return $candidate;
        }
    }

    return $mapping;
}

function chargerExcelTresorerie($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();

    $mapping = detecterColonnesTresorerieRobuste($sheet);

    // sécurité minimum
    if(!isset($mapping['date'])){
        return [];
    }

    // fallback si pas de référence
    if(!isset($mapping['ref']) && isset($mapping['libelle'])){
        $mapping['ref'] = $mapping['libelle'];
    }

    $data = [];
    $first = true;

    foreach ($sheet->getRowIterator() as $row) {

        // ignorer header
        if($row->getRowIndex() <= ($mapping['_header_row'] ?? 1)){
            $first = false;
            continue;
        }

        $cells = [];

        foreach ($row->getCellIterator() as $cell) {
            $cells[] = $cell->getValue();
        }

        $date = $cells[$mapping['date']] ?? '';
        $ref  = strtoupper(trim((string)($cells[$mapping['ref']] ?? '')));

        // nettoyage référence
        $ref = normaliserRefTresorerie($ref);
        if($ref === ''){
            $ref = 'MOUVEMENT';
        }

        $montant = 0;

        // CREDIT prioritaire
        if(isset($mapping['credit'])){
            $val = $cells[$mapping['credit']] ?? 0;
            $val = normaliserMontant($val);

            if($val != 0){
                $montant = abs($val);
            }
        }

        // DEBIT
        if($montant == 0 && isset($mapping['debit'])){
            $val = $cells[$mapping['debit']] ?? 0;
            $val = normaliserMontant($val);

            if($val != 0){
                $montant = abs($val);
            }
        }

        // MONTANT simple
        if($montant == 0 && isset($mapping['montant'])){
            $val = $cells[$mapping['montant']] ?? 0;
            $montant = abs(normaliserMontant($val));
        }

        if(!$date || !$ref || $montant == 0) continue;

        $date = normaliserDateTresorerie($date);
        if(!$date) continue;

        $montant = normaliserMontantTresorerie($montant);

        $key = $date . "|" . $ref;

        if(!isset($data[$key])){
            $data[$key] = 0;
        }

        $data[$key] += $montant;
    }

    return $data;
}
function extraireReference($text){

    $text = strtoupper($text);
    $text = strtr($text, [
        'O' => '0',
        'I' => '1',
        'L' => '1'
    ]);

    // Cherche formats complets type SG-2024-025
    if(preg_match('/[A-Z0-9]{2,5}[- ]?\d{4}[- ]?\d{3,6}/', $text, $m)){
        return str_replace(' ', '-', trim($m[0]));
    }

    // fallback facture n°
    if(preg_match('/facture\s*n[°o]\s*[:\-]?\s*([a-z0-9\-]+)/i', $text, $m)){
        return strtoupper(trim($m[1]));
    }

    return null;
}
function extraireMontantErreur($text){

    $text = strtolower($text);

    // priorité : total ttc
    if(preg_match('/total\s*ttc\s*[:\-]?\s*(\d{1,3}(?:[ .]\d{3})*(?:[.,]\d{2}))/i', $text, $m)){
        return floatval(str_replace([' ', ','], ['', '.'], $m[1]));
    }

    // fallback : montant le plus grand
    preg_match_all('/\d{1,3}(?:[ .]\d{3})*(?:[.,]\d{2})/', $text, $matches);

    if(!empty($matches[0])){

        $vals = [];

        foreach($matches[0] as $v){
            $v = str_replace([' ', '.'], ['', ''], $v);
            $vals[] = floatval(str_replace(',', '.', $v));
        }

        return max($vals);
    }

    return 0;
}
function extraireReferencesEtMontants($excelText){
    $pattern = '/(FAC[- ]?\d{4}[- ]?\d+)\s*[:\-]?\s*(\d+[.,]\d{2})/i';
    $result = [];
    if(preg_match_all($pattern, $excelText, $matches, PREG_SET_ORDER)){
        foreach($matches as $m){
            $ref = trim($m[1]);
            $montant = floatval(str_replace(',', '.', $m[2]));
            $result[$ref] = $montant;
        }
    }
    return $result; // tableau associatif
}

function nettoyerOCR($text){
    return strtolower(
        preg_replace('/\s+/', ' ', trim($text))
    );
}
function normaliserReference($ref){
    return strtoupper(
        preg_replace('/[^A-Z0-9]/', '', $ref)
    );
}

function normaliserMontant($val){
    if($val === null) return 0;

    $val = trim((string)$val);
    $val = str_replace(["\xc2\xa0", ' ', '€', 'â‚¬'], '', $val);

    $commaPos = strrpos($val, ',');
    $dotPos = strrpos($val, '.');

    if($commaPos !== false && $dotPos !== false){
        if($commaPos > $dotPos){
            $val = str_replace('.', '', $val);
            $val = str_replace(',', '.', $val);
        }else{
            $val = str_replace(',', '', $val);
        }
    }elseif($commaPos !== false){
        $val = str_replace(',', '.', $val);
    }elseif(substr_count($val, '.') > 1){
        $lastDot = strrpos($val, '.');
        $val = str_replace('.', '', substr($val, 0, $lastDot)) . substr($val, $lastDot);
    }

    return floatval($val);
}

function regrouperParDate($data){

    $result = [];

    foreach($data as $ligne){

        $parts = explode("|", $ligne);

        if(count($parts) < 3){
            continue;
        }

        $date = normaliserDate($parts[0]);
        $ref = $parts[1];
        $montant = normaliserMontant($parts[2]);

        if(!$date){
            continue;
        }

        if(!isset($result[$date])){
            $result[$date] = 0;
        }

        $result[$date] += $montant;
    }

    return $result;
}
function detecterEcartsParDate($suivi, $autreSource, $seuil = 1){

    $ecarts = [];

    foreach($suivi as $date => $montantSuivi){

        $montantAutre = $autreSource[$date] ?? 0;

        $diff = abs($montantSuivi - $montantAutre);

        if($diff > $seuil){
            $ecarts[$date] = [
                'suivi' => $montantSuivi,
                'autre' => $montantAutre,
                'ecart' => $diff
            ];
        }
    }

    return $ecarts;
}
function regrouperParPeriode($data, $type){

    $result = [];

    foreach($data as $key => $montant){

        list($date, $ref) = explode('|', $key);

        $annee = substr($date, 0, 4);
        $mois  = intval(substr($date, 5, 2));

        switch($type){

            case "mensuel":
                $periode = "$annee-" . str_pad($mois, 2, '0', STR_PAD_LEFT);
            break;

            case "trimestriel":
                $trimestre = ceil($mois / 3);
                $periode = "$annee-T$trimestre";
            break;

            case "semestriel":
                $semestre = ($mois <= 6) ? 1 : 2;
                $periode = "$annee-S$semestre";
            break;

            default:
                $periode = "$annee-$mois";
        }

        if(!isset($result[$periode])){
            $result[$periode] = 0;
        }

        $result[$periode] += $montant;
    }

    return $result;
}
function normaliserTexteDepass($txt){
    $txt = strtolower(trim($txt));
    $txt = preg_replace('/[^a-z0-9 ]/', '', $txt);
    return $txt;
}
function chargerBudgetParPoste($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();
    $mapping = detecterColonnesBudgetRobuste($sheet);

    $data = [];
    $first = true;

    foreach ($sheet->getRowIterator() as $row){

        if($row->getRowIndex() <= ($mapping['_header_row'] ?? 1)){ $first = false; continue; }

        $cells = [];
        foreach ($row->getCellIterator() as $cell){
            $cells[] = $cell->getValue();
        }

        $posteIndex = $mapping['poste'] ?? 1;
        $montantIndex = $mapping['montant'] ?? 2;

        $poste   = $cells[$posteIndex] ?? '';
        $montant = $cells[$montantIndex] ?? '';

        if(!$poste || !$montant) continue;

        $poste   = normaliserTexteDepass($poste);
        $montant = normaliserMontant($montant);

        if(!isset($data[$poste])){
            $data[$poste] = 0;
        }

        $data[$poste] += $montant;
    }

    return $data;
}
function chargerDepensesParPoste($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();
    $mapping = detecterColonnesBudgetRobuste($sheet);

    $data = [];
    $first = true;

    foreach ($sheet->getRowIterator() as $row){

        if($row->getRowIndex() <= ($mapping['_header_row'] ?? 1)){ $first = false; continue; }

        $cells = [];
        foreach ($row->getCellIterator() as $cell){
            $cells[] = $cell->getValue();
        }

        $libelleIndex = $mapping['poste'] ?? 2;
        $montantIndex = $mapping['montant'] ?? 3;

        $libelle = $cells[$libelleIndex] ?? '';
        $montant = $cells[$montantIndex] ?? '';

        if(!$libelle || !$montant) continue;

        $libelle = normaliserTexteDepass($libelle);
        $montant = normaliserMontant($montant);

        if(!isset($data[$libelle])){
            $data[$libelle] = 0;
        }

        $data[$libelle] += $montant;
    }

    return $data;
}
function chargerBudgetExcel($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();

    $budgetNet = 0;

    foreach ($sheet->getRowIterator() as $row) {

        $cells = [];

        foreach ($row->getCellIterator() as $cell) {
            $cells[] = (string)($cell->getValue() ?? '');
        }

        //  chercher dans toute la ligne
        foreach ($cells as $index => $cellValue) {

            $value = strtolower(trim($cellValue));

            if(str_contains($value, 'total budget')){

                //  prendre la cellule juste à droite
                $val = $cells[$index + 1] ?? '';

                $val = str_replace(['€',' ', ','], ['', '', '.'], $val);

                if(is_numeric($val)){
                    return floatval($val);
                }
            }
        }
    }

    return 0;
}
function chargerResultatExcel($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();

    foreach ($sheet->getRowIterator() as $row) {

        $cells = [];

        foreach ($row->getCellIterator() as $cell) {
            $cells[] = (string)($cell->getValue() ?? '');
        }

        // parcourir toute la ligne
        foreach ($cells as $index => $cellValue){

            $value = strtolower(trim($cellValue));

            // détecter "résultat net"
            if(str_contains($value, 'résultat net') || str_contains($value, 'resultat net')){

                // chercher le montant dans la ligne (souvent à droite)
                foreach(array_reverse($cells) as $val){

                    $val = str_replace(['€',' ', ','], ['', '', '.'], $val);

                    if(is_numeric($val)){
                        return floatval($val);
                    }
                }
            }
        }
    }

    return 0; // si non trouvé
}
function chargerBudgetExcelRobuste($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();

    foreach ($sheet->getRowIterator() as $row) {
        $cells = [];

        foreach ($row->getCellIterator() as $cell) {
            $cells[] = (string)($cell->getValue() ?? '');
        }

        foreach ($cells as $cellValue) {
            $value = nettoyerColonne($cellValue);

            if((str_contains($value, 'total') && str_contains($value, 'budget')) || str_contains($value, 'budget previsionnel')){
                foreach(array_reverse($cells) as $val){
                    $montant = normaliserMontant($val);
                    if($montant != 0){
                        return $montant;
                    }
                }
            }
        }
    }

    $mapping = detecterColonnesBudgetRobuste($sheet);
    if(!isset($mapping['montant'])){
        return 0;
    }

    $total = 0;
    foreach ($sheet->getRowIterator() as $row) {
        if($row->getRowIndex() <= ($mapping['_header_row'] ?? 1)) continue;

        $cells = [];
        $cellIterator = $row->getCellIterator();
        $cellIterator->setIterateOnlyExistingCells(false);

        foreach ($cellIterator as $cell) {
            $cells[] = $cell->getValue();
        }

        $total += normaliserMontant($cells[$mapping['montant']] ?? 0);
    }

    return $total;
}

function chargerResultatExcelRobuste($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();

    foreach ($sheet->getRowIterator() as $row) {
        $cells = [];

        foreach ($row->getCellIterator() as $cell) {
            $cells[] = (string)($cell->getValue() ?? '');
        }

        foreach ($cells as $cellValue) {
            $value = nettoyerColonne($cellValue);

            if(str_contains($value, 'resultat net') || str_contains($value, 'solde net') || str_contains($value, 'benefice') || str_contains($value, 'perte')){
                foreach(array_reverse($cells) as $val){
                    $montant = normaliserMontant($val);
                    if($montant != 0){
                        return $montant;
                    }
                }
            }
        }
    }

    $mapping = detecterColonnesBudgetRobuste($sheet);
    if(!isset($mapping['montant'])){
        return 0;
    }

    $total = 0;
    foreach ($sheet->getRowIterator() as $row) {
        if($row->getRowIndex() <= ($mapping['_header_row'] ?? 1)) continue;

        $cells = [];
        foreach ($row->getCellIterator() as $cell) {
            $cells[] = $cell->getValue();
        }

        $total += normaliserMontant($cells[$mapping['montant']] ?? 0);
    }

    return $total;
}

function extraireTotalBudget($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();

    foreach ($sheet->getRowIterator() as $row) {

        $cells = [];
        foreach ($row->getCellIterator() as $cell) {
            $cells[] = trim($cell->getValue());
        }

        $line = strtolower(implode(" ", $cells));

        // chercher TOTAL ou RESULTAT NET
        if(str_contains($line, "total") || str_contains($line, "résultat net") || str_contains($line, "resultat net")){

            // dernier chiffre de la ligne
            foreach(array_reverse($cells) as $val){
                $val = str_replace(['€',' ', ','], ['', '', '.'], $val);
                if(is_numeric($val)){
                    return floatval($val);
                }
            }
        }
    }

    return 0;
}
function analyserAllocationRessources($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();

    $totalCritique = 0;
    $totalNonCritique = 0;

    $depensesCritiques = [
        'salaire','salaires','loyer','loyers',
        'charges','impot','taxe','energie'
    ];

    $depensesNonCritiques = [
        'marketing','formation','divers',
        'fournitures','maintenance'
    ];

    foreach ($sheet->getRowIterator() as $row) {

        $cells = [];

        foreach ($row->getCellIterator() as $cell) {
            $cells[] = strtolower(trim((string)$cell->getValue()));
        }

        //  LIBELLÉ = COLONNE C (index 2)
        $label = $cells[2] ?? '';

        //  MONTANT = dernière colonne
        $montant = 0;

        foreach(array_reverse($cells) as $val){
            $val = str_replace(['€',' ', ','], ['', '', '.'], $val);
            if(is_numeric($val)){
                $montant = floatval($val);
                break;
            }
        }

        if($montant == 0 || $label == '') continue;

        //  classification
        foreach($depensesCritiques as $mot){
            if(str_contains($label, $mot)){
                $totalCritique += $montant;
                continue 2;
            }
        }

        foreach($depensesNonCritiques as $mot){
            if(str_contains($label, $mot)){
                $totalNonCritique += $montant;
                continue 2;
            }
        }
    }

    return [
        "critique" => $totalCritique,
        "non_critique" => $totalNonCritique
    ];
}

function analyserAllocationRessourcesRobuste($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();
    $mapping = detecterColonnesBudgetRobuste($sheet);

    $totalCritique = 0;
    $totalNonCritique = 0;

    $depensesCritiques = [
        'salaire','salaires','loyer','loyers',
        'charges','impot','impots','taxe','taxes','energie',
        'electricite','eau','assurance','fournisseur'
    ];

    $depensesNonCritiques = [
        'marketing','formation','divers','fournitures',
        'maintenance','publicite','communication','voyage',
        'reception','cadeau','evenement'
    ];

    foreach ($sheet->getRowIterator() as $row) {
        if($row->getRowIndex() <= ($mapping['_header_row'] ?? 1)) continue;

        $cells = [];
        foreach ($row->getCellIterator() as $cell) {
            $cells[] = (string)$cell->getValue();
        }

        $labelIndex = $mapping['poste'] ?? 2;
        $montantIndex = $mapping['montant'] ?? null;
        $label = nettoyerTexte($cells[$labelIndex] ?? '');

        $montant = 0;
        if($montantIndex !== null){
            $montant = normaliserMontant($cells[$montantIndex] ?? 0);
        }else{
            foreach(array_reverse($cells) as $val){
                $montant = normaliserMontant($val);
                if($montant != 0) break;
            }
        }

        if($montant == 0 || $label == '') continue;

        foreach($depensesCritiques as $mot){
            if(str_contains($label, $mot)){
                $totalCritique += $montant;
                continue 2;
            }
        }

        foreach($depensesNonCritiques as $mot){
            if(str_contains($label, $mot)){
                $totalNonCritique += $montant;
                continue 2;
            }
        }
    }

    return [
        "critique" => $totalCritique,
        "non_critique" => $totalNonCritique
    ];
}

function chargerPrevisionAuto($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();

    $mapping = detecterColonnesBudgetRobuste($sheet);

    if(!isset($mapping['poste']) || !isset($mapping['montant'])){
        return [];
    }

    $data = [];
    $first = true;

    foreach ($sheet->getRowIterator() as $row) {

        // ignorer header
        if($row->getRowIndex() <= ($mapping['_header_row'] ?? 1)){
            $first = false;
            continue;
        }

        $cells = [];

        foreach ($row->getCellIterator() as $cell) {
            $cells[] = trim((string)$cell->getValue());
        }

        $poste = nettoyerTexte($cells[$mapping['poste']] ?? '');
        $montant = $cells[$mapping['montant']] ?? 0;

        // nettoyage montant
        $montant = normaliserMontant($montant);

        if(!$poste || $montant == 0) continue;

        $data[$poste] = $montant;
    }

    return $data;
}
function chargerReelAuto($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();

    $mapping = detecterColonnesBudgetRobuste($sheet);

    if(!isset($mapping['poste']) || !isset($mapping['montant'])){
        return [];
    }

    $data = [];
    $first = true;

    foreach ($sheet->getRowIterator() as $row) {

        if($row->getRowIndex() <= ($mapping['_header_row'] ?? 1)){
            $first = false;
            continue;
        }

        $cells = [];

        foreach ($row->getCellIterator() as $cell) {
            $cells[] = trim((string)$cell->getValue());
        }

        $poste = nettoyerTexte($cells[$mapping['poste']] ?? '');
        $montant = $cells[$mapping['montant']] ?? 0;

        $montant = normaliserMontant($montant);

        if(!$poste || $montant == 0) continue;

        $data[$poste] = $montant;
    }

    return $data;
}
function analyserPrevisions($prevision, $reel){

    $resultats = [];

    foreach($prevision as $poste => $prevu){

        $r = $reel[$poste] ?? 0;

        if($prevu == 0){
            if($r > 0){
                $resultats[$poste] = [
                    "prevu" => $prevu,
                    "reel" => $r,
                    "ecart" => $r,
                    "pct" => 100
                ];
            }
            continue;
        }

        $ecart = $r - $prevu;
        $pct = ($ecart / $prevu) * 100;

        $resultats[$poste] = [
            "prevu" => $prevu,
            "reel" => $r,
            "ecart" => $ecart,
            "pct" => $pct
        ];
    }

    foreach($reel as $poste => $r){
        if(!isset($prevision[$poste]) && $r > 0){
            $resultats[$poste] = [
                "prevu" => 0,
                "reel" => $r,
                "ecart" => $r,
                "pct" => 100
            ];
        }
    }

    return $resultats;
}
function calculScorePrevision($resultats){

    $total = count($resultats);
    $erreurs = 0;

    foreach($resultats as $r){
        if(abs($r['pct']) > 20){
            $erreurs++;
        }
    }

    $score = $total - $erreurs;

    return [$score, $total];
}
function nettoyerColonne($text){
    $text = strtolower((string)$text);

    // enlever accents
    $text = iconv('UTF-8', 'ASCII//TRANSLIT', $text);

    // enlever caractères spéciaux
    $text = preg_replace('/[^a-z0-9 ]/', ' ', $text);
    $text = preg_replace('/\s+/', ' ', $text);

    return trim($text);
}

function detecterColonnesBudget($sheet){

    $mapping = [];

    $firstRow = $sheet->getRowIterator()->current();
    $cells = [];

    foreach ($firstRow->getCellIterator() as $cell) {
        $cells[] = nettoyerColonne($cell->getValue());
    }

    foreach($cells as $i => $col){

        // 🔥 LIBELLE (plus flexible)
        if(
            str_contains($col, 'libell') ||
            str_contains($col, 'poste') ||
            str_contains($col, 'rubrique') ||
            str_contains($col, 'categorie') ||
            str_contains($col, 'category') ||
            str_contains($col, 'compte') ||
            str_contains($col, 'depense') ||
            str_contains($col, 'designation') ||
            str_contains($col, 'description')
        ){
            $mapping['libelle'] = $i;
            $mapping['poste'] = $i;
        }

        // MONTANT
        if(
            str_contains($col, 'montant') ||
            str_contains($col, 'total')
        ){
            $mapping['montant'] = $i;
        }
    }

    return $mapping;
}

function detecterColonnesBudgetRobuste($sheet){

    $mapping = [];
    $bestCount = 0;

    foreach ($sheet->getRowIterator() as $rowIndex => $row) {
        if($rowIndex > 10) break;

        $candidate = [];
        $i = 0;

        foreach ($row->getCellIterator() as $cell) {
            $col = nettoyerColonne($cell->getValue());

            if(
                str_contains($col, 'libell') ||
                str_contains($col, 'poste') ||
                str_contains($col, 'rubrique') ||
                str_contains($col, 'categorie') ||
                str_contains($col, 'category') ||
                str_contains($col, 'compte') ||
                str_contains($col, 'depense') ||
                str_contains($col, 'designation') ||
                str_contains($col, 'description')
            ){
                $candidate['libelle'] = $i;
                $candidate['poste'] = $i;
            }

            if(
                str_contains($col, 'montant') ||
                str_contains($col, 'budget') ||
                str_contains($col, 'prevu') ||
                str_contains($col, 'prevision') ||
                str_contains($col, 'reel') ||
                str_contains($col, 'realise') ||
                str_contains($col, 'total') ||
                str_contains($col, 'valeur')
            ){
                $candidate['montant'] = $i;
            }

            $i++;
        }

        $count = count($candidate);
        if($count > $bestCount){
            $candidate['_header_row'] = $rowIndex;
            $mapping = $candidate;
            $bestCount = $count;
        }

        if((isset($candidate['poste']) || isset($candidate['libelle'])) && isset($candidate['montant'])){
            $candidate['_header_row'] = $rowIndex;
            return $candidate;
        }
    }

    return $mapping;
}
function chargerDepenses($filePath){

    $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();

    $mapping = detecterColonnesBudgetRobuste($sheet);

    if(!isset($mapping['montant']) || !isset($mapping['libelle'])){
        return [];
    }

    $data = [];
    $first = true;

    foreach ($sheet->getRowIterator() as $row) {

        if($row->getRowIndex() <= ($mapping['_header_row'] ?? 1)){
            $first = false;
            continue;
        }

        $cells = [];
        foreach ($row->getCellIterator() as $cell) {
            $cells[] = $cell->getValue();
        }

        $libelle = $cells[$mapping['libelle']] ?? '';
        $montant = $cells[$mapping['montant']] ?? 0;

        $montant = floatval(str_replace([',',' '], ['.',''], $montant));

        if(!$libelle || $montant == 0) continue;

        $data[] = [
            "libelle" => normaliserTexte($libelle),
            "montant" => $montant
        ];
    }

    return $data;
}

function chargerJustificatifsImages($files){

    $data = [];

    foreach($files['tmp_name'] as $i => $tmp){

        if(!$tmp) continue;

        $name = $files['name'][$i];

        //  OCR (ou fallback)
       $texte = shell_exec("\"C:\\Program Files\\Tesseract-OCR\\tesseract.exe\" \"$tmp\" stdout -l fra 2>&1");

        if(!$texte){
            $texte = $name; // fallback
        }

        // extraction montant simple
       // 1. Chercher "TOTAL TTC" en priorité
if(preg_match('/total\s*ttc[^0-9]*([\d\s.,]+)/i', $texte, $m)){
    $montant = floatval(str_replace([' ', ','], ['', '.'], $m[1]));
}
else{

    // 2. Sinon prendre le PLUS GRAND montant (fallback)
    preg_match_all('/\d+[.,]\d+/', $texte, $matches);

    $montant = 0;

    foreach($matches[0] as $val){
        $val = floatval(str_replace(',', '.', $val));
        if($val > $montant){
            $montant = $val;
        }
    }
}

        //  NE PAS FILTRER
        $data[] = [
            "texte" => strtolower($texte),
            "montant" => $montant
        ];
    }

    return $data;
}
function nettoyerTexte($txt){
    $txt = strtolower($txt);
    $txt = iconv('UTF-8', 'ASCII//TRANSLIT', $txt);
    $txt = preg_replace('/[^a-z0-9 ]/', ' ', $txt);
    $txt = preg_replace('/\s+/', ' ', $txt);
    return trim($txt);
}

function pieceExisteDansExcel($justif, $depenses){

    $texteOCR = nettoyerTexte($justif['texte']);

    foreach($depenses as $dep){

        //  1. comparaison montant
        if(abs($dep['montant'] - $justif['montant']) > 1){
            continue;
        }

        //  2. comparaison libellé
        $libelle = nettoyerTexte($dep['libelle']);

        // ✔ correspondance directe
        if(str_contains($texteOCR, $libelle)){
            return true;
        }

        // ✔ correspondance par mots
        $mots = explode(" ", $libelle);
        $score = 0;

        foreach($mots as $mot){
            if(strlen($mot) > 3 && str_contains($texteOCR, $mot)){
                $score++;
            }
        }

        $motsSignificatifs = array_filter($mots, fn($mot) => strlen($mot) > 3);
        $minimum = min(2, max(1, count($motsSignificatifs)));

        if($score >= $minimum){
            return true;
        }

        // ✔ fallback similarité (mais sur texte réduit)
        similar_text($libelle, substr($texteOCR, 0, 200), $pct);

        if($pct > 70){
            return true;
        }
    }

    return false;
}
function faireOCR($imagePath){

    $outputFile = tempnam(sys_get_temp_dir(), "ocr");

    // commande OCR
    $cmd = "tesseract " . escapeshellarg($imagePath) . " " . escapeshellarg($outputFile) . " 2>&1";

    exec($cmd, $output, $return_var);

    if($return_var !== 0){
        return "";
    }

    $text = file_get_contents($outputFile . ".txt");

    // nettoyage
    unlink($outputFile . ".txt");

    return strtoupper($text);
}
function analyserFraudePaiement($demande, $ordre, $justif){

    $score = 0;
    $max = 3;

    echo "<h3> Analyse fraude paiement</h3>";

    // OCR
    $txtDemande = analyserImage($demande);
    $txtOrdre   = analyserImage($ordre);
    $txtJustif  = analyserImage($justif);

    echo "<pre>--- DEMANDE ---\n$txtDemande</pre>";
    echo "<pre>--- ORDRE ---\n$txtOrdre</pre>";
    echo "<pre>--- JUSTIFICATIF ---\n$txtJustif</pre>";

    // =========================
    // 1. BÉNÉFICIAIRE
    // =========================$b1 = extraireBeneficiaire($txtDemande);
$socDemande = extraireBeneficiaire($txtOrdre);
$socOrdre= extraireBeneficiaire($txtJustif);

    echo "<b>Bénéficiaire demande :</b> $socDemande<br>";
    echo "<b>Bénéficiaire ordre :</b> $socOrdre<br>";

    if($socDemande && $socOrdre){
        $sim = calculSimilarite($socDemande, $socOrdre);
        echo "Similarité bénéficiaire : $sim%<br>";

        if($sim > 60){
            $score++;
            echo "✔ Bénéficiaire cohérent<br>";
        } else {
            echo " Bénéficiaire incohérent<br>";
        }
    }

    // =========================
    // 2. MONTANT
    // =========================
   $mDemande = extraireMontantFiable($txtDemande);
$mOrdre   = extraireMontantFiable($txtOrdre);
$mJustif  = extraireMontantFiable($txtJustif);

    echo "<b>Montant demande :</b> $mDemande<br>";
    echo "<b>Montant ordre :</b> $mOrdre<br>";
    echo "<b>Montant justificatif :</b> $mJustif<br>";

    if(
        abs($mDemande - $mOrdre) < 1 &&
        abs($mDemande - $mJustif) < 1
    ){
        $score++;
        echo " Montant cohérent<br>";
    } else {
        echo " Montant incohérent<br>";
    }

    // =========================
    // 3. JUSTIFICATIF
    // =========================
    if($txtJustif && strlen(trim($txtJustif)) > 20){
        $score++;
        echo " Justificatif présent<br>";
    } else {
        echo " Justificatif absent<br>";
    }

    return [$score, $max];
}
function extraireMontantFiable($text){

    $text = strtolower($text);

    //  1. TOTAL TTC (priorité absolue)
    if(preg_match('/total\s*ttc[^0-9]*([\d\s.,]+)/i', $text, $m)){
        return nettoyerMontant($m[1]);
    }

    //  2. MONTANT PAYÉ
    if(preg_match('/montant\s*(payé|a payer)?[^0-9]*([\d\s.,]+)/i', $text, $m)){
        return nettoyerMontant($m[2]);
    }

    //  3. TOTAL À PAYER
    if(preg_match('/total\s*(a payer|à payer)[^0-9]*([\d\s.,]+)/i', $text, $m)){
        return nettoyerMontant($m[2]);
    }

    //  4. fallback (max mais filtré)
    preg_match_all('/\d+[.,]\d+/', $text, $matches);

    $max = 0;

    foreach($matches[0] as $val){
        $v = nettoyerMontant($val);

        // ignorer petits montants (bruit OCR)
        if($v > $max && $v < 1000000){
            $max = $v;
        }
    }

    return $max;
}
function nettoyerMontant($val){
    $val = str_replace([' ', '€', 'fc'], '', $val);
    $val = str_replace(',', '.', $val);
    return floatval($val);
}
function extraireBeneficiaire($texte){

    $texte = strtolower($texte);

    //  1. PRIORITÉ : "à l’ordre de"
    if(preg_match('/a l[\'’ ]ordre de\s*[:\-]?\s*(.+)/i', $texte, $m)){
        return nettoyerNom($m[1]);
    }

    // 2. "bénéficiaire"
    if(preg_match('/beneficiaire\s*[:\-]?\s*(.+)/i', $texte, $m)){
        return nettoyerNom($m[1]);
    }

    //  3. "entreprise bénéficiaire"
    if(preg_match('/entreprise\s*beneficiaire\s*(.+)/i', $texte, $m)){
        return nettoyerNom($m[1]);
    }

    //  4. fallback : ligne contenant société MAIS PAS client
    if(preg_match('/societe\s*[:\-]?\s*(.+)/i', $texte, $m)){
        $nom = nettoyerNom($m[1]);

        //  exclure payeur
        if(!str_contains($nom, 'dupont')){
            return $nom;
        }
    }

    return null;
}
function nettoyerNom($txt){

    // couper à la fin de ligne
    $txt = explode("\n", $txt)[0];

    // supprimer caractères parasites OCR
    $txt = preg_replace('/[^a-zA-Z0-9\s]/', '', $txt);

    // nettoyer espaces
    $txt = preg_replace('/\s+/', ' ', $txt);

    return trim($txt);
}
function calculNiveau($score, $max){
    $ratio = $score / $max;
echo "Score = $score / $max (ratio = " . ($score/$max) . ")";

    if($ratio == 1) return "Faible";
    if($ratio >= 0.5) return "Moyen";
    return "Élevé";
    
}
