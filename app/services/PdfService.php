<?php
/**
 * app/services/PdfService.php
 * Generates an official NSDL Form 49A style PDF
 * matching "Request for New PAN Card or Correction in PAN Data"
 * Pure PHP — no external libraries.
 */

// ================================================================
//  RAW PDF WRITER
// ================================================================
class PanPdf
{
    const PW = 595.28;
    const PH = 841.89;

    private array $pages  = [];
    private int   $curPg  = -1;
    private array $images = [];   // embedded JPEG images

    public function addPage(): void { $this->pages[] = ''; $this->curPg++; }
    private function emit(string $s): void { $this->pages[$this->curPg] .= $s . "\n"; }
    private function emitRaw(string $s): void { $this->pages[$this->curPg] .= $s; }
    private function py(float $y): float   { return self::PH - $y; }

    // ── Drawing primitives ────────────────────────────────────────
    public function setLW(float $w): void { $this->emit(sprintf('%.3f w', $w)); }

    public function rect(float $x, float $y, float $w, float $h,
                          string $op = 'S',
                          array $rgb = [0,0,0],
                          array $fill = [1,1,1]): void
    {
        $py = $this->py($y) - $h;
        if (str_contains($op, 'f') || $op === 'B')
            $this->emit(sprintf('%.3f %.3f %.3f rg', ...$fill));
        $this->emit(sprintf('%.3f %.3f %.3f RG', ...$rgb));
        $this->emit(sprintf('%.2f %.2f %.2f %.2f re %s', $x, $py, $w, $h, $op));
        $this->emit('0 0 0 RG 0 0 0 rg');
    }

    public function line(float $x1, float $y1, float $x2, float $y2,
                          float $lw = 0.4): void
    {
        $this->emit(sprintf('%.3f w %.2f %.2f m %.2f %.2f l S',
            $lw, $x1, $this->py($y1), $x2, $this->py($y2)));
    }

    public function text(float $x, float $y, string $txt,
                          int|string $font = 1, float $size = 8,
                          array $rgb = [0,0,0]): void
    {
        if (trim($txt) === '') return;
        $t = $this->esc($txt);
        $this->emit(sprintf(
            'BT %s %.1f Tf %.3f %.3f %.3f rg %.2f %.2f Td (%s) Tj ET',
            $this->fontRef($font), $size, $rgb[0], $rgb[1], $rgb[2],
            $x, $this->py($y), $t));
    }

    public function textC(float $x, float $y, float $w, string $txt,
                           int|string $font = 1, float $size = 8,
                           array $rgb = [0,0,0]): void
    {
        $est = strlen($txt) * $size * 0.52;
        $this->text($x + max(0, ($w - $est) / 2), $y, $txt, $font, $size, $rgb);
    }

    public function textInBoxes(
        float $x,
        float $y,
        string $val,
        int $count,
        float $bw,
        float $bh,
        int|string $font = 'TT0',
        float $size = 7
    ): void {
        $chars = str_split(strtoupper($this->latin($val)));
        for ($i = 0; $i < $count; $i++) {
            if (!isset($chars[$i]) || $chars[$i] === ' ') {
                continue;
            }

            $bx = $x + $i * $bw;
            $this->text($bx + ($bw / 2) - 2.8, $y + $bh - 2.5, $chars[$i], $font, $size);
        }
    }

    public function textInPanBoxes(
        float $x,
        float $y,
        string $val,
        float $bw = 14.173,
        float $bh = 13.673,
        int|string $font = 'TT0',
        float $size = 9
    ): void {
        $this->textInBoxes($x, $y, $val, 10, $bw, $bh, $font, $size);
    }

    public function textInDateBoxes(
        float $x,
        float $y,
        string $date,
        float $bw = 11.339,
        float $bh = 10.839,
        int|string $font = 'TT0',
        float $size = 8,
        float $monthOffset = 3.0,
        float $yearOffset = 6.15
    ): void {
        $ts = strtotime($date ?? '');
        [$d, $m, $yr] = $ts
            ? [date('d', $ts), date('m', $ts), date('Y', $ts)]
            : ['', '', ''];

        $this->textInBoxes($x, $y, $d, 2, $bw, $bh, $font, $size);
        $this->textInBoxes($x + $monthOffset * $bw, $y, $m, 2, $bw, $bh, $font, $size);
        $this->textInBoxes($x + $yearOffset * $bw, $y, $yr, 4, $bw, $bh, $font, $size);
    }

    public function markCheckbox(
        float $x,
        float $y,
        bool $checked,
        int|string $font = 'TT0',
        float $size = 8
    ): void {
        if (!$checked) {
            return;
        }

        $this->text($x + 1.5, $y + 6.3, 'X', $font, $size);
    }

    public function image(
        float $x,
        float $y,
        float $w,
        float $h,
        ?string $path,
        string $fit = 'fill'
    ): void {
        if (empty($path) || !is_file($path)) {
            return;
        }

        $image = $this->loadInlineImage($path);
        [$drawX, $drawY, $drawW, $drawH] = $this->fitImageBox(
            $x,
            $y,
            $w,
            $h,
            (int)$image['width'],
            (int)$image['height'],
            $fit
        );

        $this->emitRaw("q\n");
        $this->emitRaw(sprintf(
            "%.3f 0 0 %.3f %.3f %.3f cm\n",
            $drawW,
            $drawH,
            $drawX,
            $this->py($drawY) - $drawH
        ));
        $this->emitRaw("BI\n");
        $this->emitRaw(sprintf(
            "/W %d\n/H %d\n/BPC 8\n/CS /DeviceRGB\n/F %s\nID\n",
            $image['width'],
            $image['height'],
            $image['filter']
        ));
        $this->emitRaw($image['data_hex'] . ">\nEI\nQ\n");
    }

    // ── Character box row ─────────────────────────────────────────
    public function charRow(float $x, float $y, string $val,
                             int $n, float $bw = 12.5, float $bh = 11): void
    {
        $chars = str_split(strtoupper($this->latin($val)));
        for ($i = 0; $i < $n; $i++) {
            $bx = $x + $i * $bw;
            $this->rect($bx, $y, $bw, $bh, 'S');
            if (isset($chars[$i]) && $chars[$i] !== ' ') {
                $this->text($bx + ($bw / 2) - 2.8, $y + $bh - 2.5,
                            $chars[$i], 4, 7);
            }
        }
    }

    // ── 10-box PAN row ────────────────────────────────────────────
    public function panRow(float $x, float $y, string $pan,
                            float $bw = 19, float $bh = 16): void
    {
        $chars = str_split(strtoupper($this->latin($pan)));
        for ($i = 0; $i < 10; $i++) {
            $bx = $x + $i * $bw;
            $this->rect($bx, $y, $bw, $bh, 'S');
            if (isset($chars[$i]) && $chars[$i] !== ' ') {
                $this->text($bx + ($bw / 2) - 3, $y + $bh - 3,
                            $chars[$i], 4, 9);
            }
        }
    }

    // ── Date boxes (DD / MM / YYYY) ───────────────────────────────
    public function dateRow(float $x, float $y, string $date,
                             float $bw = 13, float $bh = 11): void
    {
        $ts = strtotime($date ?? '');
        [$d, $m, $yr] = $ts
            ? [date('d', $ts), date('m', $ts), date('Y', $ts)]
            : ['', '', ''];

        // D D
        $this->charRow($x, $y, $d, 2, $bw, $bh);
        // M M
        $this->charRow($x + 2 * $bw + 4, $y, $m, 2, $bw, $bh);
        // Y Y Y Y
        $this->charRow($x + 4 * $bw + 8, $y, $yr, 4, $bw, $bh);

        // Labels below
        $this->text($x + 2,           $y + $bh + 4, 'D',  1, 5, [0.5,0.5,0.5]);
        $this->text($x + $bw + 3,     $y + $bh + 4, 'D',  1, 5, [0.5,0.5,0.5]);
        $this->text($x + 2 * $bw + 6, $y + $bh + 4, 'M',  1, 5, [0.5,0.5,0.5]);
        $this->text($x + 3 * $bw + 7, $y + $bh + 4, 'M',  1, 5, [0.5,0.5,0.5]);
        $this->text($x + 4 * $bw + 10, $y + $bh + 4, 'Y', 1, 5, [0.5,0.5,0.5]);
        $this->text($x + 5 * $bw + 11, $y + $bh + 4, 'Y', 1, 5, [0.5,0.5,0.5]);
        $this->text($x + 6 * $bw + 12, $y + $bh + 4, 'Y', 1, 5, [0.5,0.5,0.5]);
        $this->text($x + 7 * $bw + 13, $y + $bh + 4, 'Y', 1, 5, [0.5,0.5,0.5]);
    }

    // ── Aadhaar — 12 boxes ────────────────────────────────────────
    public function aadhaarRow(float $x, float $y, string $aadh,
                                float $bw = 14, float $bh = 11): void
    {
        $clean = str_pad(preg_replace('/\D/', '', $aadh ?? ''), 12);
        $this->charRow($x, $y, $clean, 12, $bw, $bh);
    }

    // ── Checkbox ──────────────────────────────────────────────────
    public function chk(float $x, float $y, bool $on, string $lbl,
                         float $sz = 7.5): void
    {
        $this->rect($x, $y, 7, 7, 'S');
        if ($on) {
            // Tick mark
            $this->text($x + 1, $y + 5.5, 'X', 2, 6.5);
        }
        $this->text($x + 10, $y + 6, $lbl, 1, $sz);
    }

    // ── Section header bar ────────────────────────────────────────
    public function secBar(float $x, float $y, float $w, string $lbl,
                            float $h = 10): void
    {
        $this->rect($x, $y, $w, $h, 'B', [0,0,0], [0.82,0.82,0.82]);
        $this->text($x + 3, $y + 7.5, $lbl, 2, 6.5);
    }

    // ── Thin label row (gray) ─────────────────────────────────────
    public function labelRow(float $x, float $y, float $w, string $lbl,
                              float $h = 9): void
    {
        $this->rect($x, $y, $w, $h, 'B', [0.7,0.7,0.7], [0.93,0.93,0.93]);
        $this->text($x + 3, $y + 6.5, $lbl, 1, 6);
    }

    // ── Placeholder box ───────────────────────────────────────────
    public function photoBox(float $x, float $y, float $w, float $h,
                              string $lbl1 = '', string $lbl2 = ''): void
    {
        $this->rect($x, $y, $w, $h, 'S');
        if ($lbl1) $this->textC($x, $y + $h / 2 - 4, $w, $lbl1, 1, 5.5, [0.4,0.4,0.4]);
        if ($lbl2) $this->textC($x, $y + $h / 2 + 4, $w, $lbl2, 1, 5.5, [0.4,0.4,0.4]);
    }

    // ── String helpers ────────────────────────────────────────────
    public function latin(string $s): string
    {
        $s = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $s) ?: $s;
        return preg_replace('/[^\x20-\x7E]/', '', $s) ?? '';
    }

    private function esc(string $s): string
    {
        $s = $this->latin($s);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
    }

    public function getPageStream(int $page = 0): string
    {
        return $this->pages[$page] ?? '';
    }

    public function save(string $path): void
    {
        file_put_contents($path, $this->buildPdf());
    }

    private function buildPdf(): string
    {
        $buf    = "%PDF-1.4\n%\xe2\xe3\xcf\xd3\n";
        $np     = count($this->pages);
        $pgBase = 7;
        $pgRefs = [];
        for ($i = 0; $i < $np; $i++) $pgRefs[] = ($pgBase + $i * 2) . ' 0 R';

        $objs = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [" . implode(' ', $pgRefs) . "] /Count $np >>",
            3 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica      /Encoding /WinAnsiEncoding >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Courier        /Encoding /WinAnsiEncoding >>",
            6 => "<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold   /Encoding /WinAnsiEncoding >>",
        ];

        $streamObjs = [];
        for ($i = 0; $i < $np; $i++) {
            $pgObj = $pgBase + $i * 2;
            $cnObj = $pgObj + 1;
            $objs[$pgObj] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842]"
                          . " /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >> >>"
                          . " /Contents $cnObj 0 R >>";
            $objs[$cnObj]  = $this->pages[$i];
            $streamObjs[]  = $cnObj;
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
        $buf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\n";
        $buf .= "startxref\n$xref\n%%EOF";
        return $buf;
    }

    private function fontRef(int|string $font): string
    {
        if (is_int($font)) {
            return sprintf('/F%d', $font);
        }

        return '/' . ltrim($font, '/');
    }

    private function loadInlineImage(string $path): array
    {
        $mime = mime_content_type($path) ?: '';
        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($mime === 'image/jpeg' || in_array($ext, ['jpg', 'jpeg'], true)) {
            return $this->loadJpegInlineImage($path);
        }

        if ($mime === 'image/png' || $ext === 'png') {
            return $this->loadPngInlineImage($path);
        }

        throw new RuntimeException("Unsupported image format for PDF embed: {$path}");
    }

    private function loadJpegInlineImage(string $path): array
    {
        $info = @getimagesize($path);
        $bytes = file_get_contents($path);
        if ($info === false || $bytes === false || ($info['mime'] ?? '') !== 'image/jpeg') {
            throw new RuntimeException("Invalid JPEG image for PDF embed: {$path}");
        }

        return [
            'width' => (int)$info[0],
            'height' => (int)$info[1],
            'filter' => '[/ASCIIHexDecode /DCTDecode]',
            'data_hex' => strtoupper(bin2hex($bytes)),
        ];
    }

    private function loadPngInlineImage(string $path): array
    {
        [$width, $height, $rgb] = $this->decodePngToRgb($path);
        $compressed = gzcompress($rgb, 9);
        if ($compressed === false) {
            throw new RuntimeException("Failed to compress PNG image for PDF embed: {$path}");
        }

        return [
            'width' => $width,
            'height' => $height,
            'filter' => '[/ASCIIHexDecode /FlateDecode]',
            'data_hex' => strtoupper(bin2hex($compressed)),
        ];
    }

    private function decodePngToRgb(string $path): array
    {
        $bytes = file_get_contents($path);
        if ($bytes === false || !str_starts_with($bytes, "\x89PNG\r\n\x1a\n")) {
            throw new RuntimeException("Invalid PNG image for PDF embed: {$path}");
        }

        $offset = 8;
        $width = 0;
        $height = 0;
        $bitDepth = 0;
        $colorType = 0;
        $interlace = 0;
        $palette = null;
        $transparency = '';
        $idat = '';

        while ($offset + 8 <= strlen($bytes)) {
            $length = unpack('N', substr($bytes, $offset, 4))[1];
            $offset += 4;
            $type = substr($bytes, $offset, 4);
            $offset += 4;
            $chunk = substr($bytes, $offset, $length);
            $offset += $length + 4;

            switch ($type) {
                case 'IHDR':
                    $header = unpack('Nwidth/Nheight/Cbit/Ccolor/Ccompression/Cfilter/Cinterlace', $chunk);
                    $width = (int)$header['width'];
                    $height = (int)$header['height'];
                    $bitDepth = (int)$header['bit'];
                    $colorType = (int)$header['color'];
                    $interlace = (int)$header['interlace'];
                    break;

                case 'PLTE':
                    $palette = $chunk;
                    break;

                case 'tRNS':
                    $transparency = $chunk;
                    break;

                case 'IDAT':
                    $idat .= $chunk;
                    break;

                case 'IEND':
                    break 2;
            }
        }

        if ($width <= 0 || $height <= 0 || $bitDepth !== 8 || $interlace !== 0) {
            throw new RuntimeException("Unsupported PNG image format for PDF embed: {$path}");
        }

        $channels = match ($colorType) {
            0 => 1,
            2 => 3,
            3 => 1,
            4 => 2,
            6 => 4,
            default => 0,
        };
        if ($channels === 0) {
            throw new RuntimeException("Unsupported PNG color type for PDF embed: {$path}");
        }

        $raw = gzuncompress($idat);
        if ($raw === false) {
            throw new RuntimeException("Unable to decode PNG image data for PDF embed: {$path}");
        }

        $bytesPerPixel = $channels;
        $stride = $width * $bytesPerPixel;
        $pos = 0;
        $prev = '';
        $rgb = '';

        for ($row = 0; $row < $height; $row++) {
            $filter = ord($raw[$pos]);
            $pos++;
            $scanline = substr($raw, $pos, $stride);
            $pos += $stride;

            $recon = $this->unfilterPngScanline($scanline, $prev, $filter, $bytesPerPixel);
            $rgb .= $this->pngScanlineToRgb($recon, $colorType, $palette, $transparency);
            $prev = $recon;
        }

        return [$width, $height, $rgb];
    }

    private function unfilterPngScanline(string $scanline, string $prev, int $filter, int $bytesPerPixel): string
    {
        $result = '';
        $length = strlen($scanline);

        for ($i = 0; $i < $length; $i++) {
            $raw = ord($scanline[$i]);
            $left = $i >= $bytesPerPixel ? ord($result[$i - $bytesPerPixel]) : 0;
            $up = $prev !== '' ? ord($prev[$i]) : 0;
            $upLeft = ($prev !== '' && $i >= $bytesPerPixel) ? ord($prev[$i - $bytesPerPixel]) : 0;

            $value = match ($filter) {
                0 => $raw,
                1 => ($raw + $left) & 0xFF,
                2 => ($raw + $up) & 0xFF,
                3 => ($raw + intdiv($left + $up, 2)) & 0xFF,
                4 => ($raw + $this->paethPredictor($left, $up, $upLeft)) & 0xFF,
                default => throw new RuntimeException('Unsupported PNG filter type.'),
            };

            $result .= chr($value);
        }

        return $result;
    }

    private function paethPredictor(int $left, int $up, int $upLeft): int
    {
        $p = $left + $up - $upLeft;
        $pa = abs($p - $left);
        $pb = abs($p - $up);
        $pc = abs($p - $upLeft);

        if ($pa <= $pb && $pa <= $pc) {
            return $left;
        }
        if ($pb <= $pc) {
            return $up;
        }

        return $upLeft;
    }

    private function pngScanlineToRgb(string $scanline, int $colorType, ?string $palette, string $transparency): string
    {
        $rgb = '';
        $length = strlen($scanline);

        switch ($colorType) {
            case 0:
                for ($i = 0; $i < $length; $i++) {
                    $gray = ord($scanline[$i]);
                    $rgb .= chr($gray) . chr($gray) . chr($gray);
                }
                break;

            case 2:
                $rgb = $scanline;
                break;

            case 3:
                if ($palette === null) {
                    throw new RuntimeException('PNG palette missing for indexed image.');
                }
                for ($i = 0; $i < $length; $i++) {
                    $index = ord($scanline[$i]);
                    $base = $index * 3;
                    $r = ord($palette[$base] ?? "\xFF");
                    $g = ord($palette[$base + 1] ?? "\xFF");
                    $b = ord($palette[$base + 2] ?? "\xFF");
                    $alpha = isset($transparency[$index]) ? ord($transparency[$index]) : 255;
                    $rgb .= chr($this->flattenAlpha($r, $alpha))
                        . chr($this->flattenAlpha($g, $alpha))
                        . chr($this->flattenAlpha($b, $alpha));
                }
                break;

            case 4:
                for ($i = 0; $i < $length; $i += 2) {
                    $gray = ord($scanline[$i]);
                    $alpha = ord($scanline[$i + 1]);
                    $flat = $this->flattenAlpha($gray, $alpha);
                    $rgb .= chr($flat) . chr($flat) . chr($flat);
                }
                break;

            case 6:
                for ($i = 0; $i < $length; $i += 4) {
                    $r = ord($scanline[$i]);
                    $g = ord($scanline[$i + 1]);
                    $b = ord($scanline[$i + 2]);
                    $alpha = ord($scanline[$i + 3]);
                    $rgb .= chr($this->flattenAlpha($r, $alpha))
                        . chr($this->flattenAlpha($g, $alpha))
                        . chr($this->flattenAlpha($b, $alpha));
                }
                break;
        }

        return $rgb;
    }

    private function flattenAlpha(int $channel, int $alpha): int
    {
        return (int)round(($channel * $alpha + 255 * (255 - $alpha)) / 255);
    }

    private function fitImageBox(
        float $x,
        float $y,
        float $w,
        float $h,
        int $imageWidth,
        int $imageHeight,
        string $fit
    ): array {
        if ($fit !== 'contain' || $imageWidth <= 0 || $imageHeight <= 0) {
            return [$x, $y, $w, $h];
        }

        $boxRatio = $w / $h;
        $imageRatio = $imageWidth / $imageHeight;

        if ($imageRatio > $boxRatio) {
            $drawW = $w;
            $drawH = $w / $imageRatio;
            return [$x, $y + (($h - $drawH) / 2), $drawW, $drawH];
        }

        $drawH = $h;
        $drawW = $h * $imageRatio;
        return [$x + (($w - $drawW) / 2), $y, $drawW, $drawH];
    }
}


// ================================================================
//  PDF SERVICE — Form 49A style
// ================================================================
class PdfService
{
    private string $dir;
    private string $templatePath;
    private string $templateDocxPath;
    private string $fieldMapPath;

    public function __construct()
    {
        $this->dir = __DIR__ . '/../../storage/pan_forms/';
        $this->templatePath = __DIR__ . '/../../templates/pan_forms/FormCR.pdf';
        $this->templateDocxPath = __DIR__ . '/../../templates/pan_forms/FormCR.docx';
        $this->fieldMapPath = __DIR__ . '/../../templates/pan_forms/formcr_field_map.json';
        if (!is_dir($this->dir)) mkdir($this->dir, 0755, true);
    }

    public function generate(array $d): string
    {
        $ack      = preg_replace('/[^A-Za-z0-9_\-]/', '', $d['ack_no'] ?? 'FORM');
        $filename = 'PAN_APP_' . $ack . '.pdf';
        $filepath = $this->dir . $filename;

        if (!$this->hasTemplateAssets()) {
            throw new RuntimeException('Real FormCR template assets are missing.');
        }

        $this->generateFromTemplate($d, $filepath);
        return $filename;
    }

    private function s(mixed $v): string { return (string)($v ?? ''); }

    // ── Split full_name into Last / First / Middle ─────────────
    private function hasTemplateAssets(): bool
    {
        return is_file($this->templatePath)
            && is_file($this->fieldMapPath)
            && is_file($this->templateDocxPath);
    }

    private function generateFromTemplate(array $d, string $filepath): void
    {
        $map = $this->loadFieldMap();
        $values = $this->resolveTemplateValues($d);

        $overlay = new PanPdf();
        $overlay->addPage();
        $this->renderTemplateFields($overlay, $map['fields'] ?? [], $values);

        $this->saveTemplateOverlayPdf(
            $this->templatePath,
            $filepath,
            $overlay->getPageStream()
        );
    }

    private function loadFieldMap(): array
    {
        $raw = file_get_contents($this->fieldMapPath);
        if ($raw === false) {
            throw new RuntimeException('Unable to read PAN PDF field map.');
        }

        $map = json_decode($raw, true);
        if (!is_array($map)) {
            throw new RuntimeException('Invalid PAN PDF field map JSON.');
        }

        return $map;
    }

    private function resolveTemplateValues(array $d): array
    {
        $fullName = $this->firstFilled([
            $d['full_name'] ?? null,
            $d['applicant_name'] ?? null,
            $this->composeName([
                $d['first_name'] ?? null,
                $d['middle_name'] ?? null,
                $d['last_name'] ?? null,
            ]),
        ]);
        $fatherName = $this->firstFilled([
            $d['father_name'] ?? null,
            $this->composeName([
                $d['father_first_name'] ?? null,
                $d['father_middle_name'] ?? null,
                $d['father_last_name'] ?? null,
            ]),
        ]);
        $motherName = $this->firstFilled([
            $d['mother_name'] ?? null,
            $this->composeName([
                $d['mother_first_name'] ?? null,
                $d['mother_middle_name'] ?? null,
                $d['mother_last_name'] ?? null,
            ]),
        ]);

        [$last, $first, $middle] = $this->splitName($fullName);
        [$fatherLast, $fatherFirst, $fatherMiddle] = $this->splitName($fatherName);
        [$motherLast, $motherFirst, $motherMiddle] = $this->splitName($motherName);

        $gender = strtolower($this->firstFilled([
            $d['gender'] ?? null,
            $d['sex'] ?? null,
        ]));
        $title = strtolower(trim($this->firstFilled([
            $d['title'] ?? null,
            $d['salutation'] ?? null,
        ])));
        if ($title === '') {
            $title = $gender === 'female' ? 'smt' : 'shri';
        }

        $printParent = strtolower($this->firstFilled([
            $d['parent_name_for_pan'] ?? null,
            $d['print_parent_name'] ?? null,
            $d['parent_name_print'] ?? null,
            'father',
        ]));
        $addressType = strtolower($this->firstFilled([
            $d['address_type'] ?? null,
            $d['communication_address'] ?? null,
            'residence',
        ]));
        $flatNo = $this->firstFilled([
            $d['flat_no'] ?? null,
            $d['residence_no'] ?? null,
            $d['office_no'] ?? null,
        ]);
        $premises = $this->firstFilled([
            $d['premises'] ?? null,
            $d['residence_building'] ?? null,
            $d['office_name'] ?? null,
            $d['building_name'] ?? null,
        ]);
        $addressLine1 = $this->firstFilled([
            $d['address_line1'] ?? null,
            $d['residence_street'] ?? null,
            $d['office_street'] ?? null,
        ]);
        $addressLine2 = $this->firstFilled([
            $d['address_line2'] ?? null,
            $d['residence_area'] ?? null,
            $d['office_area'] ?? null,
            $d['guardian_address'] ?? null,
        ]);
        $city = $this->firstFilled([
            $d['city'] ?? null,
            $d['residence_city'] ?? null,
            $d['office_city'] ?? null,
        ]);
        $state = strtoupper($this->firstFilled([
            $d['state'] ?? null,
            $d['residence_state'] ?? null,
            $d['office_state'] ?? null,
        ]));
        $country = strtoupper($this->firstFilled([
            $d['country'] ?? null,
            $d['nationality'] ?? null,
            'INDIA',
        ]));
        $pincode = preg_replace('/\D/', '', $this->firstFilled([
            $d['pincode'] ?? null,
            $d['residence_pincode'] ?? null,
            $d['office_pincode'] ?? null,
        ]));
        $countryCode = preg_replace('/\D/', '', $this->firstFilled([
            $d['country_code'] ?? null,
            $d['std_code'] ?? null,
            $country === 'INDIA' ? '91' : '',
        ]));
        $mobile = preg_replace('/\D/', '', $this->firstFilled([
            $d['mobile'] ?? null,
            $d['mobile_no'] ?? null,
            $d['phone'] ?? null,
        ]));
        $email = $this->firstFilled([
            $d['email'] ?? null,
            $d['email_id'] ?? null,
        ]);
        $existingPan = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $this->firstFilled([
            $d['existing_pan'] ?? null,
            $d['pan_number'] ?? null,
        ])));
        $aadhaar = preg_replace('/\D/', '', $this->firstFilled([
            $d['aadhaar'] ?? null,
            $d['aadhaar_no'] ?? null,
        ]));
        $panName = $this->firstFilled([
            $d['name_on_card'] ?? null,
            $fullName,
        ]);
        $verificationName = $this->firstFilled([
            $d['verification_name'] ?? null,
            $fullName,
        ]);
        $verificationPlace = $this->firstFilled([
            $d['place'] ?? null,
            $d['verification_place'] ?? null,
            $city,
        ]);
        $verificationDate = $this->normalizeDateString($this->firstFilled([
            $d['verification_date'] ?? null,
            $d['created_at'] ?? null,
            date('Y-m-d'),
        ]));
        $dob = $this->normalizeDateString($this->s($d['dob'] ?? ''));
        $photoPath = $this->resolveUploadPath($d['photo'] ?? null);
        $signaturePath = $this->resolveUploadPath($d['signature_file'] ?? null);
        $isOfficeAddress = in_array($addressType, ['office', 'business'], true);

        return [
            'existing_pan' => $existingPan,
            'title_shri' => $title === 'shri',
            'title_smt' => $title === 'smt',
            'title_kumari' => $title === 'kumari',
            'title_ms' => $title === 'm/s',
            'name_last' => strtoupper($last),
            'name_first' => strtoupper($first),
            'name_middle' => strtoupper($middle),
            'pan_name' => strtoupper($panName),
            'father_last' => strtoupper($fatherLast),
            'father_first' => strtoupper($fatherFirst),
            'father_middle' => strtoupper($fatherMiddle),
            'mother_last' => strtoupper($motherLast),
            'mother_first' => strtoupper($motherFirst),
            'mother_middle' => strtoupper($motherMiddle),
            'print_father_name' => $printParent !== 'mother',
            'print_mother_name' => $printParent === 'mother',
            'dob' => $dob,
            'gender_male' => $gender === 'male',
            'gender_female' => $gender === 'female',
            'gender_transgender' => in_array($gender, ['transgender', 'other'], true),
            'address_residence' => !$isOfficeAddress,
            'address_office' => $isOfficeAddress,
            'flat_no' => strtoupper($flatNo),
            'premises' => strtoupper($premises),
            'address_line1' => strtoupper($addressLine1),
            'address_line2' => strtoupper($addressLine2),
            'city' => strtoupper($city),
            'state' => $state,
            'pincode' => $pincode,
            'country' => $country,
            'country_code' => substr($countryCode, 0, 3),
            'mobile' => $mobile,
            'email' => strtoupper($email),
            'aadhaar' => $aadhaar,
            'aadhaar_name' => strtoupper($fullName),
            'verification_name' => strtoupper($verificationName),
            'verification_capacity' => strtoupper($this->firstFilled([
                $d['verification_capacity'] ?? null,
                'SELF',
            ])),
            'verification_docs' => preg_replace('/\D/', '', $this->firstFilled([
                $d['verification_docs'] ?? null,
                '1',
            ])),
            'verification_place' => strtoupper($verificationPlace),
            'verification_date' => $verificationDate,
            'photo_path' => $photoPath,
            'signature_path' => $signaturePath,
        ];
    }

    private function renderTemplateFields(PanPdf $pdf, array $fields, array $values): void
    {
        foreach ($fields as $field) {
            if (!is_array($field) || empty($field['type'])) {
                continue;
            }

            $type = (string)$field['type'];
            $source = $field['source'] ?? null;
            $value = $source === null ? ($field['value'] ?? null) : ($values[$source] ?? null);
            $x = (float)($field['x'] ?? 0);
            $y = (float)($field['y'] ?? 0);
            $font = $field['font'] ?? 'TT1';
            $fontSize = (float)($field['font_size'] ?? 8);

            switch ($type) {
                case 'checkbox':
                    $pdf->markCheckbox($x, $y, (bool)$value, $font, $fontSize);
                    break;

                case 'char_boxes':
                    $pdf->textInBoxes(
                        $x,
                        $y,
                        (string)$value,
                        (int)($field['count'] ?? 0),
                        (float)($field['box_width'] ?? 12.756),
                        (float)($field['box_height'] ?? 12.256),
                        $font,
                        $fontSize
                    );
                    break;

                case 'pan_boxes':
                    $pdf->textInPanBoxes(
                        $x,
                        $y,
                        (string)$value,
                        (float)($field['box_width'] ?? 14.173),
                        (float)($field['box_height'] ?? 13.673),
                        $font,
                        $fontSize
                    );
                    break;

                case 'date_boxes':
                    $pdf->textInDateBoxes(
                        $x,
                        $y,
                        (string)$value,
                        (float)($field['box_width'] ?? 11.339),
                        (float)($field['box_height'] ?? 10.839),
                        $font,
                        $fontSize,
                        (float)($field['month_offset'] ?? 3.0),
                        (float)($field['year_offset'] ?? 6.15)
                    );
                    break;

                case 'text':
                    $pdf->text($x, $y, (string)$value, $font, $fontSize);
                    break;

                case 'image':
                    $pdf->image(
                        $x,
                        $y,
                        (float)($field['width'] ?? 0),
                        (float)($field['height'] ?? 0),
                        is_string($value) ? $value : null,
                        (string)($field['fit'] ?? 'fill')
                    );
                    break;
            }
        }
    }

    private function resolveUploadPath(?string $filename): ?string
    {
        if (empty($filename)) {
            return null;
        }

        if (is_string($filename) && preg_match('/^[A-Za-z]:[\\\\\\/]/', $filename) && is_file($filename)) {
            return $filename;
        }

        $uploadPath = __DIR__ . '/../../storage/uploads/' . basename((string)$filename);
        if (is_file($uploadPath)) {
            return $uploadPath;
        }

        return null;
    }

    private function saveTemplateOverlayPdf(string $templatePath, string $outputPath, string $overlayStream): void
    {
        $templatePdf = file_get_contents($templatePath);
        if ($templatePdf === false) {
            throw new RuntimeException('Unable to read PAN PDF template.');
        }

        $meta = $this->readTemplateMeta($templatePdf);
        $overlayObject = $meta['size'];
        $pageBlock = $this->extractObjectBlock($templatePdf, $meta['page_object']);
        $updatedPageBlock = $this->appendContentToPageBlock($pageBlock, $overlayObject);

        $append = "\n";
        $offsets = [];

        $offsets[$meta['page_object']] = strlen($templatePdf . $append);
        $append .= $updatedPageBlock . "\n";

        $offsets[$overlayObject] = strlen($templatePdf . $append);
        $append .= $overlayObject . " 0 obj\n";
        $append .= "<< /Length " . strlen($overlayStream) . " >>\n";
        $append .= "stream\n" . $overlayStream . "\nendstream\nendobj\n";

        $xrefOffset = strlen($templatePdf . $append);
        $append .= $this->buildIncrementalXref(
            $offsets,
            $meta['root_object'],
            $meta['info_object'],
            $meta['startxref'],
            $overlayObject + 1
        );
        $append .= "startxref\n" . $xrefOffset . "\n%%EOF";

        file_put_contents($outputPath, $templatePdf . $append);
    }

    private function buildIncrementalXref(array $offsets, int $rootObject, ?int $infoObject, int $prevStartXref, int $size): string
    {
        ksort($offsets);
        $xref = "xref\n";
        $chunkStart = null;
        $chunk = [];
        $lastObject = null;

        foreach ($offsets as $objectNumber => $offset) {
            if ($chunkStart === null) {
                $chunkStart = $objectNumber;
                $chunk = [$offset];
                $lastObject = $objectNumber;
                continue;
            }

            if ($objectNumber === $lastObject + 1) {
                $chunk[] = $offset;
                $lastObject = $objectNumber;
                continue;
            }

            $xref .= $this->renderXrefChunk($chunkStart, $chunk);
            $chunkStart = $objectNumber;
            $chunk = [$offset];
            $lastObject = $objectNumber;
        }

        if ($chunkStart !== null) {
            $xref .= $this->renderXrefChunk($chunkStart, $chunk);
        }

        $xref .= "trailer\n<< /Size {$size} /Root {$rootObject} 0 R";
        if ($infoObject !== null) {
            $xref .= " /Info {$infoObject} 0 R";
        }
        $xref .= " /Prev {$prevStartXref} >>\n";

        return $xref;
    }

    private function renderXrefChunk(int $startObject, array $offsets): string
    {
        $chunk = $startObject . ' ' . count($offsets) . "\n";
        foreach ($offsets as $offset) {
            $chunk .= str_pad((string)$offset, 10, '0', STR_PAD_LEFT) . " 00000 n \n";
        }

        return $chunk;
    }

    private function readTemplateMeta(string $pdf): array
    {
        if (!preg_match('/startxref\s+(\d+)\s+%%EOF\s*$/s', $pdf, $match)) {
            throw new RuntimeException('Invalid PAN PDF template xref.');
        }

        if (!preg_match_all('/trailer\s*<<(.*?)>>/s', $pdf, $trailers) || empty($trailers[1])) {
            throw new RuntimeException('Invalid PAN PDF template trailer.');
        }

        $trailer = end($trailers[1]);
        if (!preg_match('/\/Size\s+(\d+)/', $trailer, $sizeMatch)) {
            throw new RuntimeException('PAN PDF template size not found.');
        }
        if (!preg_match('/\/Root\s+(\d+)\s+0\s+R/', $trailer, $rootMatch)) {
            throw new RuntimeException('PAN PDF template root not found.');
        }

        $rootObject = (int)$rootMatch[1];
        $catalogBlock = $this->extractObjectBlock($pdf, $rootObject);
        if (!preg_match('/\/Pages\s+(\d+)\s+0\s+R/', $catalogBlock, $pagesMatch)) {
            throw new RuntimeException('PAN PDF template pages tree not found.');
        }

        $pagesBlock = $this->extractObjectBlock($pdf, (int)$pagesMatch[1]);
        if (!preg_match('/\/Kids\s*\[\s*(\d+)\s+0\s+R/', $pagesBlock, $pageMatch)) {
            throw new RuntimeException('PAN PDF template page object not found.');
        }

        preg_match('/\/Info\s+(\d+)\s+0\s+R/', $trailer, $infoMatch);

        return [
            'startxref' => (int)$match[1],
            'size' => (int)$sizeMatch[1],
            'root_object' => $rootObject,
            'info_object' => isset($infoMatch[1]) ? (int)$infoMatch[1] : null,
            'page_object' => (int)$pageMatch[1],
        ];
    }

    private function extractObjectBlock(string $pdf, int $objectNumber): string
    {
        $token = $objectNumber . ' 0 obj';
        $start = strpos($pdf, $token);
        if ($start === false) {
            throw new RuntimeException("PDF object {$objectNumber} not found.");
        }

        $end = strpos($pdf, 'endobj', $start);
        if ($end === false) {
            throw new RuntimeException("PDF object {$objectNumber} is incomplete.");
        }

        return substr($pdf, $start, ($end - $start) + strlen('endobj'));
    }

    private function appendContentToPageBlock(string $pageBlock, int $overlayObject): string
    {
        if (!preg_match('/^(\d+)\s+(\d+)\s+obj\s*(<<.*>>)\s*endobj$/s', trim($pageBlock), $matches)) {
            throw new RuntimeException('Unable to parse PAN PDF page object.');
        }

        $dict = $matches[3];
        if (preg_match('/\/Contents\s*\[(.*?)\]/s', $dict, $contentsMatch)) {
            $contents = trim($contentsMatch[1]);
            $replacement = '/Contents[ ' . $contents . ' ' . $overlayObject . ' 0 R ]';
            $dict = preg_replace('/\/Contents\s*\[(.*?)\]/s', $replacement, $dict, 1);
        } elseif (preg_match('/\/Contents\s+(\d+\s+\d+\s+R)/', $dict, $contentsMatch)) {
            $replacement = '/Contents[ ' . trim($contentsMatch[1]) . ' ' . $overlayObject . ' 0 R ]';
            $dict = preg_replace('/\/Contents\s+\d+\s+\d+\s+R/', $replacement, $dict, 1);
        } else {
            throw new RuntimeException('PAN PDF page contents not found.');
        }

        return $matches[1] . ' ' . $matches[2] . " obj\n" . $dict . "\nendobj";
    }

    private function splitName(string $full): array
    {
        $parts  = array_filter(explode(' ', trim($full)));
        $last   = array_pop($parts) ?? '';
        $first  = array_shift($parts) ?? '';
        $middle = implode(' ', $parts);
        return [$last, $first, $middle];
    }

    private function firstFilled(array $values): string
    {
        foreach ($values as $value) {
            $text = trim($this->s($value));
            if ($text !== '') {
                return $text;
            }
        }

        return '';
    }

    private function composeName(array $parts): string
    {
        $clean = [];
        foreach ($parts as $part) {
            $text = trim($this->s($part));
            if ($text !== '') {
                $clean[] = $text;
            }
        }

        return implode(' ', $clean);
    }

    private function normalizeDateString(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        try {
            return (new DateTimeImmutable($value))->format('Y-m-d');
        } catch (Throwable) {
            return $value;
        }
    }

    // ================================================================
    //  MAIN BUILDER — Official NSDL Form 49A
    // ================================================================
    private function buildForm49A(array $d): PanPdf
    {
        $pdf = new PanPdf();
        $pdf->addPage();
        $pdf->setLW(0.5);

        $LM  = 28;   // left margin
        $RM  = 567;  // right margin (page width - 28)
        $FW  = $RM - $LM;  // form width = 539

        // ── Outer border ──────────────────────────────────────────
        $pdf->rect($LM, 20, $FW, 800, 'S');

        // ================================================================
        //  HEADER BLOCK
        // ================================================================
        $y = 20;

        // Title bar
        $pdf->rect($LM, $y, $FW, 14, 'B', [0,0,0], [1,1,1]);
        $pdf->textC($LM, $y + 10.5, $FW,
            'Request For New PAN Card Or/ And Changes Or Correction in PAN Data',
            2, 7.5);
        $y += 14;

        // Photo boxes and PAN row section
        $pdf->line($LM, $y, $RM, $y, 0.5);

        // Left photo/signature area — two boxes stacked
        $photoW = 72;  $photoH = 90;
        $sigH   = 26;
        $pdf->rect($LM, $y, $photoW, $photoH + $sigH, 'S');  // outer frame

        // Left photo box
        $pdf->photoBox($LM + 2, $y + 2, $photoW - 4, $photoH - 4,
            "Only 'Individuals' to affix", "recent photograph (3.5 cm x 2.5 cm)");

        // Signature instructions under left photo
        $pdf->text($LM + 2, $y + $photoH + 4,  'Signature / Left thumb', 1, 4.5, [0.3,0.3,0.3]);
        $pdf->text($LM + 2, $y + $photoH + 10, 'impression across this', 1, 4.5, [0.3,0.3,0.3]);
        $pdf->text($LM + 2, $y + $photoH + 16, 'photo',                   1, 4.5, [0.3,0.3,0.3]);

        // Right photo box
        $photoRX = $RM - $photoW;
        $pdf->rect($photoRX, $y, $photoW, $photoH, 'S');
        $pdf->photoBox($photoRX + 2, $y + 2, $photoW - 4, $photoH - 4,
            "Only 'Individuals' to affix", "recent photograph (3.5 cm x 2.5 cm)");

        // ── PAN Number ────────────────────────────────────────────
        $panX = $LM + $photoW + 10;
        $panW = $RM - $photoRX - $photoW - 20;   // width available in centre
        $panAreaW = $RM - $panX - $photoW - 10;

        $pdf->text($panX, $y + 14, 'Permanent Account Number (PAN)', 1, 7, [0.3,0.3,0.3]);
        // 10 PAN boxes centred in area
        $panBW     = 19;
        $panTotal  = 10 * $panBW;
        $panMid    = $panX + ($panAreaW - $panTotal) / 2;
        $pdf->panRow($panMid, $y + 18, $this->s($d['existing_pan'] ?? ''));

        // Instruction text
        $pdf->text($panX, $y + 40, "Please read Instructions 'h' and 'i' for selecting boxes on left margin.", 1, 5.5, [0.4,0.4,0.4]);

        // Right photo label below
        $pdf->text($photoRX + 2, $y + $photoH + 4,  'Signature / Left thumb', 1, 4.5, [0.3,0.3,0.3]);
        $pdf->text($photoRX + 2, $y + $photoH + 10, 'impression', 1, 4.5, [0.3,0.3,0.3]);

        $y += $photoH + $sigH + 2;

        // ── Horizontal line ───────────────────────────────────────
        $pdf->line($LM, $y, $RM, $y, 0.5);

        // ================================================================
        //  SECTION 1 — FULL NAME
        // ================================================================
        $sec1Y = $y;
        $secW  = $FW;

        $pdf->secBar($LM, $y, $secW, ' 1  Full Name (Full expanded name to be mentioned as appearing in proof of identity/address', 11);
        $pdf->text($LM + 3, $y + 19, "documents; initials are not permitted)", 1, 6);
        $y += 22;

        // Title checkboxes
        $pdf->text($LM + 3, $y + 6, 'Please select title,', 1, 6.5);
        $pdf->text($LM + 62, $y + 6, 'as applicable', 1, 6.5);
        $title = strtolower($this->s($d['title'] ?? ''));
        $pdf->chk($LM + 100, $y, $title === 'shri', 'Shri', 7);
        $pdf->chk($LM + 145, $y, $title === 'smt',  'Smt', 7);
        $pdf->chk($LM + 185, $y, $title === 'kumari', 'Kumari', 7);
        $pdf->chk($LM + 235, $y, $title === 'm/s', 'M/s', 7);

        // Right top: Signature / Left thumb box
        $sigBoxX = $RM - 100;
        $pdf->rect($sigBoxX, $y - 8, 98, 38, 'S');
        $pdf->textC($sigBoxX, $y + 4, 98, 'Signature / Left thumb impression', 1, 5, [0.4,0.4,0.4]);

        $y += 14;

        // Last Name / Surname row
        $pdf->rect($LM, $y, $secW, 9, 'B', [0.7,0.7,0.7], [0.88,0.88,0.88]);
        $pdf->text($LM + 3, $y + 6.5, 'Last Name / Surname', 1, 6);
        $y += 9;

        [$last, $first, $middle] = $this->splitName($this->s($d['full_name']));
        $pdf->charRow($LM + 3, $y + 1, $last, 28, 13, 11);
        $y += 14;

        // First Name row
        $pdf->rect($LM, $y, $secW, 9, 'B', [0.7,0.7,0.7], [0.88,0.88,0.88]);
        $pdf->text($LM + 3, $y + 6.5, 'First Name', 1, 6);
        $y += 9;
        $pdf->charRow($LM + 3, $y + 1, $first, 28, 13, 11);
        $y += 14;

        // Middle Name row
        $pdf->rect($LM, $y, $secW, 9, 'B', [0.7,0.7,0.7], [0.88,0.88,0.88]);
        $pdf->text($LM + 3, $y + 6.5, 'Middle Name', 1, 6);
        $y += 9;
        $pdf->charRow($LM + 3, $y + 1, $middle, 28, 13, 11);
        $y += 14;

        // Name on PAN card
        $pdf->rect($LM, $y, $secW, 9, 'B', [0.7,0.7,0.7], [0.88,0.88,0.88]);
        $pdf->text($LM + 3, $y + 6.5, 'Name you would like it printed on the PAN card', 1, 6);
        $y += 9;
        $pdf->charRow($LM + 3, $y + 1, $this->s($d['full_name']), 32, 13, 11);
        $y += 16;
        $pdf->line($LM, $y, $RM, $y, 0.4);

        // ================================================================
        //  SECTION 2 — DETAILS OF PARENTS
        // ================================================================
        $pdf->secBar($LM, $y, $secW, ' 2  Details of Parents (applicable only for Individual applicants)', 10);
        $y += 10;

        // Father's Name
        $pdf->rect($LM, $y, $secW, 9, 'B', [0.7,0.7,0.7], [0.88,0.88,0.88]);
        $pdf->text($LM + 3, $y + 6.5, "Father's Name (Mandatory. Even married women should fill in father's name only)", 1, 5.5);
        $y += 9;

        [$fLast, $fFirst, $fMiddle] = $this->splitName($this->s($d['father_name']));
        $pdf->text($LM + 3, $y + 6, 'Last Name / Surname', 1, 6, [0.4,0.4,0.4]);
        $pdf->charRow($LM + 3, $y + 8, $fLast, 24, 13, 11);
        $y += 22;
        $pdf->text($LM + 3, $y + 6, 'First Name', 1, 6, [0.4,0.4,0.4]);
        $pdf->charRow($LM + 3, $y + 8, $fFirst, 24, 13, 11);
        $y += 22;
        $pdf->text($LM + 3, $y + 6, 'Middle Name', 1, 6, [0.4,0.4,0.4]);
        $pdf->charRow($LM + 3, $y + 8, $fMiddle, 24, 13, 11);
        $y += 22;

        // Mother's Name (optional)
        $pdf->rect($LM, $y, $secW, 9, 'B', [0.7,0.7,0.7], [0.88,0.88,0.88]);
        $pdf->text($LM + 3, $y + 6.5, "Mother's Name (optional)", 1, 5.5);
        $y += 9;

        [$mLast, $mFirst, $mMiddle] = $this->splitName($this->s($d['mother_name']));
        $pdf->text($LM + 3, $y + 6, 'Last Name / Surname', 1, 6, [0.4,0.4,0.4]);
        $pdf->charRow($LM + 3, $y + 8, $mLast, 24, 13, 11);
        $y += 22;
        $pdf->text($LM + 3, $y + 6, 'First Name', 1, 6, [0.4,0.4,0.4]);
        $pdf->charRow($LM + 3, $y + 8, $mFirst, 24, 13, 11);
        $y += 22;
        $pdf->text($LM + 3, $y + 6, 'Middle Name', 1, 6, [0.4,0.4,0.4]);
        $pdf->charRow($LM + 3, $y + 8, $mMiddle, 24, 13, 11);
        $y += 22;

        // Print Father's / Mother's name on PAN card
        $pdf->text($LM + 3, $y + 7,
            "Select the name of either father or mother which you may like to be printed on PAN card (Select one only)",
            1, 5.5);
        $y += 14;
        $pdf->text($LM + 3, $y + 7,
            "(In case no option is provided then PAN card will be issued with father's name)", 1, 5.5);
        $pdf->chk($LM + 195, $y, true,  "Father's Name", 6.5);
        $pdf->chk($LM + 290, $y, false, "Mother's Name", 6.5);
        $pdf->text($LM + 380, $y + 7, '(Please tick as applicable)', 1, 5.5, [0.4,0.4,0.4]);
        $y += 16;
        $pdf->line($LM, $y, $RM, $y, 0.4);

        // ================================================================
        //  SECTION 3 — DATE OF BIRTH
        // ================================================================
        $dobLabel = ' 3  Date of Birth/Incorporation/Agreement/Partnership/Trust Deed/ Formation of Body of individuals or Association of Persons';
        $pdf->secBar($LM, $y, $secW, $dobLabel, 10);
        $y += 10;

        // Checkbox on left margin
        $pdf->chk($LM + 3, $y + 3, true, '', 0);
        // DOB label
        $pdf->text($LM + 14, $y + 9, 'Day', 1, 6.5, [0.4,0.4,0.4]);
        $pdf->text($LM + 40, $y + 9, 'Month', 1, 6.5, [0.4,0.4,0.4]);
        $pdf->text($LM + 72, $y + 9, 'Year', 1, 6.5, [0.4,0.4,0.4]);
        $pdf->dateRow($LM + 14, $y + 11, $this->s($d['dob']));
        $y += 30;
        $pdf->line($LM, $y, $RM, $y, 0.4);

        // ================================================================
        //  SECTION 4 — GENDER
        // ================================================================
        $pdf->secBar($LM, $y, $secW, ' 4  Gender (for \'Individual\' applicant only)', 10);
        $y += 10;

        $gender = strtolower($this->s($d['gender']));
        $pdf->chk($LM + 3,   $y + 3, true,   '', 0);   // section checkbox
        $pdf->chk($LM + 16,  $y + 3, $gender === 'male',        'Male',        7.5);
        $pdf->chk($LM + 85,  $y + 3, $gender === 'female',      'Female',      7.5);
        $pdf->chk($LM + 155, $y + 3, $gender === 'other',       'Transgender', 7.5);
        $pdf->text($RM - 120, $y + 9, '(Please tick as applicable)', 1, 5.5, [0.4,0.4,0.4]);
        $y += 18;
        $pdf->line($LM, $y, $RM, $y, 0.4);

        // ================================================================
        //  SECTION 5 — Photo Mismatch
        // ================================================================
        $pdf->secBar($LM, $y, $secW, ' 5  Photo Mismatch', 10);
        $y += 10;
        $pdf->line($LM, $y, $RM, $y, 0.4);

        // ================================================================
        //  SECTION 6 — Signature Mismatch
        // ================================================================
        $pdf->secBar($LM, $y, $secW, ' 6  Signature Mismatch', 10);
        $y += 10;
        $pdf->line($LM, $y, $RM, $y, 0.4);

        // ================================================================
        //  SECTION 7 — ADDRESS FOR COMMUNICATION
        // ================================================================
        $pdf->secBar($LM, $y, $secW,
            ' 7  Address for Communication', 10);
        $y += 10;

        // Residence / Office checkboxes
        $pdf->chk($LM + 3, $y + 2, true, '', 0);
        $pdf->chk($LM + 16, $y + 2, true, 'Residence', 7);
        $pdf->chk($LM + 95, $y + 2, false, 'Office', 7);
        $pdf->text($RM - 130, $y + 8, '(Please tick as applicable)', 1, 5.5, [0.4,0.4,0.4]);
        $y += 16;

        // Address fields
        $addrFields = [
            ['Name of Office (to be filled only in case of office address)', ''],
            ['Flat/Room/ Door / Block No.',                $d['flat_no']        ?? ''],
            ['Name of Premises/ Building/Village',         $d['premises']       ?? ''],
            ['Road/Street/ Lane/Post Office',              $d['address_line1']  ?? ''],
            ['Area / Locality / Taluka / Sub- Division',   $d['address_line2']  ?? ''],
            ['Town / City / District',                     $d['city']           ?? ''],
        ];

        foreach ($addrFields as [$lbl, $val]) {
            $pdf->rect($LM, $y, $secW, 9, 'B', [0.7,0.7,0.7], [0.88,0.88,0.88]);
            $pdf->text($LM + 3, $y + 6.5, $lbl, 1, 5.5);
            $y += 9;
            $pdf->charRow($LM + 3, $y + 1, $this->s($val), 30, 13, 11);
            $y += 14;
        }

        // State / Union Territory + Pincode + Country
        $pdf->rect($LM, $y, $secW, 9, 'B', [0.7,0.7,0.7], [0.88,0.88,0.88]);
        $pdf->text($LM + 3, $y + 6.5, 'State / Union Territory', 1, 5.5);
        $pdf->text($LM + 190, $y + 6.5, 'Pincode / Zip code', 1, 5.5);
        $pdf->text($LM + 310, $y + 6.5, 'Country Name', 1, 5.5);
        $y += 9;

        // State value — full text
        $pdf->text($LM + 3, $y + 8, strtoupper($this->s($d['state'])), 4, 8);
        // Pincode boxes
        $pdf->charRow($LM + 190, $y + 1, $this->s($d['pincode']), 6, 13, 11);
        // Country
        $pdf->text($LM + 310, $y + 8, strtoupper($this->s($d['country'] ?? 'INDIA')), 4, 8);
        $y += 14;
        $pdf->line($LM, $y, $RM, $y, 0.4);

        // ================================================================
        //  SECTION 8 — Update Other Address
        // ================================================================
        $pdf->secBar($LM, $y, $secW,
            ' 8  If you desire to update your other address also, give required details in additional sheet.', 10);
        $y += 10;
        $pdf->line($LM, $y, $RM, $y, 0.4);

        // ================================================================
        //  SECTION 9 — TELEPHONE / EMAIL
        // ================================================================
        $pdf->secBar($LM, $y, $secW, ' 9  Telephone Number & Email ID details', 10);
        $y += 10;

        $mobile = preg_replace('/\D/', '', $this->s($d['mobile']));

        $pdf->text($LM + 3, $y + 7, 'Country code', 1, 5.5, [0.4,0.4,0.4]);
        $pdf->text($LM + 55, $y + 7, 'Area/STD Code', 1, 5.5, [0.4,0.4,0.4]);
        $pdf->text($LM + 130, $y + 7, 'Telephone / Mobile number', 1, 5.5, [0.4,0.4,0.4]);
        $y += 10;

        // Country code boxes (e.g. 91)
        $pdf->charRow($LM + 3,  $y, '91', 3, 13, 11);
        // STD / Area code boxes
        $pdf->charRow($LM + 55, $y, '',   3, 13, 11);
        // Mobile number boxes
        $pdf->charRow($LM + 130, $y, $mobile, 10, 13, 11);
        $y += 16;

        // Email ID
        $pdf->rect($LM, $y, $secW, 9, 'B', [0.7,0.7,0.7], [0.88,0.88,0.88]);
        $pdf->text($LM + 3, $y + 6.5, 'Email ID', 1, 5.5);
        $y += 9;
        $email = $this->s($d['email']);
        $pdf->charRow($LM + 3, $y + 1, $email, 38, 12.5, 11);
        $y += 16;
        $pdf->line($LM, $y, $RM, $y, 0.4);

        // ================================================================
        //  SECTION 10 — AADHAAR
        // ================================================================
        $pdf->secBar($LM, $y, $secW, ' 10  AADHAAR number (if allotted)', 10);
        $y += 10;

        $pdf->chk($LM + 3, $y + 2, true, '', 0);
        $pdf->aadhaarRow($LM + 20, $y + 1, $this->s($d['aadhaar']));

        // Label: Name as per AADHAAR letter/card
        $pdf->text($LM + 3, $y + 16, 'Name as per AADHAAR letter/card', 1, 5.5, [0.4,0.4,0.4]);
        $y += 18;
        $pdf->charRow($LM + 3, $y + 1, $this->s($d['full_name']), 28, 13, 11);
        $y += 16;
        $pdf->line($LM, $y, $RM, $y, 0.4);

        // ================================================================
        //  SECTION 11 — OTHER PAN NUMBERS
        // ================================================================
        $pdf->secBar($LM, $y, $secW,
            ' 11  Mention other Permanent Account Numbers (PANs) inadvertently allotted to you', 10);
        $y += 10;

        $col4 = $FW / 4;
        for ($c = 0; $c < 4; $c++) {
            $cx = $LM + $c * $col4;
            $pdf->text($cx + 3, $y + 7, 'PAN ' . ($c + 1), 1, 6, [0.4,0.4,0.4]);
            $pdf->charRow($cx + 28, $y + 1, '', 10, 11, 11);
            if ($c < 3) $pdf->line($cx + $col4, $y, $cx + $col4, $y + 14, 0.3);
        }
        $y += 16;
        $pdf->line($LM, $y, $RM, $y, 0.4);

        // ================================================================
        //  SECTION 12 — VERIFICATION / DECLARATION
        // ================================================================
        $pdf->secBar($LM, $y, $secW, ' 12  Verification', 10);
        $y += 10;

        $name  = $this->s($d['full_name']);
        $srcOf = 'SELF';

        // Line 1
        $pdf->text($LM + 3, $y + 7,
            'I/We ', 1, 6.5);
        $pdf->charRow($LM + 22, $y + 1, $name, 22, 12, 10);
        $pdf->text($LM + 22 + 22 * 12 + 4, $y + 7,
            ', the applicant, in the capacity of ', 1, 6.5);
        $capX = $LM + 22 + 22 * 12 + 4 + 130;
        $pdf->charRow($capX, $y + 1, $srcOf, 8, 12, 10);
        $pdf->text($capX + 8 * 12 + 4, $y + 7, 'do hereby', 1, 6.5);
        $y += 14;

        $pdf->text($LM + 3, $y + 7,
            'declare that what is stated above is true to the best of my/our information and belief.', 1, 6.5);
        $y += 11;

        $pdf->text($LM + 3, $y + 7, 'I/We have enclosed', 1, 6.5);
        $pdf->charRow($LM + 75, $y + 1, '1', 2, 13, 11);
        $pdf->text($LM + 103, $y + 7, '(number of documents) in support of proposed changes / corrections.', 1, 6.5);
        $y += 14;

        // Place row
        $pdf->text($LM + 3, $y + 7, 'Place', 1, 6.5);
        $pdf->rect($LM + 25, $y, 100, 12, 'S');
        $pdf->text($LM + 28, $y + 8.5, $this->s($d['city']), 4, 7);
        $y += 16;

        // Date row
        $pdf->text($LM + 3, $y + 7, 'Date', 1, 6.5);
        $pdf->dateRow($LM + 25, $y, $this->s($d['created_at'] ?? date('Y-m-d')));
        $y += 22;

        // Signature box (bottom right)
        $sigW = 130; $sigH2 = 40;
        $sigX = $RM - $sigW;
        $pdf->rect($sigX, $y - 62, $sigW, $sigH2 + 22, 'S');
        $pdf->textC($sigX, $y - 62 + $sigH2 + 14, $sigW,
            'Signature / Left Thumb Impression of', 1, 5.5, [0.4,0.4,0.4]);
        $pdf->textC($sigX, $y - 62 + $sigH2 + 21, $sigW,
            'Applicant (inside the box)', 1, 5.5, [0.4,0.4,0.4]);

        // ACK strip at very bottom
        $ackY = 808;
        $pdf->line($LM, $ackY, $RM, $ackY, 0.8);
        $pdf->rect($LM, $ackY + 1, $FW, 12, 'B', [0,0,0], [0.9,0.9,0.9]);
        $pdf->text($LM + 4, $ackY + 9,
            'ACK No: ' . $this->s($d['ack_no']) . '   |   ' .
            'Service: ' . $this->s($d['service_type']) . '   |   ' .
            'Date: ' . date('d/m/Y', strtotime($this->s($d['created_at'] ?? 'now'))),
            1, 6.5);

        return $pdf;
    }
}
