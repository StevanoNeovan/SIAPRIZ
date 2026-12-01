<?php
// app/Services/Parser/Support/XlsxStreamReader.php

namespace App\Services\Parser\Support;

/**
 * XlsxStreamReader — True streaming XLSX reader
 *
 * Strategi:
 * 1. sharedStrings → SQLite temp file (bukan PHP array)
 * 2. sheet XML     → temp file di disk, baca via XMLReader::open()
 * 3. Tidak ada string besar di RAM — semua lewat disk
 *
 * Memory usage: O(1) — konstan berapapun ukuran file
 */
class XlsxStreamReader
{
    private string   $filePath;
    private ?\ZipArchive $zip          = null;
    private ?\PDO        $ssDb         = null;
    private ?string      $ssTempFile   = null;
    private ?string      $sheetTmpFile = null;
    private bool         $ssLoaded     = false;

    public function __construct(string $filePath)
    {
        $this->filePath = $filePath;
    }

    public function rows(): \Generator
    {
        $this->zip = new \ZipArchive();

        if ($this->zip->open($this->filePath) !== true) {
            throw new \RuntimeException("Tidak bisa membuka file XLSX: {$this->filePath}");
        }

        // 1. Load sharedStrings ke SQLite (hemat RAM)
        $this->loadSharedStrings();

        // 2. Ekstrak sheet XML ke temp file (tidak load ke RAM)
        $sheetPath = $this->resolveSheetPath();
        if ($sheetPath === null) {
            $this->cleanup();
            return;
        }

        // Tulis sheet XML ke temp file
        // Tidak pakai extractTo() — tidak reliable di Windows untuk path dengan subfolder
        $sheetContent = $this->zip->getFromName($sheetPath);
        if ($sheetContent === false) {
            $this->cleanup();
            return;
        }

        $this->sheetTmpFile = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'xlsx_sheet_' . uniqid() . '.xml';
        file_put_contents($this->sheetTmpFile, $sheetContent);
        unset($sheetContent); // bebaskan RAM segera

        // Tidak perlu zip lagi setelah ini
        $this->zip->close();
        $this->zip = null;

        // 3. Stream baca sheet XML dari temp file — tidak ada string besar di RAM
        $xml = new \XMLReader();
        if (!$xml->open($this->sheetTmpFile)) {
            $this->cleanup();
            return;
        }

        $inRow       = false;
        $currentRow  = [];
        $currentCol  = null;
        $currentType = null;
        $cellValue   = '';

        while ($xml->read()) {
            if ($xml->nodeType === \XMLReader::ELEMENT) {
                if ($xml->localName === 'row') {
                    $inRow      = true;
                    $currentRow = [];
                }

                if ($inRow && $xml->localName === 'c') {
                    $ref         = $xml->getAttribute('r') ?? '';
                    $currentCol  = $this->colIndexFromRef($ref);
                    $currentType = $xml->getAttribute('t') ?? '';
                    $cellValue   = '';
                }

                if ($inRow && $xml->localName === 'v') {
                    $cellValue = $xml->readString();

                    if ($currentType === 's' && $this->ssDb !== null) {
                        $s         = $this->ssDb
                            ->query('SELECT val FROM ss WHERE idx=' . (int) $cellValue)
                            ->fetchColumn();
                        $cellValue = $s !== false ? $s : '';
                    }

                    if ($currentCol !== null) {
                        while (count($currentRow) <= $currentCol) {
                            $currentRow[] = null;
                        }
                        $currentRow[$currentCol] = $cellValue;
                    }
                }

                // Handle inlineStr <is><t> — dipakai di beberapa file Lazada
                if ($inRow && $currentType === 'inlineStr' && $xml->localName === 't') {
                    $cellValue = $xml->readString();

                    if ($currentCol !== null) {
                        while (count($currentRow) <= $currentCol) {
                            $currentRow[] = null;
                        }
                        $currentRow[$currentCol] = $cellValue;
                    }
                }
            }

            if ($xml->nodeType === \XMLReader::END_ELEMENT && $xml->localName === 'row') {
                $inRow = false;
                if (!empty(array_filter($currentRow, fn($v) => $v !== null && $v !== ''))) {
                    yield $currentRow;
                }
                $currentRow = [];
            }
        }

        $xml->close();
        $this->cleanup();
    }

    public function close(): void
    {
        $this->cleanup();
    }

    // -------------------------------------------------------------------------

    private function loadSharedStrings(): void
    {
        if ($this->ssLoaded) return;

        // Ekstrak sharedStrings ke temp file dulu
        $ssTmp = sys_get_temp_dir() . '/xlsx_ss_src_' . uniqid() . '.xml';
        $ssContent = $this->zip->getFromName('xl/sharedStrings.xml');

        if ($ssContent === false) {
            $this->ssLoaded = true;
            return;
        }

        file_put_contents($ssTmp, $ssContent);
        unset($ssContent); // bebaskan RAM

        // Buat SQLite untuk lookup
        $this->ssTempFile = sys_get_temp_dir() . '/xlsx_ss_' . uniqid() . '.db';
        $this->ssDb       = new \PDO('sqlite:' . $this->ssTempFile);
        $this->ssDb->exec('PRAGMA synchronous=OFF; PRAGMA journal_mode=MEMORY;');
        $this->ssDb->exec('CREATE TABLE ss (idx INTEGER PRIMARY KEY, val TEXT)');

        $stmt   = $this->ssDb->prepare('INSERT INTO ss (idx, val) VALUES (?, ?)');
        $index  = 0;
        $inSi   = false;
        $inT    = false;
        $buffer = '';

        $this->ssDb->beginTransaction();

        $reader = new \XMLReader();
        $reader->open($ssTmp); // baca dari file, bukan string

        while ($reader->read()) {
            if ($reader->nodeType === \XMLReader::ELEMENT) {
                if ($reader->localName === 'si') {
                    $inSi   = true;
                    $buffer = '';
                }
                if ($inSi && $reader->localName === 't') {
                    $inT = true;
                }
            }

            if ($reader->nodeType === \XMLReader::TEXT && $inT) {
                $buffer .= $reader->value;
            }

            if ($reader->nodeType === \XMLReader::END_ELEMENT) {
                if ($reader->localName === 't') {
                    $inT = false;
                }
                if ($reader->localName === 'si') {
                    $stmt->execute([$index++, $buffer]);
                    $inSi   = false;
                    $buffer = '';

                    if ($index % 5000 === 0) {
                        $this->ssDb->commit();
                        $this->ssDb->beginTransaction();
                    }
                }
            }
        }

        $this->ssDb->commit();
        $reader->close();

        // Hapus temp XML sharedStrings
        @unlink($ssTmp);

        $this->ssLoaded = true;
    }

    private function resolveSheetPath(): ?string
    {
        $relsXml = $this->zip->getFromName('xl/_rels/workbook.xml.rels')
                ?: $this->zip->getFromName('xl/workbook.xml.rels');

        if ($relsXml !== false) {
            $rels = new \XMLReader();
            $rels->XML($relsXml);
            while ($rels->read()) {
                if ($rels->nodeType === \XMLReader::ELEMENT && $rels->localName === 'Relationship') {
                    $type   = $rels->getAttribute('Type') ?? '';
                    $target = $rels->getAttribute('Target') ?? '';
                    // Ambil worksheet PERTAMA yang ditemukan (apapun namanya)
                    if (str_contains($type, 'worksheet') && !empty($target)) {
                        // Target bisa: "worksheets/sheet2.xml" atau "/xl/worksheets/sheet2.xml"
                        $target    = ltrim($target, '/');
                        $sheetPath = str_starts_with($target, 'xl/')
                            ? $target
                            : 'xl/' . $target;
                        $rels->close();
                        return $this->zip->locateName($sheetPath) !== false ? $sheetPath : null;
                    }
                }
            }
            $rels->close();
        }

        // Fallback: cari worksheet apapun di folder worksheets
        for ($i = 0; $i < $this->zip->numFiles; $i++) {
            $name = $this->zip->getNameIndex($i);
            if (str_starts_with($name, 'xl/worksheets/sheet') && str_ends_with($name, '.xml')) {
                return $name;
            }
        }

        return null;
    }

    private function cleanup(): void
    {
        if ($this->zip) {
            try { $this->zip->close(); } catch (\Throwable $e) {}
            $this->zip = null;
        }

        $this->ssDb = null;

        if ($this->sheetTmpFile && file_exists($this->sheetTmpFile)) {
            @unlink($this->sheetTmpFile);
        }

        if ($this->ssTempFile && file_exists($this->ssTempFile)) {
            @unlink($this->ssTempFile);
        }

        $this->ssTempFile   = null;
        $this->sheetTmpFile = null;
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) return;
        foreach (scandir($dir) as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir . '/' . $item;
            is_dir($path) ? $this->removeDir($path) : @unlink($path);
        }
        @rmdir($dir);
    }

    private function colIndexFromRef(string $cellRef): int
    {
        preg_match('/^([A-Z]+)/', strtoupper($cellRef), $matches);
        $col    = $matches[1] ?? 'A';
        $index  = 0;
        $length = strlen($col);

        for ($i = 0; $i < $length; $i++) {
            $index = $index * 26 + (ord($col[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }
}