<?php
ob_start();
require('LIBRERIE_TELECHARGE_/fpdf.php');

function txt($text)
{
    return mb_convert_encoding((string)$text, 'ISO-8859-1', 'UTF-8');
}

function postValue($key, $default = '')
{
    return trim((string)($_POST[$key] ?? $default));
}

function cleanPdfText($text)
{
    $text = html_entity_decode((string)$text, ENT_QUOTES, 'UTF-8');
    $text = strip_tags($text);
    $text = preg_replace('/[ \t]+/', ' ', $text);
    $text = preg_replace('/\R{3,}/', "\n\n", $text);

    return trim($text);
}

function levelColor($niveau)
{
    $niveau = strtolower((string)$niveau);

    if(strpos($niveau, 'moyen') !== false){
        return [245, 158, 11];
    }

    if(strpos($niveau, 'elev') !== false || strpos($niveau, 'eleve') !== false){
        return [220, 38, 38];
    }

    return [22, 163, 74];
}

class RiskReportPdf extends FPDF
{
    public function Footer()
    {
        $this->SetY(-18);
        $this->SetDrawColor(226, 232, 240);
        $this->Line(15, $this->GetY(), 195, $this->GetY());
        $this->Ln(3);
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(100, 116, 139);
        $this->Cell(90, 8, txt("Systeme d'evaluation des risques"), 0, 0, 'L');
        $this->Cell(90, 8, txt('Page '.$this->PageNo()), 0, 0, 'R');
    }
}

function sectionTitle($pdf, $title)
{
    $pdf->Ln(8);
    $pdf->SetFont('Arial', 'B', 13);
    $pdf->SetTextColor(15, 23, 42);
    $pdf->Cell(0, 8, txt($title), 0, 1);
    $pdf->SetDrawColor(37, 99, 235);
    $pdf->SetLineWidth(0.6);
    $pdf->Line(15, $pdf->GetY(), 48, $pdf->GetY());
    $pdf->Ln(5);
}

function metricCard($pdf, $x, $y, $w, $label, $value, $accent)
{
    [$r, $g, $b] = $accent;

    $pdf->SetXY($x, $y);
    $pdf->SetFillColor(248, 250, 252);
    $pdf->SetDrawColor(226, 232, 240);
    $pdf->Rect($x, $y, $w, 30, 'DF');

    $pdf->SetFillColor($r, $g, $b);
    $pdf->Rect($x, $y, 3, 30, 'F');

    $pdf->SetXY($x + 8, $y + 6);
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->Cell($w - 12, 6, txt($label), 0, 1);

    $pdf->SetX($x + 8);
    $pdf->SetFont('Arial', 'B', 15);
    $pdf->SetTextColor(15, 23, 42);
    $pdf->Cell($w - 12, 9, txt($value), 0, 1);
}

function infoBox($pdf, $title, $content, $fill = [248, 250, 252])
{
    $content = cleanPdfText($content);

    if($content === ''){
        $content = 'Aucune information disponible.';
    }

    [$r, $g, $b] = $fill;

    sectionTitle($pdf, $title);
    $pdf->SetFillColor($r, $g, $b);
    $pdf->SetDrawColor(226, 232, 240);
    $x = 15;
    $y = $pdf->GetY();
    $w = 180;
    $h = max(22, min(75, 10 + ceil(strlen($content) / 92) * 6));
    $pdf->Rect($x, $y, $w, $h, 'DF');

    $pdf->SetXY($x + 6, $y + 6);
    $pdf->SetFont('Arial', '', 11);
    $pdf->SetTextColor(51, 65, 85);
    $pdf->MultiCell($w - 12, 6, txt($content), 0, 'L');
    $pdf->SetY(max($pdf->GetY(), $y + $h));
}

if(isset($_POST['risque'])){
    $risque = postValue('nom', postValue('risque', 'Risque non precise'));
    $impact = postValue('impact', '0');
    $probabilite = postValue('probabilite', '0');
    $score = postValue('score_final', '0');
    $niveau = postValue('niveau', 'Non defini');
    $recommandation = postValue('recommandation', 'Aucune recommandation disponible.');
    $rapportDetail = postValue('rapport_detail', '');
    $dateRapport = date('d/m/Y');

    $pdf = new RiskReportPdf();
    $pdf->SetMargins(15, 18, 15);
    $pdf->SetAutoPageBreak(true, 22);
    $pdf->AddPage();

    $pdf->SetFillColor(30, 58, 138);
    $pdf->Rect(0, 0, 210, 42, 'F');

    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', 'B', 20);
    $pdf->SetXY(15, 11);
    $pdf->Cell(130, 10, txt("Rapport d'evaluation"), 0, 1);

    $pdf->SetFont('Arial', '', 10);
    $pdf->SetX(15);
    $pdf->Cell(130, 6, txt("Analyse des risques financiers"), 0, 0, 'L');
    $pdf->SetXY(154, 12);
    $pdf->SetFillColor(255, 255, 255);
    $pdf->SetTextColor(30, 58, 138);
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(41, 10, txt($dateRapport), 0, 1, 'C', true);

    $pdf->SetY(52);
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetTextColor(100, 116, 139);
    $pdf->Cell(0, 6, txt('Risque evalue'), 0, 1);
    $pdf->SetFont('Arial', 'B', 17);
    $pdf->SetTextColor(15, 23, 42);
    $pdf->MultiCell(0, 9, txt($risque), 0, 'L');

    $levelRgb = levelColor($niveau);
    [$lr, $lg, $lb] = $levelRgb;

    $pdf->Ln(4);
    $y = $pdf->GetY();
    metricCard($pdf, 15, $y, 42, 'Impact', $impact, [37, 99, 235]);
    metricCard($pdf, 62, $y, 50, 'Probabilite', $probabilite, [14, 165, 233]);
    metricCard($pdf, 117, $y, 36, 'Score', $score, [99, 102, 241]);

    $pdf->SetXY(158, $y);
    $pdf->SetFillColor($lr, $lg, $lb);
    $pdf->Rect(158, $y, 37, 30, 'F');
    $pdf->SetTextColor(255, 255, 255);
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetXY(162, $y + 6);
    $pdf->Cell(29, 6, txt('Niveau'), 0, 1, 'C');
    $pdf->SetFont('Arial', 'B', 13);
    $pdf->SetX(162);
    $pdf->Cell(29, 9, txt($niveau), 0, 1, 'C');

    $pdf->SetY($y + 38);

    if($rapportDetail !== ''){
        infoBox($pdf, 'Details de l analyse', $rapportDetail, [255, 251, 235]);
    }

    infoBox($pdf, 'Recommandation', $recommandation, [239, 246, 255]);

    $pdf->Ln(10);
    $pdf->SetFillColor(241, 245, 249);
    $pdf->SetDrawColor(226, 232, 240);
    $pdf->Rect(15, $pdf->GetY(), 180, 16, 'DF');
    $pdf->SetXY(21, $pdf->GetY() + 4);
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(71, 85, 105);
    $pdf->Cell(168, 7, txt("Document genere automatiquement a partir de l'evaluation enregistree."), 0, 1, 'C');

    ob_clean();
    $pdf->Output("D", "Rapport_Risque.pdf");
    exit;
}
?>
