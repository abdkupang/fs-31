<?php
/**
 * Simple PDF Helper untuk generate laporan
 * Menggunakan FPDF class
 */

class PDF extends FPDF {
    private $title = '';
    private $subtitle = '';
    
    public function setDocumentInfo($title, $subtitle = '') {
        $this->title = $title;
        $this->subtitle = $subtitle;
    }
    
    public function header() {
        $this->SetFont('Arial', 'B', 16);
        $this->SetTextColor(0, 51, 102);
        $this->Cell(0, 10, 'FS 31 Soccer School', 0, 1, 'C');
        
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(100, 100, 100);
        $this->Cell(0, 5, 'Sistem Manajemen Kelas & Penilaian', 0, 1, 'C');
        
        $this->Ln(5);
        
        $this->SetFont('Arial', 'B', 12);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(0, 8, $this->title, 0, 1, 'C');
        
        if ($this->subtitle) {
            $this->SetFont('Arial', '', 10);
            $this->SetTextColor(100, 100, 100);
            $this->Cell(0, 5, $this->subtitle, 0, 1, 'C');
        }
        
        $this->SetDrawColor(200, 200, 200);
        $this->Line(10, $this->GetY() + 3, 200, $this->GetY() + 3);
        $this->Ln(5);
    }
    
    public function footer() {
        $this->SetY(-15);
        $this->SetFont('Arial', '', 8);
        $this->SetTextColor(150, 150, 150);
        $this->Cell(0, 10, 'Generated on ' . date('d/m/Y H:i:s') . ' | Page ' . $this->PageNo(), 0, 0, 'C');
    }
    
    public function sectionTitle($title) {
        $this->SetFont('Arial', 'B', 11);
        $this->SetTextColor(0, 51, 102);
        $this->SetFillColor(230, 240, 250);
        $this->Cell(0, 8, $title, 0, 1, 'L', true);
        $this->Ln(2);
    }
    
    public function tableHeader($headers, $widths) {
        $this->SetFont('Arial', 'B', 9);
        $this->SetTextColor(255, 255, 255);
        $this->SetFillColor(0, 51, 102);
        
        for ($i = 0; $i < count($headers); $i++) {
            $this->Cell($widths[$i], 7, $headers[$i], 1, 0, 'C', true);
        }
        $this->Ln();
    }
    
    public function tableRow($values, $widths, $border = 1) {
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(0, 0, 0);
        $this->SetFillColor(255, 255, 255);
        
        $maxHeight = 7;
        for ($i = 0; $i < count($values); $i++) {
            $this->Cell($widths[$i], $maxHeight, substr($values[$i], 0, 40), $border, 0, 'L');
        }
        $this->Ln();
    }
    
    public function infoBox($label, $value) {
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(50, 7, $label . ':', 0, 0);
        
        $this->SetFont('Arial', 'B', 10);
        $this->SetTextColor(0, 51, 102);
        $this->Cell(0, 7, $value, 0, 1);
    }
}

function generatePDF($filename, $title, $subtitle, $callback) {
    $pdf = new PDF('P', 'mm', 'A4');
    $pdf->SetDocumentInfo($title, $subtitle);
    $pdf->AddPage();
    $callback($pdf);
    $pdf->Output('D', $filename);
}
