<?php
/**
 * app/services/PdfService.php
 *
 * Generates official NSDL-style PAN application PDFs.
 * PURE PHP — no Composer, no external libraries required.
 * Produces actual binary .pdf files.
 */

// ═══════════════════════════════════════════════════════════════════
//  INTERNAL PDF WRITER (self-contained, A4 portrait)
// ═══════════════════════════════════════════════════════════════════
class PanPdf
{
    const W = 595.28; // A4 width  (points)
    const H = 841.89; // A4 height (points)

    private array $pages  = [];
    private int   $curPg  = -1;

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->curPg++;
    }

    private function emit(string $s): void
    {
        $this->pages[$this->curPg] .= $s . "\n";
    }

    /** Convert y measured from top-left to PDF bottom-left */
    private function py(float $y): float { return self::H - $y; }

    // ── Shapes ────────────────────────────────────────────────────

    public function setLineWidth(float $w): void
    {
        $this->emit(sprintf('%.3f w', $w));
    }

    /**
     * Draw a rectangle.
     * $op: 'S'=stroke, 'f'=fill, 'B'=both
     */
    public function rect(float $x, float $y, float $w, float $h,
                          string $op = 'S', array $rgb = [0,0,0],
                          array $fillRgb = [1,1,1]): void
    {
        $py = $this->py($y) - $h;
        if (str_contains($op,'f') || $op === 'B') {
            $this->emit(sprintf('%.3f %.3f %.3f rg', ...$fillRgb));
        }
        $this->emit(sprintf('%.3f %.3f %.3f RG', ...$rgb));
        $this->emit(sprintf('%.2f %.2f %.2f %.2f re %s', $x, $py, $w, $h, $op));
        $this->emit('0 0 0 RG 0 0 0 rg');
    }

    public function line(float $x1, float $y1, float $x2, float $y2,
                          float $lw = 0.5): void
    {
        $this->emit(sprintf('%.3f w %.2f %.2f m %.2f %.2f l S',
            $lw, $x1, $this->py($y1), $x2, $this->py($y2)));
    }

    // ── Text ──────────────────────────────────────────────────────

    /**
     * Fonts: 1=Helvetica 2=Helvetica-Bold 3=Courier 4=Courier-Bold
     */
    public function text(float $x, float $y, string $txt,
                          int $font = 1, float $size = 9,
                          array $rgb = [0,0,0]): void
    {
        if (trim($txt) === '') return;
        $t = $this->escStr($txt);
        $this->emit(sprintf(
            'BT /F%d %.1f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET',
            $font, $size, $rgb[0], $rgb[1], $rgb[2], $x, $this->py($y), $t
        ));
    }

    public function textCenter(float $x, float $y, float $w, string $txt,
                                int $font = 1, float $size = 9,
                                array $rgb = [0,0,0]): void
    {
        $est = strlen($txt) * $size * 0.52;
        $this->text($x + max(0, ($w - $est) / 2), $y, $txt, $font, $size, $rgb);
    }

    // ── Form helpers ──────────────────────────────────────────────

    /** Character box row: | V | I | K | A | S | H | */
    public function charBoxRow(float $x, float $y, string $val,
                                int $maxC, float $bw = 13, float $bh = 13): void
    {
        $chars = str_split(strtoupper($this->latin($val)));
        for ($i = 0; $i < $maxC; $i++) {
            $bx = $x + $i * $bw;
            // Gap every 5 chars
            if ($i > 0 && $i % 5 === 0) $bx += 3;
            $this->rect($bx, $y, $bw, $bh, 'S');
            if (isset($chars[$i]) && $chars[$i] !== ' ') {
                $tx = $bx + ($bw / 2) - 3.5;
                $ty = $y + $bh - 3;
                $this->text($tx, $ty, $chars[$i], 4, 8);
            }
        }
    }

    /** Date boxes: [D][D] / [M][M] / [Y][Y][Y][Y] */
    public function dateBox(float $x, float $y, string $date): void
    {
        $ts = strtotime($date ?? '');
        [$d, $m, $yy] = $ts ? [date('d',$ts), date('m',$ts), date('Y',$ts)] : ['','',''];
        $this->charBoxRow($x,       $y, $d, 2, 14, 14);
        $this->text($x + 31, $y + 10, '/', 1, 8, [0.5,0.5,0.5]);
        $this->charBoxRow($x + 37,  $y, $m, 2, 14, 14);
        $this->text($x + 67, $y + 10, '/', 1, 8, [0.5,0.5,0.5]);
        $this->charBoxRow($x + 73,  $y, $yy, 4, 14, 14);
    }

    /** Aadhaar 12-box row */
    public function aadhaarBox(float $x, float $y, string $aadh): void
    {
        $clean = preg_replace('/\D/', '', $aadh ?? '');
        $this->charBoxRow($x, $y, $clean, 12, 15, 14);
    }

    /** Filled section header bar (navy) with white title */
    public function sectionBar(float $y, string $lbl,
                                float $x = 40, float $w = 515, float $h = 13): void
    {
        $this->rect($x, $y, $w, $h, 'B', [0.1,0.22,0.46], [0.1,0.22,0.46]);
        $this->text($x + 4, $y + 9.5, $lbl, 2, 7.5, [1,1,1]);
    }

    /** Checkbox: tiny bordered square + optional X + label */
    public function chkbox(float $x, float $y, bool $checked,
                            string $lbl, float $sz = 8): void
    {
        $this->rect($x, $y, 7, 7, 'S');
        if ($checked) $this->text($x + 1, $y + 6, 'X', 2, 6.5);
        $this->text($x + 10, $y + 6, $lbl, 1, $sz);
    }

    /** Label-colon + underlined value */
    public function labelVal(float $x, float $y, string $lbl, string $val,
                              float $lw = 110, float $vw = 180): void
    {
        $this->text($x, $y, $lbl . ':', 1, 7.5, [0.35,0.35,0.35]);
        $v = $this->latin($val ?? '');
        $this->text($x + $lw, $y, $v, 2, 8);
        $this->line($x + $lw, $y + 1, $x + $lw + $vw, $y + 1, 0.3);
    }

    /** Box placeholder (photo / signature) */
    public function placeholderBox(float $x, float $y, float $w, float $h,
                                    string $lbl): void
    {
        $this->rect($x, $y, $w, $h, 'B', [0,0,0], [0.97,0.97,1]);
        $this->textCenter($x, $y + $h/2 + 4, $w, $lbl, 1, 6.5, [0.6,0.6,0.6]);
        // corner ticks
        foreach ([[$x,$y],[$x+$w,$y],[$x,$y+$h],[$x+$w,$y+$h]] as [$cx,$cy]) {
            $sx = $cx === $x ? 5 : -5;
            $sy = $cy === $y ? 5 : -5;
            $this->line($cx, $cy, $cx+$sx, $cy, 0.4);
            $this->line($cx, $cy, $cx, $cy+$sy, 0.4);
        }
    }

    // ── String helpers ────────────────────────────────────────────

    public function latin(string $s): string
    {
        $s = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $s) ?: $s;
        return preg_replace('/[^\x20-\x7E]/', '', $s) ?? '';
    }

    private function escStr(string $s): string
    {
        $s = $this->latin($s);
        return str_replace(['\\','(',')'], ['\\\\','\\(','\\)'], $s);
    }

    // ── PDF binary output ─────────────────────────────────────────

    public function save(string $path): void
    {
        file_put_contents($path, $this->buildPdf());
    }

    private function buildPdf(): string
    {
        $buf = "%PDF-1.4\n%\xe2\xe3\xcf\xd3\n";
        $np  = count($this->pages);

        // Object plan: 1=Catalog 2=Pages 3-6=Fonts 7+(i*2)=Page 7+(i*2+1)=Content
        $pageBase = 7;
        $pageRefs = [];
        for ($i = 0; $i < $np; $i++) {
            $pageRefs[] = ($pageBase + $i * 2) . ' 0 R';
        }

        $objs = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [" . implode(' ', $pageRefs) . "] /Count $np >>",
            3 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica      /Encoding /WinAnsiEncoding >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Courier        /Encoding /WinAnsiEncoding >>",
            6 => "<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold   /Encoding /WinAnsiEncoding >>",
        ];

        $streamObjs = [];
        for ($i = 0; $i < $np; $i++) {
            $pgObj  = $pageBase + $i * 2;
            $cnObj  = $pgObj + 1;
            $objs[$pgObj] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842]"
                          . " /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >> >>"
                          . " /Contents $cnObj 0 R >>";
            $objs[$cnObj] = $this->pages[$i];
            $streamObjs[] = $cnObj;
        }

        ksort($objs);
        $offsets = [];
        foreach ($objs as $n => $raw) {
            $offsets[$n] = strlen($buf);
            if (in_array($n, $streamObjs, true)) {
                $len  = strlen($raw);
                $buf .= "$n 0 obj\n<< /Length $len >>\nstream\n$raw\nendstream\nendobj\n";
            } else {
                $buf .= "$n 0 obj\n$raw\nendobj\n";
            }
        }

        $xref = strlen($buf);
        $max  = max(array_keys($objs));
        $buf .= "xref\n0 " . ($max + 1) . "\n";
        $buf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $buf .= isset($offsets[$i])
                ? str_pad($offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n"
                : "0000000000 65535 f \n";
        }
        $buf .= "trailer\n<< /Size " . ($max+1) . " /Root 1 0 R >>\n";
        $buf .= "startxref\n$xref\n%%EOF";
        return $buf;
    }
}


// ═══════════════════════════════════════════════════════════════════
//  PDF SERVICE — Generates Form 49A / Correction / Reprint PDFs
// ═══════════════════════════════════════════════════════════════════
class PdfService
{
    private string $dir;

    public function __construct()
    {
        $this->dir = __DIR__ . '/../../storage/pan_forms/';
        if (!is_dir($this->dir)) mkdir($this->dir, 0755, true);
    }

    public function generate(array $d): string
    {
        $ack      = preg_replace('/[^A-Za-z0-9_\-]/', '', $d['ack_no'] ?? 'FORM');
        $filename = $ack . '.pdf';
        $filepath = $this->dir . $filename;

        $svc = $d['service_type'] ?? '';
        $pdf = match (true) {
            str_contains($svc, 'Correction')  => $this->buildCorrection($d),
            str_contains($svc, 'Duplicate')   => $this->buildReprint($d),
            str_contains($svc, 'Lost')        => $this->buildReprint($d),
            str_contains($svc, 'Marriage')    => $this->buildCorrection($d, 'After Marriage'),
            str_contains($svc, 'Minor')       => $this->buildCorrection($d, 'Minor to Major'),
            str_contains($svc, '2.0')         => $this->buildReprint($d, 'PAN 2.0 Upgrade'),
            default                            => $this->build49A($d),
        };

        $pdf->save($filepath);
        return $filename;
    }

    /** Shorthand string sanitizer */
    private function s(mixed $v): string { return (string)($v ?? ''); }

    // ── PAGE BUILDERS ─────────────────────────────────────────────

    // ─── Form 49A — New PAN ───────────────────────────────────────
    private function build49A(array $d): PanPdf
    {
        $pdf = new PanPdf();

        /* ====== PAGE 1 ====== */
        $pdf->addPage();
        $pdf->setLineWidth(0.5);

        /* Header */
        $this->drawHeader($pdf, $d, 'Form 49A', 'Application for Allotment of Permanent Account Number');

        /* AO Code box */
        $y = 88;
        $pdf->sectionBar($y, 'ASSESSING OFFICER (AO) CODE — Leave blank if not known');
        $y += 16;
        foreach (['Area Code','AO Type','Range Code','AO No.'] as $idx => $lbl) {
            $bx = 40 + $idx * 130;
            $pdf->rect($bx, $y, 125, 22, 'S');
            $pdf->text($bx + 3, $y + 8, $lbl, 1, 6, [0.4,0.4,0.4]);
        }

        /* Photo & Signature box */
        $y = 88;
        $pdf->placeholderBox(465, $y, 70, 55, "Photograph\n(Applicant)");
        $pdf->placeholderBox(465, $y + 60, 70, 45, "Signature /\nThumb Imp.");

        /* ─── Section 1: Full Name ─── */
        $y = 145;
        $pdf->sectionBar($y, '1. Full Name (as it appears on supporting documents)');
        $y += 15;
        $pdf->text(40, $y, 'Last Name / Surname', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(40, $y + 3, $d['full_name'] ?? '', 25, 14, 14);
        $y += 22;
        $pdf->text(40, $y, 'First Name', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(40, $y + 3, '', 20, 14, 14);
        $y += 22;
        $pdf->text(40, $y, 'Middle Name', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(40, $y + 3, '', 20, 14, 14);

        /* ─── Section 2: Abbreviated name ─── */
        $y += 22;
        $pdf->sectionBar($y, '2. Abbreviated Name (as you would like it to appear on the PAN card)');
        $y += 15;
        $pdf->charBoxRow(40, $y, $d['full_name'] ?? '', 30, 14, 14);

        /* ─── Section 3: Other name ─── */
        $y += 22;
        $pdf->sectionBar($y, '3. Have you ever been known by any other name?');
        $y += 14;
        $pdf->chkbox(42,  $y, false, 'Yes', 8);
        $pdf->chkbox(80,  $y, true,  'No',  8);

        /* ─── Section 4: Gender ─── */
        $y += 18;
        $pdf->sectionBar($y, '4. Gender');
        $y += 14;
        $isMale   = strtolower($d['gender'] ?? '') === 'male';
        $isFemale = strtolower($d['gender'] ?? '') === 'female';
        $pdf->chkbox(42,  $y, $isMale,   'Male',   9);
        $pdf->chkbox(90,  $y, $isFemale, 'Female', 9);
        $pdf->chkbox(148, $y, (!$isMale && !$isFemale), 'Transgender', 9);

        /* ─── Section 5: Date of Birth ─── */
        $y += 20;
        $pdf->sectionBar($y, '5. Date of Birth / Incorporation / Agreement / Partnership / Trust Deed');
        $y += 14;
        $pdf->text(42, $y, 'Day / Month / Year', 1, 7.5, [0.4,0.4,0.4]);
        $pdf->dateBox(42, $y + 3, $d['dob'] ?? '');

        /* ─── Section 6: Father's Name ─── */
        $y += 25;
        $pdf->sectionBar($y, '6. Details of Parents (applicable for individual applicants only)');
        $y += 14;
        $pdf->text(40, $y, "Father's Last Name:", 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(140, $y - 1, $d['father_name'] ?? '', 22, 14, 14);
        $y += 20;
        $pdf->text(40, $y, "Mother's Last Name:", 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(140, $y - 1, $d['mother_name'] ?? '', 22, 14, 14);

        /* ─── Section 7: Address ─── */
        $y += 24;
        $pdf->sectionBar($y, '7. Address — Residence Address');
        $y += 14;
        $pdf->labelVal(40, $y, 'Flat/Door/Block No.', '',       80, 100);
        $pdf->labelVal(250,$y, 'Premise/Building Name', '',      80, 120);
        $y += 16;
        $pdf->labelVal(40, $y, 'Road/Street/Lane',  $d['address_line1'] ?? '', 80, 160);
        $y += 16;
        $pdf->labelVal(40, $y, 'Area/Locality',     $d['address_line2'] ?? '', 80, 160);
        $y += 16;
        $pdf->labelVal(40, $y, 'Town/City/District', $d['city']  ?? '', 80, 110);
        $pdf->labelVal(270,$y, 'State/UT',           $d['state'] ?? '', 50, 100);
        $y += 16;
        $pdf->text(40, $y, 'PIN Code:', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(110, $y - 1, $d['pincode'] ?? '', 6, 14, 14);
        $pdf->labelVal(270, $y, 'Country', $d['country'] ?? 'India', 50, 100);

        /* ─── Section 8: Office Address ─── */
        $y += 22;
        $pdf->sectionBar($y, '8. Address — Office Address');
        $y += 14;
        $pdf->labelVal(40, $y, 'Name of Office/Employer', '', 110, 180);
        $y += 16;
        $pdf->labelVal(40, $y, 'Flat/Door/Block No.',      '', 110, 100);
        $pdf->labelVal(280,$y, 'Building Name',             '', 80,  120);
        $y += 16;
        $pdf->labelVal(40, $y, 'Road/Street',               '', 110, 180);

        /* ─── Communication address choice ─── */
        $y += 20;
        $pdf->text(40, $y, '8(a). Address for Communication (check one):', 1, 8);
        $pdf->chkbox(42, $y+12, true,  'Residence Address (Section 7)', 8);
        $pdf->chkbox(260,$y+12, false, 'Office Address  (Section 8)',   8);

        /* ====== PAGE 2 ====== */
        $pdf->addPage();
        $pdf->setLineWidth(0.5);

        /* Page 2 sub-header */
        $pdf->rect(40, 35, 515, 14, 'B', [0.1,0.22,0.46], [0.1,0.22,0.46]);
        $pdf->textCenter(40, 44, 515, 'Form 49A — Continued (Sections 9–16)', 2, 8, [1,1,1]);

        /* ─── Section 9: Mobile & Email ─── */
        $y = 55;
        $pdf->sectionBar($y, '9. Telephone Number and Email ID');
        $y += 14;
        $pdf->text(42, $y, 'Country Code:', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(115, $y-1, '+91', 4, 13, 13);
        $pdf->text(175, $y, 'Mobile:', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(210, $y-1, $d['mobile'] ?? '', 10, 13, 13);
        $y += 18;
        $pdf->text(42, $y, 'Email Address:', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(115, $y-1, $d['email'] ?? '', 35, 11, 13);

        /* ─── Section 10: Status ─── */
        $y += 20;
        $pdf->sectionBar($y, '10. Status of Applicant');
        $y += 14;
        $statuses = ['Individual','Hindu Undivided Family','Company','Partnership Firm',
                     'Trust','Body of Individuals','Artificial Juridical Person','Local Authority'];
        foreach ($statuses as $si => $st) {
            $bx = 42 + ($si % 4) * 128;
            $by = $y + intdiv($si, 4) * 16;
            $pdf->chkbox($bx, $by, ($st === 'Individual'), $st, 7.5);
        }

        /* ─── Section 11: Registration Number ─── */
        $y += 45;
        $pdf->sectionBar($y, '11. Registration Number (for non-individual applicants)');
        $y += 14;
        $pdf->charBoxRow(42, $y, '', 20, 13, 13);

        /* ─── Section 12: Aadhaar ─── */
        $y += 22;
        $pdf->sectionBar($y, '12. Aadhaar Number (applicable for Resident Individuals)');
        $y += 14;
        $pdf->aadhaarBox(42, $y, $d['aadhaar'] ?? '');
        $pdf->text(300, $y + 10, '(as per Aadhaar Letter/Card)', 1, 7, [0.45,0.45,0.45]);

        /* ─── Section 13: Source of Income ─── */
        $y += 22;
        $pdf->sectionBar($y, '13. Source of Income');
        $y += 14;
        $sources = ['Salary','House Property','Business/Profession','Capital Gains',
                    'Income from other sources','No Income'];
        foreach ($sources as $si => $src) {
            $bx = 42 + ($si % 3) * 170;
            $by = $y + intdiv($si, 3) * 16;
            $pdf->chkbox($bx, $by, ($src === 'Salary'), $src, 7.5);
        }

        /* ─── Section 14: Representative Assessee ─── */
        $y += 40;
        $pdf->sectionBar($y, '14. Details of Representative Assessee (if applicable)');
        $y += 14;
        $pdf->labelVal(42, $y, 'Name',         '', 80, 200);
        $pdf->labelVal(340,$y, 'Address',      '', 60, 150);
        $y += 18;
        $pdf->text(42, $y, 'Aadhaar / PAN of Representative:', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(200, $y-1, '', 10, 13, 13);

        /* ─── Section 15: Documents Submitted ─── */
        $y += 22;
        $pdf->sectionBar($y, '15. Documents Submitted as Proof of Identity / Address / Date of Birth');
        $y += 14;
        $cols = ['Proof of Identity (POI)','Proof of Address (POA)','Proof of Date of Birth (POD)'];
        $docs = ['Aadhaar Card','Passport','Voter ID','Driving Licence','Bank Statement'];
        foreach ($cols as $ci => $col) {
            $cx = 42 + $ci * 172;
            $pdf->text($cx, $y, $col, 2, 7, [0.1,0.22,0.46]);
            foreach ($docs as $di => $doc) {
                $pdf->chkbox($cx, $y + 12 + $di * 13, false, $doc, 7);
            }
        }

        /* ─── Section 16: Declaration ─── */
        $y += 90;
        $pdf->sectionBar($y, '16. Declaration');
        $y += 14;
        $decl = "I/We hereby declare that what is stated above is true to the best of my/our information and belief. I/We understand that any false or incorrect information given herein shall render me/us liable to punishment under the Income-tax Act, 1961 and the Prevention of Money-laundering Act, 2002.";
        // Line-wrap into ~90 char segments
        $lines = wordwrap($decl, 100, "\n", false);
        $yy = $y;
        foreach (explode("\n", $lines) as $ln) {
            $pdf->text(42, $yy, $ln, 1, 7.5);
            $yy += 12;
        }

        $y = $yy + 8;
        $pdf->rect(42, $y, 180, 55, 'S');
        $pdf->placeholderBox(42, $y, 180, 55, 'Signature / Thumb Impression');
        $pdf->text(42,  $y + 62, 'Left Thumb Impression (after signature)', 1, 7, [0.5,0.5,0.5]);
        $pdf->text(280, $y + 10, 'Date:', 1, 8);
        $pdf->dateBox(315, $y + 8 - 3, $d['created_at'] ?? date('Y-m-d'));
        $pdf->text(280, $y + 35, 'Place:', 1, 8);
        $pdf->line(315, $y + 35, 555, $y + 35, 0.3);

        /* ACK strip at bottom */
        $y = $yy + 80;
        $pdf->line(40, $y, 555, $y, 0.5);
        $pdf->text(40, $y + 8,  'ACKNOWLEDGEMENT SLIP — to be retained by the applicant', 2, 8);
        $pdf->text(40, $y + 20, 'ACK Number:', 1, 8);
        $pdf->text(110,$y + 20, $d['ack_no'] ?? '', 2, 10, [0.1,0.22,0.46]);
        $pdf->text(40, $y + 32, 'Service Type:', 1, 7.5);
        $pdf->text(110,$y + 32, $d['service_type'] ?? '', 2, 8);
        $pdf->text(40, $y + 44, 'Date:', 1, 7.5);
        $pdf->text(110,$y + 44, date('d M Y', strtotime($d['created_at'] ?? 'now')), 2, 8);
        $pdf->text(280,$y + 44, 'Payment: SUCCESS', 2, 8, [0,0.5,0]);

        return $pdf;
    }

    // ─── Correction / Change Request Form ────────────────────────
    private function buildCorrection(array $d, string $subType = 'Correction'): PanPdf
    {
        $pdf = new PanPdf();
        $pdf->addPage();
        $pdf->setLineWidth(0.5);

        $this->drawHeader($pdf, $d,
            'Request for New PAN Card and / or Changes or Corrections in PAN Data',
            "Service Type: {$d['service_type']}");

        /* Existing PAN */
        $y = 100;
        $pdf->sectionBar($y, '1. PAN (Existing) — to be quoted mandatorily');
        $y += 14;
        $pdf->panBoxRow(42, $y, $d['existing_pan'] ?? '');

        /* Previous name (After Marriage) */
        if ($subType === 'After Marriage') {
            $y += 25;
            $pdf->sectionBar($y, '2. Previous Name (before marriage)');
            $y += 14;
            $pdf->charBoxRow(42, $y, $d['previous_name'] ?? '', 26, 14, 14);
        }

        /* Guardian (Minor to Major) */
        if ($subType === 'Minor to Major') {
            $y += 25;
            $pdf->sectionBar($y, '2. Guardian Details (applicable for Minor to Major conversion)');
            $y += 14;
            $pdf->labelVal(42, $y, "Guardian's Name",     $d['guardian_name']     ?? '', 100, 180);
            $y += 16;
            $pdf->labelVal(42, $y, "Guardian's Relation", $d['guardian_relation'] ?? '', 100, 100);
            $pdf->labelVal(250,$y, "Guardian's PAN",      $d['guardian_pan']      ?? '', 80,  100);
        }

        /* Updated personal details */
        $y += ($subType === 'Correction' ? 25 : 30);
        $label = ($subType === 'After Marriage') ? '3. Updated Name' : '2. Updated Personal Details';
        $pdf->sectionBar($y, $label);
        $y += 14;
        $pdf->charBoxRow(42, $y, $d['full_name'] ?? '', 26, 14, 14);
        $y += 22;
        $pdf->text(42, $y, 'Date of Birth (Updated):', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->dateBox(190, $y - 1, $d['dob'] ?? '');
        $pdf->text(370, $y, 'Gender:', 1, 7.5, [0.35,0.35,0.35]);
        $isMale = strtolower($d['gender'] ?? '') === 'male';
        $pdf->chkbox(410, $y - 8, $isMale,   'Male',   8.5);
        $pdf->chkbox(450, $y - 8, !$isMale,  'Female', 8.5);

        /* Address section */
        $y += 22;
        $pdf->sectionBar($y, '3. Updated Address Details');
        $y += 14;
        $pdf->labelVal(42, $y, 'Address Line 1', $d['address_line1'] ?? '', 95, 200);
        $y += 16;
        $pdf->labelVal(42, $y, 'Address Line 2', $d['address_line2'] ?? '', 95, 200);
        $y += 16;
        $pdf->labelVal(42, $y, 'City/Town',      $d['city']   ?? '', 95, 130);
        $pdf->labelVal(290,$y, 'State/UT',       $d['state']  ?? '', 60, 100);
        $y += 16;
        $pdf->text(42, $y, 'PIN Code:', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(105, $y - 1, $d['pincode'] ?? '', 6, 14, 14);

        /* Contact */
        $y += 26;
        $pdf->sectionBar($y, '4. Contact Details (Updated)');
        $y += 14;
        $pdf->labelVal(42, $y,  'Mobile', $d['mobile'] ?? '', 60, 120);
        $pdf->labelVal(260,$y,  'Email',  $d['email']  ?? '', 60, 200);

        /* Aadhaar */
        $y += 22;
        $pdf->sectionBar($y, '5. Aadhaar Number');
        $y += 14;
        $pdf->aadhaarBox(42, $y, $d['aadhaar'] ?? '');

        /* Documents submitted */
        $y += 25;
        $pdf->sectionBar($y, '6. Documents Submitted');
        $y += 14;
        $docs = ['copy of existing PAN', 'supporting document for change', 'Aadhaar Copy', 'ID Proof'];
        foreach ($docs as $i => $doc) {
            $bx = 42 + ($i % 2) * 250;
            $by = $y + intdiv($i, 2) * 14;
            $pdf->chkbox($bx, $by, true, $doc, 8);
        }

        /* Declaration */
        $y += 45;
        $pdf->sectionBar($y, '7. Declaration');
        $y += 14;
        $pdf->text(42, $y, 'I/We declare that information given above is correct and complete.', 1, 8);
        $y += 16;
        $pdf->placeholderBox(42, $y, 160, 50, 'Signature / Thumb Impression');
        $pdf->text(220, $y + 10, 'Date:', 1, 8);
        $pdf->dateBox(255, $y + 8 - 3, $d['created_at'] ?? date('Y-m-d'));

        $this->drawAckStrip($pdf, $d, $y + 65);
        return $pdf;
    }

    // ─── Reprint / Duplicate / Lost / PAN 2.0 ────────────────────
    private function buildReprint(array $d, string $subType = 'Reprint'): PanPdf
    {
        $pdf = new PanPdf();
        $pdf->addPage();
        $pdf->setLineWidth(0.5);

        $formTitle = str_contains($subType,'2.0')
            ? 'Request for PAN 2.0 (with QR Code) — Reissue / Upgrade'
            : 'Request for Duplicate / Reprint of PAN Card';

        $this->drawHeader($pdf, $d, $formTitle, "Service: {$d['service_type']}");

        $y = 100;
        $pdf->sectionBar($y, '1. Existing PAN (to be quoted mandatorily)');
        $y += 14;
        $pdf->panBoxRow(42, $y, $d['existing_pan'] ?? '');

        $y += 24;
        $pdf->sectionBar($y, '2. Reason for Request');
        $y += 14;
        $reason = $d['duplicate_reason'] ?? $d['lost_reason'] ?? $subType;
        $reasons = ['Lost','Damaged','Theft','PAN 2.0 Upgrade','Other'];
        foreach ($reasons as $i => $r) {
            $pdf->chkbox(42 + $i * 100, $y, ($r === $reason || str_contains($reason, $r)), $r, 8);
        }

        $y += 22;
        $pdf->sectionBar($y, '3. Personal Details (as per PAN records)');
        $y += 14;
        $pdf->charBoxRow(42, $y, $d['full_name'] ?? '', 26, 14, 14);
        $y += 22;
        $pdf->text(42, $y, 'Date of Birth:', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->dateBox(115, $y - 1, $d['dob'] ?? '');
        $pdf->text(280, $y, 'Gender:', 1, 7.5, [0.35,0.35,0.35]);
        $isMale = strtolower($d['gender'] ?? '') === 'male';
        $pdf->chkbox(315, $y - 8, $isMale,  'Male',   8.5);
        $pdf->chkbox(355, $y - 8, !$isMale, 'Female', 8.5);
        $y += 22;
        $pdf->text(42, $y, 'Aadhaar:', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->aadhaarBox(95, $y - 1, $d['aadhaar'] ?? '');

        $y += 24;
        $pdf->sectionBar($y, '4. Communication Address');
        $y += 14;
        $pdf->labelVal(42, $y,  'Address',  ($d['address_line1'] ?? '') . ', ' . ($d['city'] ?? ''), 70, 300);
        $y += 16;
        $pdf->text(42, $y, 'PIN Code:', 1, 7.5, [0.35,0.35,0.35]);
        $pdf->charBoxRow(105, $y - 1, $d['pincode'] ?? '', 6, 14, 14);
        $pdf->labelVal(250,$y, 'State', $d['state'] ?? '', 50, 100);

        $y += 24;
        $pdf->sectionBar($y, '5. Contact');
        $y += 14;
        $pdf->labelVal(42, $y,  'Mobile', $d['mobile'] ?? '', 60, 120);
        $pdf->labelVal(260,$y,  'Email',  $d['email']  ?? '', 60, 200);

        $y += 24;
        $pdf->sectionBar($y, '6. Documents Submitted');
        $y += 14;
        $docs = ['ID Proof', 'Address Proof', 'Aadhaar Copy', 'FIR / Affidavit (if lost)'];
        foreach ($docs as $i => $doc) {
            $bx = 42 + ($i % 2) * 260;
            $by = $y + intdiv($i, 2) * 14;
            $pdf->chkbox($bx, $by, true, $doc, 8);
        }

        $y += 42;
        $pdf->sectionBar($y, '7. Declaration');
        $y += 14;
        $pdf->text(42, $y, 'I/We declare that the information provided above is correct and I/We are the', 1, 8);
        $y += 11;
        $pdf->text(42, $y, 'lawful holder of the PAN mentioned and request reprint/reissue.', 1, 8);
        $y += 22;
        $pdf->placeholderBox(42, $y, 160, 50, 'Signature / Thumb Impression');
        $pdf->text(220, $y + 10, 'Date:', 1, 8);
        $pdf->dateBox(255, $y + 8 - 3, $d['created_at'] ?? date('Y-m-d'));

        $this->drawAckStrip($pdf, $d, $y + 65);
        return $pdf;
    }

    // ── Shared drawing methods ────────────────────────────────────

    private function drawHeader(PanPdf $pdf, array $d,
                                 string $title, string $subtitle = ''): void
    {
        // Emblem-style box
        $pdf->rect(40, 35, 515, 50, 'B', [0.1,0.22,0.46], [0.96,0.97,1]);
        $pdf->setLineWidth(1.2);
        $pdf->rect(40, 35, 515, 50, 'S');
        $pdf->setLineWidth(0.5);

        // GOI crest placeholder
        $pdf->rect(44, 38, 35, 44, 'S');
        $pdf->textCenter(44, 66, 35, 'GOI', 2, 7, [0.3,0.3,0.3]);

        $pdf->textCenter(40, 49, 515, 'GOVERNMENT OF INDIA — INCOME TAX DEPARTMENT', 2, 10, [0.1,0.22,0.46]);
        $pdf->textCenter(40, 63, 515, $title, 2, 9);
        if ($subtitle) {
            $pdf->textCenter(40, 74, 515, $subtitle, 1, 7.5, [0.4,0.4,0.4]);
        }
        $pdf->textCenter(40, 83, 515,
            'Under Section 139A of the Income-tax Act, 1961 | NSDL e-Gov / UTITSL', 1, 7, [0.5,0.5,0.5]);
    }

    private function drawAckStrip(PanPdf $pdf, array $d, float $y): void
    {
        $pdf->line(40, $y, 555, $y, 0.8);
        $pdf->text(40, $y + 9, 'ACKNOWLEDGEMENT SLIP (Retain for records)', 2, 8, [0.1,0.22,0.46]);
        $pdf->text(40, $y + 21, 'ACK No.:', 1, 8);
        $pdf->text(90, $y + 21, $d['ack_no'] ?? '', 2, 10, [0.1,0.22,0.46]);
        $pdf->text(270,$y + 21, 'Service:', 1, 7.5);
        $pdf->text(305,$y + 21, $d['service_type'] ?? '', 2, 8);
        $pdf->text(40, $y + 33, 'Date:', 1, 7.5);
        $pdf->text(65, $y + 33, date('d M Y', strtotime($d['created_at'] ?? 'now')), 2, 8);
        $pdf->text(200,$y + 33, 'Payment Status:', 1, 7.5);
        $pdf->text(280,$y + 33, 'PAID — SUCCESS', 2, 8, [0, 0.5, 0]);
    }
}
