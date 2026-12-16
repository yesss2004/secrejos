<?php

namespace App\Support;

use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;
use ZipArchive;

class ExcelWorkbook
{
    public static function download(
        array $columns,
        array $rows,
        array $numericColumns,
        array $totalRow,
        string $filename
    ): BinaryFileResponse {
        return self::downloadSheets([[
            'name' => 'Aset',
            'columns' => $columns,
            'rows' => $rows,
            'numericColumns' => $numericColumns,
            'totalRow' => $totalRow,
        ]], $filename);
    }

    /**
     * @param  array<int, array{name?: string, columns: array, rows: array, numericColumns: array, totalRow: array}>  $sheets
     */
    public static function downloadSheets(array $sheets, string $filename): BinaryFileResponse
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip diperlukan untuk ekspor Excel.');
        }

        $path = tempnam(sys_get_temp_dir(), 'xlsx-');
        if ($path === false) {
            throw new RuntimeException('Tidak dapat membuat file Excel sementara.');
        }

        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::OVERWRITE) !== true) {
            unlink($path);
            throw new RuntimeException('Tidak dapat membuat workbook Excel.');
        }

        try {
            foreach (self::workbookFiles($sheets) as $file => $contents) {
                if (! $archive->addFromString($file, $contents)) {
                    throw new RuntimeException('Tidak dapat menulis file workbook Excel.');
                }
            }

            if (! $archive->close()) {
                throw new RuntimeException('Tidak dapat menyelesaikan workbook Excel.');
            }
        } catch (Throwable $exception) {
            $archive->close();
            if (is_file($path)) {
                unlink($path);
            }

            throw $exception;
        }

        return response()->download($path, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    private static function workbookFiles(array $sheets): array
    {
        if ($sheets === []) {
            $sheets = [[
                'name' => 'Aset',
                'columns' => [],
                'rows' => [],
                'numericColumns' => [],
                'totalRow' => [],
            ]];
        }

        $contentTypeOverrides = '';
        $sheetEntries = '';
        $sheetRelationships = '';
        $sheetFiles = [];
        $usedNames = [];

        foreach (array_values($sheets) as $index => $sheet) {
            $number = $index + 1;
            $name = self::sheetName((string) ($sheet['name'] ?? 'Sheet'.$number), $usedNames);
            $usedNames[] = $name;

            $contentTypeOverrides .= '<Override PartName="/xl/worksheets/sheet'.$number.'.xml"'
                .' ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $sheetEntries .= '<sheet name="'.htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8').'"'
                .' sheetId="'.$number.'" r:id="rId'.$number.'"/>';
            $sheetRelationships .= '<Relationship Id="rId'.$number.'"'
                .' Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"'
                .' Target="worksheets/sheet'.$number.'.xml"/>';
            $sheetFiles['xl/worksheets/sheet'.$number.'.xml'] = self::worksheetXml($sheet);
        }

        return array_merge([
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .$contentTypeOverrides
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets>'.$sheetEntries.'</sheets>'
                .'</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .$sheetRelationships
                .'</Relationships>',
        ], $sheetFiles);
    }

    private static function worksheetXml(array $sheet): string
    {
        $columns = $sheet['columns'] ?? [];
        $rows = $sheet['rows'] ?? [];
        $numericColumns = $sheet['numericColumns'] ?? [];
        $totalRow = $sheet['totalRow'] ?? [];

        $sheetRows = [$columns, ...$rows];
        if ($totalRow !== []) {
            $sheetRows[] = $totalRow;
        }

        $xml = '';
        foreach ($sheetRows as $rowIndex => $row) {
            $excelRow = $rowIndex + 1;
            $cells = '';

            foreach (array_values($row) as $columnIndex => $value) {
                $reference = self::columnName($columnIndex + 1).$excelRow;
                if (in_array($columnIndex, $numericColumns, true) && is_numeric($value)) {
                    $cells .= '<c r="'.$reference.'"><v>'.htmlspecialchars((string) $value, ENT_XML1, 'UTF-8').'</v></c>';
                } else {
                    $text = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $cells .= '<c r="'.$reference.'" t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
                }
            }

            $xml .= '<row r="'.$excelRow.'">'.$cells.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .$xml
            .'</sheetData></worksheet>';
    }

    private static function sheetName(string $name, array $used): string
    {
        $name = preg_replace('/[\[\]:*?\/\\\\]/', ' ', $name) ?? $name;
        $name = trim($name);
        if ($name === '') {
            $name = 'Sheet';
        }

        $base = mb_substr($name, 0, 31);
        $name = $base;
        $suffixNumber = 2;

        while (in_array($name, $used, true)) {
            $suffix = ' ('.$suffixNumber.')';
            $name = mb_substr($base, 0, 31 - mb_strlen($suffix)).$suffix;
            $suffixNumber++;
        }

        return $name;
    }

    private static function columnName(int $number): string
    {
        $name = '';
        while ($number > 0) {
            $remainder = ($number - 1) % 26;
            $name = chr(65 + $remainder).$name;
            $number = intdiv($number - 1, 26);
        }

        return $name;
    }
}
