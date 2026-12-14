<?php

namespace App\Support\Docx;

use RuntimeException;
use ZipArchive;

/**
 * Penyusun dokumen Word (.docx) sederhana tanpa dependensi tambahan.
 *
 * Dokumen dibangun dari elemen teks (judul, subjudul, heading, paragraf, tabel)
 * lalu dikemas menjadi arsip Office Open XML memakai ekstensi PHP zip.
 */
class WordDocument
{
    private const NAMESPACE_WORDPROCESSING = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    private const NAMESPACE_RELATIONSHIPS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const LEBAR_TABEL = 9300;

    /**
     * @var list<string>
     */
    private array $blocks = [];

    public function title(string $text): self
    {
        $this->blocks[] = $this->paragraphElement($text, [
            'bold' => true,
            'size' => 40,
            'color' => '1A365D',
            'align' => 'center',
            'after' => 80,
        ]);

        return $this;
    }

    public function subtitle(string $text): self
    {
        $this->blocks[] = $this->paragraphElement($text, [
            'size' => 20,
            'color' => '4A5568',
            'align' => 'center',
            'after' => 320,
        ]);

        return $this;
    }

    public function heading(string $text, int $level = 1): self
    {
        $this->blocks[] = $this->paragraphElement($text, [
            'bold' => true,
            'size' => $level === 1 ? 30 : 26,
            'color' => $level === 1 ? '1A365D' : '2B6CB0',
            'before' => $level === 1 ? 320 : 240,
            'after' => 120,
            'keepNext' => true,
        ]);

        return $this;
    }

    public function paragraph(string $text, string $align = 'left'): self
    {
        foreach ($this->lines($text) as $line) {
            $this->blocks[] = $this->paragraphElement($line, ['align' => $align]);
        }

        return $this;
    }

    public function strong(string $text): self
    {
        foreach ($this->lines($text) as $line) {
            $this->blocks[] = $this->paragraphElement($line, ['bold' => true]);
        }

        return $this;
    }

    public function note(string $text): self
    {
        $this->blocks[] = $this->paragraphElement($text, [
            'size' => 18,
            'color' => '596A63',
            'after' => 160,
        ]);

        return $this;
    }

    public function pageBreak(): self
    {
        $this->blocks[] = '<w:p><w:r><w:br w:type="page"/></w:r></w:p>';

        return $this;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<int|float|string|null>>  $rows
     * @param  list<int|float>|null  $bobot  Bobot lebar kolom relatif; null berarti sama rata.
     */
    public function table(array $headers, array $rows, ?array $bobot = null): self
    {
        if ($headers === []) {
            return $this;
        }

        $kolom = count($headers);
        $lebar = $this->lebarKolom($kolom, $bobot);

        $xml = '<w:tbl><w:tblPr><w:tblW w:w="'.self::LEBAR_TABEL.'" w:type="dxa"/>'
            .'<w:tblBorders>'
            .'<w:top w:val="single" w:sz="4" w:space="0" w:color="CBD5E0"/>'
            .'<w:left w:val="single" w:sz="4" w:space="0" w:color="CBD5E0"/>'
            .'<w:bottom w:val="single" w:sz="4" w:space="0" w:color="CBD5E0"/>'
            .'<w:right w:val="single" w:sz="4" w:space="0" w:color="CBD5E0"/>'
            .'<w:insideH w:val="single" w:sz="4" w:space="0" w:color="CBD5E0"/>'
            .'<w:insideV w:val="single" w:sz="4" w:space="0" w:color="CBD5E0"/>'
            .'</w:tblBorders>'
            .'<w:tblLayout w:type="fixed"/>'
            .'</w:tblPr><w:tblGrid>';

        foreach ($lebar as $width) {
            $xml .= '<w:gridCol w:w="'.$width.'"/>';
        }

        $xml .= '</w:tblGrid>'.$this->tableRow($headers, true, $lebar);

        foreach ($rows as $row) {
            $sel = array_map(fn (int|float|string|null $isi): string => (string) ($isi ?? ''), array_values($row));
            $sel = array_pad($sel, $kolom, '');

            $xml .= $this->tableRow(array_slice($sel, 0, $kolom), false, $lebar);
        }

        $this->blocks[] = $xml.'</w:tbl><w:p><w:pPr><w:spacing w:after="120"/></w:pPr></w:p>';

        return $this;
    }

    public function build(): string
    {
        $document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:document xmlns:w="'.self::NAMESPACE_WORDPROCESSING.'" xmlns:r="'.self::NAMESPACE_RELATIONSHIPS.'">'
            .'<w:body>'.implode('', $this->blocks)
            .'<w:sectPr><w:pgSz w:w="11906" w:h="16838"/>'
            .'<w:pgMar w:top="1247" w:right="1247" w:bottom="1247" w:left="1247" w:header="708" w:footer="708" w:gutter="0"/>'
            .'</w:sectPr></w:body></w:document>';

        $direktori = storage_path('app');

        if (! is_dir($direktori) && ! mkdir($direktori, 0755, true) && ! is_dir($direktori)) {
            throw new RuntimeException('Direktori sementara untuk dokumen Word tidak dapat dibuat.');
        }

        $berkas = tempnam($direktori, 'docx');

        if ($berkas === false) {
            throw new RuntimeException('Berkas sementara untuk dokumen Word tidak dapat dibuat.');
        }

        $zip = new ZipArchive;

        if ($zip->open($berkas, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($berkas);

            throw new RuntimeException('Arsip dokumen Word tidak dapat dibuat.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->packageRelationshipsXml());
        $zip->addFromString('docProps/core.xml', $this->corePropertiesXml());
        $zip->addFromString('word/_rels/document.xml.rels', $this->documentRelationshipsXml());
        $zip->addFromString('word/styles.xml', $this->stylesXml());
        $zip->addFromString('word/document.xml', $document);

        $tertutup = $zip->close();
        $isi = $tertutup ? file_get_contents($berkas) : false;

        @unlink($berkas);

        if ($isi === false) {
            throw new RuntimeException('Dokumen Word gagal dikemas.');
        }

        return $isi;
    }

    /**
     * @param  array<string, int|string|bool>  $options
     */
    private function paragraphElement(string $text, array $options = []): string
    {
        $spacing = '<w:spacing w:after="'.($options['after'] ?? 120).'" w:line="276" w:lineRule="auto"/>';

        if (isset($options['before'])) {
            $spacing = '<w:spacing w:before="'.$options['before'].'" w:after="'.($options['after'] ?? 120).'" w:line="276" w:lineRule="auto"/>';
        }

        $pPr = '<w:pPr>'.(($options['keepNext'] ?? false) ? '<w:keepNext/>' : '').$spacing;

        if (($options['align'] ?? 'left') !== 'left') {
            $pPr .= '<w:jc w:val="'.$options['align'].'"/>';
        }

        $pPr .= '</w:pPr>';

        $rPr = '<w:rPr>';

        if ($options['bold'] ?? false) {
            $rPr .= '<w:b/><w:bCs/>';
        }

        if (isset($options['color'])) {
            $rPr .= '<w:color w:val="'.$options['color'].'"/>';
        }

        if (isset($options['size'])) {
            $rPr .= '<w:sz w:val="'.$options['size'].'"/><w:szCs w:val="'.$options['size'].'"/>';
        }

        $rPr .= '</w:rPr>';

        return '<w:p>'.$pPr.'<w:r>'.$rPr.'<w:t xml:space="preserve">'.$this->escape($text).'</w:t></w:r></w:p>';
    }

    /**
     * @param  list<string>  $cells
     * @param  list<int>  $lebar
     */
    private function tableRow(array $cells, bool $header, array $lebar): string
    {
        $xml = $header ? '<w:tr><w:trPr><w:tblHeader/></w:trPr>' : '<w:tr>';

        foreach (array_values($cells) as $index => $cell) {
            $xml .= '<w:tc><w:tcPr><w:tcW w:w="'.$lebar[$index].'" w:type="dxa"/>'
                .($header ? '<w:shd w:val="clear" w:color="auto" w:fill="EDF2F7"/>' : '')
                .'</w:tcPr><w:p><w:pPr><w:spacing w:before="40" w:after="40" w:line="240" w:lineRule="auto"/></w:pPr>'
                .'<w:r><w:rPr><w:sz w:val="20"/><w:szCs w:val="20"/>'.($header ? '<w:b/><w:bCs/>' : '').'</w:rPr>'
                .'<w:t xml:space="preserve">'.$this->escape($this->singleLine((string) $cell)).'</w:t></w:r></w:p></w:tc>';
        }

        return $xml.'</w:tr>';
    }

    /**
     * @param  list<int|float>|null  $bobot
     * @return list<int>
     */
    private function lebarKolom(int $kolom, ?array $bobot): array
    {
        $bobot = is_array($bobot) && count($bobot) === $kolom && array_sum($bobot) > 0
            ? array_map(fn (int|float $nilai): float => (float) $nilai, $bobot)
            : array_fill(0, $kolom, 1.0);

        $total = array_sum($bobot);
        $lebar = array_map(
            fn (float $nilai): int => (int) round(self::LEBAR_TABEL * $nilai / $total),
            $bobot,
        );

        $selisih = self::LEBAR_TABEL - array_sum($lebar);
        $lebar[$kolom - 1] += $selisih;

        return $lebar;
    }

    /**
     * @return list<string>
     */
    private function lines(string $text): array
    {
        $lines = preg_split('/\R/u', $text) ?: [];

        return array_values(array_filter($lines, fn (string $line): bool => $line !== ''));
    }

    private function singleLine(string $text): string
    {
        return trim((string) preg_replace('/\R+/u', ' ', $text));
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            .'<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            .'</Types>';
    }

    private function packageRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'</Relationships>';
    }

    private function documentRelationshipsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';
    }

    private function corePropertiesXml(): string
    {
        $sekarang = gmdate('Y-m-d\TH:i:s\Z');
        $judul = $this->escape(config('pemancingan.nama', 'Kolam Pemancingan Bima'));
        $pembuat = 'Aplikasi '.$judul;

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties"'
            .' xmlns:dc="http://purl.org/dc/elements/1.1/"'
            .' xmlns:dcterms="http://purl.org/dc/terms/"'
            .' xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:title>'.$judul.'</dc:title>'
            .'<dc:creator>'.$pembuat.'</dc:creator>'
            .'<cp:lastModifiedBy>'.$pembuat.'</cp:lastModifiedBy>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.$sekarang.'</dcterms:created>'
            .'<dcterms:modified xsi:type="dcterms:W3CDTF">'.$sekarang.'</dcterms:modified>'
            .'</cp:coreProperties>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<w:styles xmlns:w="'.self::NAMESPACE_WORDPROCESSING.'">'
            .'<w:docDefaults><w:rPrDefault><w:rPr>'
            .'<w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:eastAsia="Calibri" w:cs="Calibri"/>'
            .'<w:sz w:val="22"/><w:szCs w:val="22"/>'
            .'<w:lang w:val="id-ID" w:eastAsia="id-ID" w:bidi="ar-SA"/>'
            .'</w:rPr></w:rPrDefault>'
            .'<w:pPrDefault><w:pPr><w:spacing w:after="120" w:line="276" w:lineRule="auto"/></w:pPr></w:pPrDefault>'
            .'</w:docDefaults>'
            .'<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
            .'<w:style w:type="table" w:default="1" w:styleId="TableNormal"><w:name w:val="Normal Table"/>'
            .'<w:semiHidden/><w:unhideWhenUsed/><w:tblPr><w:tblInd w:w="0" w:type="dxa"/>'
            .'<w:tblCellMar><w:top w:w="0" w:type="dxa"/><w:left w:w="108" w:type="dxa"/>'
            .'<w:bottom w:w="0" w:type="dxa"/><w:right w:w="108" w:type="dxa"/></w:tblCellMar>'
            .'</w:tblPr></w:style>'
            .'</w:styles>';
    }
}
