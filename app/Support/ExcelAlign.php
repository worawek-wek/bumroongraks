<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

// จัดแนวข้อความทุกไฟล์ Export Excel ให้เหมือนกัน (สรุปประชุม 03/12/2569)
//   ข้อความ → ชิดซ้าย / ตัวเลข-จำนวนเงิน → ชิดขวา (หลักตรงกัน)
//   เซลล์ที่ merge (หัวรายงาน/หัวกลุ่มคอลัมน์) คงแนวเดิมไว้
//   เรียกก่อน save ทุกครั้ง: ExcelAlign::apply($spreadsheet)
class ExcelAlign
{
    // ตัวเลขที่จัดรูปแบบเป็นข้อความแล้ว เช่น "1,200" "-3,450.50" (ต้องมี , หรือ . — กันเบอร์โทร/เลขห้องที่เป็นข้อความ)
    //   เลขล้วนไม่มี , หรือ . ที่เป็นข้อความ (เช่น "0", ห้อง "101") = ข้อความ → ชิดซ้าย
    private const MONEY_TEXT = '/^[-+]?\d{1,3}(,\d{3})+(\.\d+)?$|^[-+]?\d+\.\d+$/';

    public static function apply(Spreadsheet $spreadsheet): void
    {
        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            $merged = [];
            foreach ($sheet->getMergeCells() as $range) {
                foreach (Coordinate::extractAllCellReferencesInRange($range) as $ref) {
                    $merged[$ref] = true;
                }
            }

            foreach ($sheet->getRowIterator() as $row) {
                $cells = $row->getCellIterator();
                $cells->setIterateOnlyExistingCells(true);
                foreach ($cells as $cell) {
                    $ref = $cell->getCoordinate();
                    if (isset($merged[$ref])) {
                        continue;
                    }
                    $value = $cell->getValue();
                    if ($value === null || $value === '') {
                        continue;
                    }
                    $sheet->getStyle($ref)->getAlignment()->setHorizontal(
                        self::isNumber($value) ? Alignment::HORIZONTAL_RIGHT : Alignment::HORIZONTAL_LEFT
                    );
                }
            }
        }
    }

    private static function isNumber($value): bool
    {
        if (is_int($value) || is_float($value)) {
            return true;
        }
        if (is_string($value)) {
            $v = trim($value);
            // สูตรรวมยอด เช่น =SUM(...)
            if (strpos($v, '=') === 0) {
                return true;
            }
            return (bool) preg_match(self::MONEY_TEXT, $v);
        }
        return false;
    }
}
