<?php
/**
 * FPDF - Simple PDF Helper untuk Backup
 * CATATAN: Semua laporan sudah menggunakan mPDF (lebih modern dan reliable)
 * File ini tidak digunakan tetapi disimpan untuk referensi
 */

// File ini sudah tidak digunakan
// Semua laporan menggunakan mPDF yang ada di vendor/
// Cukup gunakan: require_once '../../vendor/autoload.php';
// Kemudian: new Mpdf\Mpdf(['tempDir' => sys_get_temp_dir()]);
?>
?>

    var $orientation;
    var $unit;
    var $format;
    var $w;
    var $h;
    var $wPt;
    var $hPt;
    var $k;
    var $x;
    var $y;
    var $l;
    var $t;
    var $r;
    var $b;
    var $cMargin;
    var $FontFamily;
    var $FontStyle;
    var $FontSize;
    var $TextColor;
    var $DrawColor;
    var $FillColor;
    var $LineWidth;
    var $currentFont;
    var $fonts;
    var $FontFiles;
    var $diffs;
    var $images;
    var $links;
    var $InHeader;
    var $InFooter;
    var $AliasNbPages;
    var $buffer;
    var $n;
    var $offsets;
    var $FontSizePt;
    var $CoreFonts;
    var $pages;
    var $page;
    var $state;
    var $compress;
    var $DefOrientation;
    var $CurOrientation;
    var $PageBreakTrigger;
    var $AutoPageBreak;
    var $PageBreakMargin;
    var $lasth;
    var $FontKey;
    var $underline;
    var $Angle;

    function FPDF($orientation='P',$unit='mm',$format='A4') {
        $this->FPDF_setup($orientation,$unit,$format);
    }

    function FPDF_setup($orientation='P',$unit='mm',$format='A4') {
        //Initialization of properties
        $this->state=0;
        $this->x=0;
        $this->y=0;
        $this->lasth=0;
        $this->cMargin=10;
        $this->LineWidth=.2;
        $this->currentFont=array();
        $this->FontFamily='';
        $this->FontStyle='';
        $this->FontSize=0;
        $this->TextColor='0 0 0';
        $this->DrawColor='0 0 0';
        $this->FillColor='255 255 255';
        $this->underline=false;
        $this->link=0;
        $this->Angle=0;
        $this->fonts=array();
        $this->FontFiles=array();
        $this->diffs=array();
        $this->images=array();
        $this->links=array();
        $this->InHeader=false;
        $this->InFooter=false;
        $this->AliasNbPages='{nb}';
        $this->page=0;
        $this->n=2;
        $this->buffer='';
        $this->pages=array();
        $this->PageBreakTrigger=40;
        $this->offsets=array();
        $this->FontSizePt=12;
        $this->compress=true;

        //Standard fonts
        $this->CoreFonts=array('courier'=>true,'helvetica'=>true,'arial'=>true,'times'=>true,'symbol'=>true,'zapfdingbats'=>true);

        //Scale factor
        if($unit=='pt')
            $this->k=1;
        elseif($unit=='mm')
            $this->k=72/25.4;
        elseif($unit=='cm')
            $this->k=72/2.54;
        elseif($unit=='in')
            $this->k=72;
        else
            die('Incorrect unit: '.$unit);
        $this->DefOrientation=$orientation;
        $orientation{0}=strtoupper($orientation{0});
        $this->CurOrientation=$orientation;
        $this->w=$w=$this->GetPageWidth($format,$orientation);
        $this->h=$h=$this->GetPageHeight($format,$orientation);
        $this->wPt=$w*$this->k;
        $this->hPt=$h*$this->k;
        $this->l=10*$this->k;
        $this->t=10*$this->k;
        $this->r=10*$this->k;
        $this->b=10*$this->k;
        $this->AutoPageBreak=true;
        $this->SetMargins(10,10,10);
    }

    function GetPageWidth($format,$orientation) {
        $format=strtolower($format);
        if($format=='a3')
            $a=array(297,420);
        elseif($format=='a4')
            $a=array(210,297);
        elseif($format=='a5')
            $a=array(148,210);
        elseif($format=='letter')
            $a=array(216,279);
        elseif($format=='legal')
            $a=array(216,356);
        else
            die('Incorrect format: '.$format);
        if($orientation{0}=='P')
            return $a[0]/10;
        else
            return $a[1]/10;
    }

    function GetPageHeight($format,$orientation) {
        $format=strtolower($format);
        if($format=='a3')
            $a=array(297,420);
        elseif($format=='a4')
            $a=array(210,297);
        elseif($format=='a5')
            $a=array(148,210);
        elseif($format=='letter')
            $a=array(216,279);
        elseif($format=='legal')
            $a=array(216,356);
        else
            die('Incorrect format: '.$format);
        if($orientation{0}=='P')
            return $a[1]/10;
        else
            return $a[0]/10;
    }

    function AddPage($orientation='') {
        if($this->state==3)
            die('The document is closed');
        $family=$this->FontFamily;
        $size=$this->FontSizePt;
        $style=$this->FontStyle;
        $lw=$this->LineWidth;
        $tc=$this->TextColor;
        $fc=$this->FillColor;
        $dc=$this->DrawColor;

        if(empty($orientation))
            $orientation=$this->DefOrientation;
        else {
            $orientation{0}=strtoupper($orientation{0});
            if($orientation!=$this->CurOrientation) {
                $this->w=$this->GetPageWidth($this->format,$orientation);
                $this->h=$this->GetPageHeight($this->format,$orientation);
                $this->wPt=$this->w*$this->k;
                $this->hPt=$this->h*$this->k;
                $this->CurOrientation=$orientation;
            }
        }
        $this->pages[++$this->page]='';
        $this->state=2;
        $this->x=$this->l;
        $this->y=$this->t;
        $this->FontFamily='';

        if($family)
            $this->SetFont($family,$style,$size);
        $this->SetDrawColor($dc);
        $this->SetTextColor($tc);
        $this->SetFillColor($fc);
        $this->SetLineWidth($lw);
        $this->InHeader=true;
        $this->header();
        $this->InHeader=false;
    }

    function header() {
    }

    function footer() {
    }

    function SetMargins($l,$t,$r=null) {
        $this->l=$l*$this->k;
        $this->t=$t*$this->k;
        if($r===null)
            $r=$l;
        $this->r=$r*$this->k;
        $this->SetLeftMargin($l);
        $this->SetTopMargin($t);
        $this->SetRightMargin($r);
    }

    function SetLeftMargin($margin) {
        $this->l=$margin*$this->k;
        if($this->page>0 && $this->x<$this->l)
            $this->x=$this->l;
    }

    function SetTopMargin($margin) {
        $this->t=$margin*$this->k;
        if($this->page>0 && $this->y<$this->t)
            $this->y=$this->t;
    }

    function SetRightMargin($margin) {
        $this->r=$margin*$this->k;
    }

    function SetAutoPageBreak($auto,$margin=0) {
        $this->AutoPageBreak=$auto;
        $this->PageBreakMargin=$margin*$this->k;
        $this->PageBreakTrigger=$this->h-$margin;
    }

    function SetFont($family,$style='',$size=0) {
        if(empty($family))
            $family=$this->FontFamily;
        else
            $family=strtolower($family);
        $style=strtoupper($style);
        if(strpos($style,'U')!==false) {
            $this->underline=true;
            $style=str_replace('U','',$style);
        }
        else
            $this->underline=false;
        if($size==0)
            $size=$this->FontSizePt;
        if($family=='arial')
            $family='helvetica';
        if($family=='symbol' || $family=='zapfdingbats')
            $style='';
        $fontkey=$family.$style;
        if(!isset($this->fonts[$fontkey])) {
            if($family=='courier' || $family=='helvetica' || $family=='times') {
                $this->fonts[$fontkey]=array('type'=>'core','name'=>$this->CoreFontName($family,$style),'up'=>-100,'ut'=>50);
                if(!isset($this->FontFiles[$this->fonts[$fontkey]['name']])) {
                    $this->FontFiles[$this->fonts[$fontkey]['name']]=array('length1'=>0);
                }
            }
            else
                die('Undefined font: '.$family.' '.$style);
        }
        $this->FontFamily=$family;
        $this->FontStyle=$style;
        $this->FontSizePt=$size;
        $this->FontSize=$size/$this->k;
        $this->currentFont=$this->fonts[$fontkey];
        if($this->page>0)
            $this->_out(sprintf('BT /F%d %.2F Tf ET',2+count($this->fonts),$this->FontSizePt*$this->k));
    }

    function CoreFontName($family,$style) {
        if($family=='courier') {
            if($style=='IB')
                return 'Courier-BoldOblique';
            elseif($style=='I')
                return 'Courier-Oblique';
            elseif($style=='B')
                return 'Courier-Bold';
            else
                return 'Courier';
        }
        elseif($family=='times') {
            if($style=='IB')
                return 'Times-BoldItalic';
            elseif($style=='I')
                return 'Times-Italic';
            elseif($style=='B')
                return 'Times-Bold';
            else
                return 'Times-Roman';
        }
        else {
            if($style=='IB')
                return 'Helvetica-BoldOblique';
            elseif($style=='I')
                return 'Helvetica-Oblique';
            elseif($style=='B')
                return 'Helvetica-Bold';
            else
                return 'Helvetica';
        }
    }

    function SetFontSize($size) {
        if($this->FontSizePt==$size)
            return;
        $this->FontSizePt=$size;
        $this->FontSize=$size/$this->k;
        if($this->page>0)
            $this->_out(sprintf('BT /F%d %.2F Tf ET',2+count($this->fonts),$this->FontSizePt*$this->k));
    }

    function SetTextColor($r=0,$g=0,$b=0) {
        if(($r==0 && $g==0 && $b==0 && $this->TextColor=='0 0 0') || $this->TextColor==$r.' '.$g.' '.$b)
            return;
        $this->TextColor=$r.' '.$g.' '.$b;
        if($this->page>0)
            $this->_out(sprintf('%.3F %.3F %.3F rg',$r/255,$g/255,$b/255));
    }

    function SetDrawColor($r=0,$g=0,$b=0) {
        if(($r==0 && $g==0 && $b==0 && $this->DrawColor=='0 0 0') || $this->DrawColor==$r.' '.$g.' '.$b)
            return;
        $this->DrawColor=$r.' '.$g.' '.$b;
        if($this->page>0)
            $this->_out(sprintf('%.3F %.3F %.3F RG',$r/255,$g/255,$b/255));
    }

    function SetFillColor($r=0,$g=0,$b=0) {
        if(($r==0 && $g==0 && $b==0 && $this->FillColor=='0 0 0') || $this->FillColor==$r.' '.$g.' '.$b)
            return;
        $this->FillColor=$r.' '.$g.' '.$b;
        if($this->page>0)
            $this->_out(sprintf('%.3F %.3F %.3F rg',$r/255,$g/255,$b/255));
    }

    function SetLineWidth($width) {
        if($this->LineWidth==$width)
            return;
        $this->LineWidth=$width;
        if($this->page>0)
            $this->_out(sprintf('%.2F w',$width*$this->k));
    }

    function SetDrawColor($r=0,$g=0,$b=0) {
        if(($r==0 && $g==0 && $b==0 && $this->DrawColor=='0 0 0') || $this->DrawColor==$r.' '.$g.' '.$b)
            return;
        $this->DrawColor=$r.' '.$g.' '.$b;
        if($this->page>0)
            $this->_out(sprintf('%.3F %.3F %.3F RG',$r/255,$g/255,$b/255));
    }

    function Line($x1,$y1,$x2,$y2) {
        $this->_out(sprintf('%.2F %.2F m %.2F %.2F l S',$x1*$this->k,($this->h-$y1)*$this->k,$x2*$this->k,($this->h-$y2)*$this->k));
    }

    function Rect($x,$y,$w,$h,$style='') {
        if($style=='F')
            $op='f';
        elseif($style=='FD' || $style=='DF')
            $op='B';
        else
            $op='S';
        $this->_out(sprintf('%.2F %.2F %.2F %.2F re %s',$x*$this->k,($this->h-$y)*$this->k,$w*$this->k,-$h*$this->k,$op));
    }

    function Cell($w,$h=0,$txt='',$border=0,$ln=0,$align='',$fill=false,$link='') {
        $k=$this->k;
        if($this->y+$h>$this->PageBreakTrigger && !$this->InHeader && !$this->InFooter && $this->AutoPageBreak) {
            $x=$this->x;
            $ws=$this->ws;
            if($this->AutoPageBreak) {
                $this->AddPage($this->CurOrientation);
                $this->x=$x;
            }
        }
        if($w==0)
            $w=$this->w-$this->r-$this->x;
        $s='';
        if($fill || $border==1) {
            if($fill)
                $s=($border==1) ? 'B' : 'f';
            else
                $s='S';
            $this->_out(sprintf('%.2F %.2F %.2F %.2F re %s',$this->x*$k,($this->h-$this->y)*$k,$w*$k,-$h*$k,$s));
        }
        if(strlen($txt)>0) {
            if($align=='R')
                $dx=$w-$this->cMargin;
            elseif($align=='C')
                $dx=$w/2;
            else
                $dx=$this->cMargin;
            if($this->ColorMode && $fill)
                $s='BT /F'.(2+count($this->fonts)).' '.($this->FontSizePt).' Tf '.($this->TextColor).' rg ('.($this->_escape($txt)).') Tj ET';
            else
                $s='BT /F'.(2+count($this->fonts)).' '.($this->FontSizePt).' Tf ('.($this->_escape($txt)).') Tj ET';
            $this->_out($s);
        }
        $this->lasth=$h;
        if($ln>0) {
            $this->x=$this->l;
            if($ln==1)
                $this->y+=$h;
        }
        else
            $this->x+=$w;
    }

    function MultiCell($w,$h,$txt,$border=0,$align='J',$fill=false) {
        $cw=&$this->CurrentFont['cw'];
        if($w==0)
            $w=$this->w-$this->r-$this->x;
        $wmax=($w-2*$this->cMargin)*1000/$this->FontSize;
        $s=str_replace("\r",'',$txt);
        $nb=strlen($s);
        if($nb>0 && $s[$nb-1]=="\n")
            $nb--;
        $b=0;
        if($border) {
            if($border==1)
                $b='1';
            else {
                $b='';
                if(strpos($border,'L')!==false)
                    $b.='L';
                if(strpos($border,'T')!==false)
                    $b.='T';
                if(strpos($border,'R')!==false)
                    $b.='R';
                if(strpos($border,'B')!==false)
                    $b.='B';
            }
        }
        $i=0;
        $j=0;
        $l=0;
        $ns=0;
        $nl=1;
        while($i<$nb) {
            $c=$s[$i];
            if($c=="\n") {
                $this->Cell($w,$h,substr($s,$j,$i-$j),$b,2,$align,$fill);
                $i++;
                $j=$i;
                $l=0;
                $ns=0;
                $nl++;
                if($border && $nl>1)
                    $b='1';
            }
            else {
                if($c==' ')
                    $ns++;
                $l+=(isset($cw[$c]) ? $cw[$c] : 0);
                if($l>$wmax) {
                    if($ns>0) {
                        $this->Cell($w,$h,substr($s,$j,$i-$j),$b,2,$align,$fill);
                    }
                    else {
                        $this->Cell($w,$h,substr($s,$j,$i),$b,2,$align,$fill);
                    }
                    $i++;
                    $j=$i;
                    $l=0;
                    $ns=0;
                    $nl++;
                    if($border && $nl>1)
                        $b='1';
                }
                else
                    $i++;
            }
        }
        if($i!=$j)
            $this->Cell($w,$h,substr($s,$j,$i-$j),$b,2,$align,$fill);
    }

    function Ln($h=null) {
        $this->x=$this->l;
        if(is_string($h))
            $this->y+=$this->lasth;
        else
            $this->y+=($h===null ? $this->lasth : $h);
    }

    function GetY() {
        return $this->y/$this->k;
    }

    function SetY($y) {
        $this->x=$this->l;
        $this->y=$y*$this->k;
    }

    function GetX() {
        return $this->x/$this->k;
    }

    function SetX($x) {
        $this->x=$x*$this->k;
    }

    function GetStringWidth($s) {
        $s=(string)$s;
        $cw=$this->CurrentFont['cw'];
        $w=0;
        $l=strlen($s);
        for($i=0;$i<$l;$i++)
            $w+=(isset($cw[$s[$i]]) ? $cw[$s[$i]] : 0);
        return $w*$this->FontSize/1000;
    }

    function Output($name='',$dest='') {
        if($this->state!=3)
            $this->Close();
        if($dest=='')
            $dest='I';
        if($dest=='I')
            echo $this->buffer;
        elseif($dest=='D') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="'.$name.'"');
            echo $this->buffer;
        }
        elseif($dest=='F')
            file_put_contents($name,$this->buffer);
        elseif($dest=='S')
            return $this->buffer;
    }

    function Close() {
        if($this->state==3)
            return;
        if($this->page==0)
            $this->AddPage();
        $this->InFooter=true;
        $this->footer();
        $this->InFooter=false;
        $this->state=3;
    }

    function _escape($s) {
        return str_replace(')','\\)',str_replace('(','\\(',str_replace('\\','\\\\',$s)));
    }

    function _out($s) {
        if($this->state==2) {
            $this->pages[$this->page].=$s."\n";
        }
        else {
            $this->buffer.=$s."\n";
        }
    }
}
?>
