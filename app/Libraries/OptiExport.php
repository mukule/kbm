<?php

namespace App\Libraries;

use App\Models\SheetsModel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;

/**
 * Opti Export: the parts list for the JAI OptiCut 2.9 beam saw: an Excel 97 (.xls) file laid out like the
 * saw's own sample (KHUSH.xls): one sheet "Part Material", 37 columns, one row per piece.
 *
 * Sizes come from the job's saved plan (optimizations), so the file matches the cutting
 * list that was priced: Product Length / Width = finished size as entered; Length / Width =
 * cutting size (edging allowance taken off, see EdgeAllowance).
 *
 * Column use agreed with KBM:
 *  - Material = board type, Mat Code = sheet code, Mat Name = sheet name, Thick = sheet thickness
 *  - Rotate = TRUE when the board has no grain (the saw may turn the piece)
 *  - Work = order (ref + job name); Task = this row (piece code, e.g. WTIM-Q)
 *  - codeA = edging pattern Up-Down-Left-Right (1 edged / 0 not), codeB = piece notes,
 *    codeC = row number on the order (#n), codeD = order ref
 *  - UdfField1 = our company (KBM), UdfField2 = customer
 *  - BandU / BandD / BandL / BandR = edging thickness on top (L1) / bottom (L2) /
 *    left (W2) / right (W1), blank where there is no edging
 */
class OptiExport
{
    public const COLUMNS = [
        'PartIndex', 'Material', 'Mat Code', 'Mat Name', 'Product Length', 'Length', 'Width', 'Product Width',
        'Thick', 'Rotate', 'Quantity', 'Task', 'Work', 'codeA', 'codeB', 'codeC', 'codeD',
        'UdfField1', 'UdfField2', 'UdfField3', 'UdfField4', 'D1', 'D2', 'D3', 'D4', 'D5',
        'BandU', 'BandD', 'BandL', 'BandR', 'D6', 'D7', 'D8', 'D9', 'D10', 'D11', 'D12',
    ];

    /** Written as numbers; Rotate as TRUE/FALSE; everything else as text, as in the saw's sample. */
    private const NUMBER = ['Product Length', 'Length', 'Width', 'Product Width', 'Thick', 'Quantity'];

    public const COMPANY = 'KBM';

    /** Customer shown on the saw: billing name, else company, else username. */
    public static function customer(array $job): string
    {
        $invoice = (new \App\Models\InvoiceModel())->getInvoiceByJob((int) $job['id']);
        $user    = (new \App\Models\UserModel())->select('username, company')->find((int) $job['created_by']);

        return trim((string) ($invoice['bill_name'] ?? ''))
            ?: (trim((string) ($user['company'] ?? '')) ?: (string) ($user['username'] ?? ''));
    }

    /** Download name without extension, e.g. 848205-Maggie-opti. */
    public static function fileName(array $job): string
    {
        $base = trim(preg_replace('/[^A-Za-z0-9]+/', '-', trim(($job['ref_number'] ?? '') . ' ' . $job['name'])), '-');

        return ($base !== '' ? $base : 'order') . '-opti';
    }

    /**
     * The rows for one job, in the order the pieces were entered.
     *
     * @return list<array<string, mixed>> keyed by column name
     */
    public static function rows(array $job, string $customer): array
    {
        $db = db_connect();

        $pieces = $db->query(
            "SELECT o.length, o.width, o.product_length, o.product_width, o.quantity,
                    p.id AS piece_id, p.label, p.other_details,
                    p.edging_length1, p.edging_length2, p.edging_width1, p.edging_width2,
                    s.code AS sheet_code, s.name AS sheet_name, s.height AS thickness, s.grain, s.grain_direction,
                    bt.name AS board_type
             FROM optimizations o
             JOIN projects p ON p.id = o.project_id
             LEFT JOIN sheets s ON s.id = o.board_id
             LEFT JOIN board_types bt ON bt.id = s.board_type_id
             WHERE o.job_id = ?
             ORDER BY p.id",
            [(int) $job['id']]
        )->getResultArray();

        // Row number as on the staff order page: pieces in the order they were entered.
        $numbers = [];
        foreach ($db->query('SELECT id FROM projects WHERE job_id = ? ORDER BY id', [(int) $job['id']])->getResultArray() as $i => $p) {
            $numbers[(int) $p['id']] = $i + 1;
        }

        $thickness = [];
        foreach ($db->query('SELECT id, display_thickness FROM edging')->getResultArray() as $e) {
            $thickness[(int) $e['id']] = LayoutSheet::num($e['display_thickness']);
        }

        $ref   = trim((string) ($job['ref_number'] ?? ''));
        $work  = trim($ref . ' ' . $job['name']);
        $num   = static fn ($v) => (float) $v == (int) $v ? (int) $v : round((float) $v, 2);
        $rows  = [];

        foreach ($pieces as $p) {
            // Sides as the saw names them: Up = L1 (top), Down = L2, Left = W2, Right = W1.
            $sides = ['BandU' => $p['edging_length1'], 'BandD' => $p['edging_length2'], 'BandL' => $p['edging_width2'], 'BandR' => $p['edging_width1']];
            $bands = array_map(static fn ($id) => ! empty($id) ? ($thickness[(int) $id] ?? '') : '', $sides);

            $grain = SheetsModel::grainDirection(['grain' => $p['grain'], 'grain_direction' => $p['grain_direction']]);
            $code  = implode('-', array_filter([(string) $p['sheet_code'], (string) $p['label']], 'strlen'));

            $rows[] = array_merge(array_fill_keys(self::COLUMNS, ''), [
                'Material'       => (string) $p['board_type'],
                'Mat Code'       => (string) $p['sheet_code'],
                'Mat Name'       => (string) $p['sheet_name'],
                'Product Length' => $num($p['product_length'] ?? $p['length']),
                'Length'         => $num($p['length']),
                'Width'          => $num($p['width']),
                'Product Width'  => $num($p['product_width'] ?? $p['width']),
                'Thick'          => $num($p['thickness']),
                'Rotate'         => $grain === SheetsModel::GRAIN_NONE,
                'Quantity'       => (int) $p['quantity'],
                'Task'           => $code,
                'Work'           => $work,
                'codeA'          => implode('', array_map(static fn ($b) => $b !== '' ? '1' : '0', $bands)),
                'codeB'          => trim((string) $p['other_details']),
                'codeC'          => '#' . ($numbers[(int) $p['piece_id']] ?? ''),
                'codeD'          => $ref,
                'UdfField1'      => self::COMPANY,
                'UdfField2'      => $customer,
            ], $bands);
        }

        return $rows;
    }

    /** The .xls file's bytes. */
    public static function xls(array $rows): string
    {
        $book  = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Part Material');

        foreach (self::COLUMNS as $c => $name) {
            $sheet->setCellValue([$c + 1, 1], $name);
        }

        foreach ($rows as $r => $row) {
            foreach (self::COLUMNS as $c => $name) {
                $value = $row[$name] ?? '';
                $cell  = [$c + 1, $r + 2];
                if ($name === 'Rotate') {
                    $sheet->setCellValueExplicit($cell, (bool) $value, DataType::TYPE_BOOL);
                } elseif ($value === '' || $value === null) {
                    continue; // empty cell, as in the sample
                } elseif (in_array($name, self::NUMBER, true)) {
                    $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);
                } else {
                    $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
                }
            }
        }

        $stream = fopen('php://temp', 'r+b');
        (new Xls($book))->save($stream);
        rewind($stream);
        $bytes = stream_get_contents($stream);
        fclose($stream);
        $book->disconnectWorksheets();

        return self::endRootChain($bytes);
    }

    /**
     * PhpSpreadsheet's .xls writer leaves the Root Entry's sector chain running on into the
     * Workbook's sectors once the workbook is over 4 KB, so two streams claim the same sectors.
     * Excel tolerates it; strict readers (and possibly the saw) reject the file. End the root
     * chain after the sectors its size needs.
     */
    private static function endRootChain(string $bytes): string
    {
        $head = 512;
        if (strlen($bytes) < $head || substr($bytes, 0, 8) !== "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1") {
            return $bytes;
        }
        $h          = unpack('vmajor/vsectorShift', $bytes, 28);
        $sectorSize = 1 << $h['sectorShift'];
        $hdr        = unpack('VsatCount/VdirStart/Vreserved/Vcutoff/VssatStart/VssatCount/VmsatStart/VmsatCount', $bytes, 44);
        if ($hdr['msatCount'] !== 0 || $sectorSize !== 512) {
            return $bytes; // larger files keep the writer's layout untouched
        }

        $msat = array_values(array_filter(unpack('l109', $bytes, 76), static fn ($s) => $s >= 0));
        $satEntry = static function (int $sector) use ($msat, $head, $sectorSize): ?int {
            $perSector = intdiv($sectorSize, 4);
            $satSector = $msat[intdiv($sector, $perSector)] ?? null;

            return $satSector === null ? null : $head + $satSector * $sectorSize + ($sector % $perSector) * 4;
        };
        $next = static fn (int $sector) => ($at = $satEntry($sector)) === null ? -2 : unpack('l', $bytes, $at)[1];

        // The Root Entry is the first directory entry: start sector at 116, size at 120.
        $dir   = $head + $hdr['dirStart'] * $sectorSize;
        $root  = unpack('lstart/Vsize', $bytes, $dir + 116);
        $need  = max(1, intdiv($root['size'] + $sectorSize - 1, $sectorSize));
        if ($root['start'] < 0) {
            return $bytes;
        }

        $sector = $root['start'];
        for ($i = 1; $i < $need && $sector >= 0; $i++) {
            $sector = $next($sector);
        }
        if ($sector >= 0 && $next($sector) >= 0 && ($at = $satEntry($sector)) !== null) {
            $bytes = substr_replace($bytes, pack('l', -2), $at, 4); // end of chain
        }

        return $bytes;
    }
}
