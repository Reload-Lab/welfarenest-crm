<?php

namespace App\Services\Export\Writers;

use App\Services\Export\ExportDataset;
use App\Services\Export\ValueFormatter;
use DateTimeInterface;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Foglio dati + foglio Informazioni.
 *
 * I campi che "sembrano numeri" ma non lo sono — CAP, P.IVA, codice fiscale,
 * telefoni, provincia — sono scritti come testo esplicito e hanno formato
 * testo sulla colonna: altrimenti 00144 diventa 144 e una partita IVA lunga
 * finisce in notazione scientifica.
 */
class XlsxWriter implements ExportWriter
{
    private const HEADER_FILL = 'F1F3F5';

    private const MAX_SHEET_NAME = 31;

    public function extension(): string
    {
        return 'xlsx';
    }

    public function download(ExportDataset $dataset, string $fileName, array $meta): StreamedResponse
    {
        return response()->streamDownload(function () use ($dataset, $meta) {
            $spreadsheet = new Spreadsheet;

            $this->fillDataSheet($spreadsheet, $dataset);
            $this->addInfoSheet($spreadsheet, $meta);

            $spreadsheet->setActiveSheetIndex(0);

            $writer = new Xlsx($spreadsheet);
            $writer->setPreCalculateFormulas(false);
            $writer->save('php://output');

            $spreadsheet->disconnectWorksheets();
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function fillDataSheet(Spreadsheet $spreadsheet, ExportDataset $dataset): void
    {
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($this->sheetTitle($dataset->profile()->sheetName()));

        $headers = $dataset->headers();
        $types = $dataset->types();

        foreach ($headers as $index => $header) {
            $sheet->setCellValueExplicit(
                $this->coordinate($index, 1),
                $header,
                DataType::TYPE_STRING
            );
        }

        $rowNumber = 1;

        foreach ($dataset->rows() as $row) {
            $rowNumber++;

            foreach ($row as $index => $value) {
                $this->writeCell($sheet, $this->coordinate($index, $rowNumber), $value, $types[$index] ?? 'text');
            }
        }

        $lastColumn = Coordinate::stringFromColumnIndex(max(count($headers), 1));
        $lastRow = max($rowNumber, 1);

        $headerStyle = $sheet->getStyle("A1:{$lastColumn}1");
        $headerStyle->getFont()->setBold(true);
        $headerStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::HEADER_FILL);

        $sheet->freezePane('A2');
        $sheet->setAutoFilter("A1:{$lastColumn}{$lastRow}");

        foreach ($types as $index => $type) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);

            $sheet->getColumnDimension($letter)->setAutoSize(true);

            if ($lastRow < 2) {
                continue;
            }

            $format = match ($type) {
                'forced_text' => NumberFormat::FORMAT_TEXT,
                'date' => 'dd/mm/yyyy',
                'datetime' => 'dd/mm/yyyy hh:mm',
                default => null,
            };

            if ($format !== null) {
                $sheet->getStyle("{$letter}2:{$letter}{$lastRow}")->getNumberFormat()->setFormatCode($format);
            }
        }
    }

    private function writeCell($sheet, string $coordinate, mixed $value, string $type): void
    {
        if ($value === null || $value === '') {
            return;
        }

        if ($value instanceof DateTimeInterface && in_array($type, ['date', 'datetime'], true)) {
            $sheet->setCellValue($coordinate, ExcelDate::PHPToExcel($value));

            return;
        }

        if ($type === 'number' && is_numeric($value)) {
            $sheet->setCellValue($coordinate, $value + 0);

            return;
        }

        // Tutto il resto entra come testo esplicito, comprese le colonne
        // "text": una denominazione come 3M o un civico come 00 non devono
        // essere interpretati da Excel.
        $sheet->setCellValueExplicit($coordinate, ValueFormatter::toText($value, $type), DataType::TYPE_STRING);
    }

    /**
     * @param  array<string, string>  $meta
     */
    private function addInfoSheet(Spreadsheet $spreadsheet, array $meta): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Informazioni');

        $row = 1;

        foreach ($meta as $label => $value) {
            $sheet->setCellValueExplicit("A{$row}", (string) $label, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$row}", (string) $value, DataType::TYPE_STRING);
            $sheet->getStyle("A{$row}")->getFont()->setBold(true);
            $row++;
        }

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setAutoSize(true);
    }

    private function coordinate(int $columnIndex, int $row): string
    {
        return Coordinate::stringFromColumnIndex($columnIndex + 1).$row;
    }

    /**
     * Excel rifiuta i nomi di foglio oltre i 31 caratteri e alcuni simboli.
     */
    private function sheetTitle(string $name): string
    {
        $clean = trim(str_replace(['*', ':', '/', '\\', '?', '[', ']'], ' ', $name));

        return $clean === '' ? 'Dati' : Str::limit($clean, self::MAX_SHEET_NAME, '');
    }
}
