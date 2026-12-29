<?php

namespace App\Console\Commands;

use App\Models\Contract;
use App\Models\IncomeExpenses;
use App\Models\Occupancy;
use App\Models\PaymentList;
use App\Models\Receipt;
use App\Models\RentBill;
use App\Models\Renter;
use App\Models\Room;
use App\Models\RoomForRents;
use App\Models\RoomRentItem;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * นำเข้าข้อมูลเก่า "ห้องรายเดือน 1 ไฟล์ = การเข้าพัก 1 ครั้ง" (แบบฟอร์ม_รายเดือน_1ไฟล์ต่อการเข้าพัก.xlsx)
 * เขียนแถวลง DB ให้หน้าตาเหมือนเจ้าหน้าที่ทำผ่านหน้าเว็บ:
 *   จอง (RoomController::store) → ทำสัญญา + บิลเงินประกัน (insert_contract) → ชำระค่าประกันหักค่าจอง (insert_receipt)
 *   → บิลแรกเข้า + บิลรายเดือน → ชำระเต็ม/แบ่งจ่าย (BillController::payment_bill)
 *
 * ไม่เรียก controller (ไฟล์ controller มี DB::beginTransaction() ระดับไฟล์) — เขียนผ่าน model เองใน transaction ของคำสั่งนี้
 *
 * ตัวอย่าง:
 *   php artisan import:monthly-stay "storage/app/import-data/สาขา/ไฟล์.xlsx" --database=zwek_bumroongraks_importtest --dry-run
 *   php artisan import:monthly-stay "..." --database=zwek_bumroongraks_importtest --replace-room --bill-date=12/2026=01/12/2026
 *
 * กติกาที่ใช้ (ตกลงกับผู้ใช้แล้ว):
 *   - บิลแถวแรกของไฟล์ = บิลแรกเข้า (initial_bill = 1) ใช้เดือน/ปีตามไฟล์
 *   - ค่าจองหักจากเงินประกัน: บิลเงินประกัน = เงินประกัน − "หักจากค่าจองห้องพัก" (contracts.deduction_booking_amount)
 *   - สถานะว่าง = พักอยู่ (รองรับเฉพาะ "พักอยู่" — ย้ายออก/ผู้เช่าหนี ยังไม่รองรับ)
 *   - เลขที่ใบแจ้งหนี้/ใบเสร็จเดิมเก็บตามไฟล์ (ตัวสร้างเลขของระบบนับเฉพาะ INV/RB/RD/RI/RC + ปีเดือนปัจจุบัน จึงไม่ชน)
 *     ช่องที่ไม่มีเลขเดิม → สร้างเลขรูปแบบระบบ ลงปีเดือนของวันที่เอกสาร
 *   - ทุกแถวที่สร้างติดแท็ก [import:<batch>] ในช่อง remark (ถ้ามี) + บันทึก id ทุกตารางไว้ที่ storage/app/import-logs/<batch>.json
 */
class ImportMonthlyStay extends Command
{
    protected $signature = 'import:monthly-stay
                            {file : ไฟล์ .xlsx (1 ไฟล์ = การเข้าพัก 1 ครั้ง)}
                            {--database= : ชื่อ DB ปลายทาง (ค่าเริ่มต้น = DB ใน .env ซึ่งต้องใส่ --confirm-real)}
                            {--branch= : id หรือชื่อสาขา (ค่าเริ่มต้น = ชื่อโฟลเดอร์ของไฟล์)}
                            {--dry-run : ตรวจไฟล์ + ทดลองเขียนแล้วย้อนกลับ (rollback) ไม่บันทึกจริง}
                            {--replace-room : ห้องนี้มีข้อมูลการเข้าพักอยู่แล้ว → ลบทิ้งก่อนนำเข้า (เก็บตั้งค่าห้อง/มิเตอร์ไว้)}
                            {--bill-date=* : แก้วันที่ออกบิลที่กรอกผิด รูปแบบ เดือน/ปี=วว/ดด/ปปปป เช่น 12/2026=01/12/2026}
                            {--skip-booking : ไม่นำเข้าค่าจอง (เช่น ค่าจองไปหักค่าทำสัญญา ไม่ใช่เงินประกัน)}
                            {--booking-channel= : ช่องทางรับค่าจอง (ไฟล์ไม่มีช่องนี้ — ค่าเริ่มต้น = ช่องทางรับเงินประกัน)}
                            {--bank-id= : receipts.ref_bank_id สำหรับใบเสร็จโอนเงิน (ค่าเริ่มต้น ว่าง)}
                            {--user=1 : ref_user_id ผู้บันทึก}
                            {--no-tag : ไม่ต่อท้ายแท็ก [import:batch] ในช่องหมายเหตุ (ใบเสร็จ/บิลพิมพ์หมายเหตุออกมา)}
                            {--confirm-real : อนุญาตให้เขียน DB หลัก}';

    protected $description = 'นำเข้าข้อมูลเก่า ห้องรายเดือน (1 ไฟล์ = การเข้าพัก 1 ครั้ง) เป็นการจอง/สัญญา/บิล/ใบเสร็จ เหมือนทำผ่านหน้าเว็บ';

    const REAL_DB = 'zwek_bumroongraks';

    private $errors = [];
    private $warnings = [];
    private $batch;
    private $tag = '';
    private $log = ['inserted' => [], 'updated' => [], 'deleted' => []];
    private $clock = []; // วันที่ => ลำดับนาที (ให้ created_at ในวันเดียวกันเรียงตามลำดับที่สร้าง)

    public function handle()
    {
        // ===== 1) เลือก DB ปลายทาง + กันเขียน DB จริง =====
        $default_db = config('database.connections.mysql.database');
        $target = $this->option('database') ?: $default_db;
        if (($target === self::REAL_DB || $target === $default_db) && !$this->option('confirm-real')) {
            $this->error("ปลายทางคือ DB หลัก ($target) — ต้องใส่ --confirm-real ถ้าตั้งใจนำเข้า DB จริง");
            return 1;
        }
        config(['database.connections.mysql.database' => $target]);
        DB::purge('mysql');
        DB::reconnect('mysql');
        $connected = DB::connection()->getDatabaseName();
        if ($connected !== $target) {
            $this->error("เชื่อมต่อ DB ไม่ตรง ($connected != $target)");
            return 1;
        }
        if ($connected === self::REAL_DB && !$this->option('confirm-real')) {
            $this->error('ปฏิเสธการเขียน DB หลัก');
            return 1;
        }
        $this->info("DB ปลายทาง: $connected" . ($this->option('dry-run') ? '  (dry-run: ทดลองแล้ว rollback)' : ''));

        // ===== 2) อ่านไฟล์ =====
        $file = $this->argument('file');
        $path = is_file($file) ? $file : base_path($file);
        if (!is_file($path)) {
            $this->error("ไม่พบไฟล์: $file");
            return 1;
        }
        $this->batch = 'ms' . date('YmdHis');
        $this->tag = $this->option('no-tag') ? '' : " [import:{$this->batch}]";

        try {
            $data = $this->readFile($path);
        } catch (\Throwable $e) {
            $this->error('อ่านไฟล์ไม่ได้: ' . $e->getMessage());
            return 1;
        }
        if ($data) {
            $this->validateData($data);
        }

        foreach ($this->warnings as $w) $this->warn("  ! $w");
        if ($this->errors) {
            $this->error('ตรวจไฟล์ไม่ผ่าน:');
            foreach ($this->errors as $e) $this->line("  x $e");
            return 1;
        }
        $this->printReconciliation($data);

        // ===== 3) เขียนข้อมูล (transaction เดียว) =====
        if (DB::transactionLevel() !== 0) {
            $this->error('มี transaction ค้างอยู่ก่อนเริ่ม (transactionLevel=' . DB::transactionLevel() . ') — ยกเลิก');
            return 1;
        }
        DB::beginTransaction();
        try {
            if (DB::connection()->getDatabaseName() !== $target) {
                throw new \RuntimeException('DB เปลี่ยนระหว่างทาง');
            }
            $this->clearRoom($data);
            $this->writeStay($data);

            if (DB::transactionLevel() !== 1) {
                throw new \RuntimeException('transactionLevel ไม่ใช่ 1 (' . DB::transactionLevel() . ') — มีโค้ดเปิด transaction ซ้อน');
            }
            if ($this->option('dry-run')) {
                DB::rollBack();
                $this->info('dry-run: เขียนผ่านทุกขั้นตอน แล้ว rollback แล้ว (ไม่มีอะไรถูกบันทึก)');
            } else {
                DB::commit();
                if (DB::transactionLevel() !== 0) {
                    throw new \RuntimeException('commit ไม่สำเร็จ transactionLevel=' . DB::transactionLevel());
                }
                $this->info('บันทึกเรียบร้อย');
            }
        } catch (\Throwable $e) {
            while (DB::transactionLevel() > 0) DB::rollBack();
            $this->error('เกิดข้อผิดพลาด rollback ทั้งหมดแล้ว: ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine());
            return 1;
        }

        $this->printSummary();
        if (!$this->option('dry-run')) {
            $dir = storage_path('app/import-logs');
            if (!is_dir($dir)) mkdir($dir, 0777, true);
            $log_file = "$dir/{$this->batch}.json";
            file_put_contents($log_file, json_encode([
                'batch' => $this->batch,
                'database' => $target,
                'file' => $path,
                'run_at' => date('Y-m-d H:i:s'),
                'options' => $this->options(),
            ] + $this->log, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            $this->info("log: $log_file");
        }
        return 0;
    }

    // =====================================================================
    // อ่านไฟล์
    // =====================================================================

    private function readFile($path)
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $ss = $reader->load($path);

        $stay_ws = null; $bill_ws = null;
        foreach ($ss->getWorksheetIterator() as $ws) {
            $title = $ws->getTitle();
            if (mb_strpos($title, 'ต้นฉบับ') !== false) continue; // ชีตตัวอย่างของแบบฟอร์ม
            if (!$stay_ws && mb_strpos($title, '1_ข้อมูลการเข้าพัก') === 0) $stay_ws = $ws;
            if (!$bill_ws && mb_strpos($title, '2_บิลและการชำระ') === 0) $bill_ws = $ws;
        }
        if (!$stay_ws) $this->errors[] = 'ไม่พบชีต "1_ข้อมูลการเข้าพัก..."';
        if (!$bill_ws) $this->errors[] = 'ไม่พบชีต "2_บิลและการชำระ..."';
        if ($this->errors) return null;

        // ----- ชีต 1: แนวตั้ง คอลัมน์ A = หัวข้อ, B = ค่า -----
        $form = []; $form_rows = [];
        foreach ($stay_ws->getRowIterator() as $row) {
            $r = $row->getRowIndex();
            $label = $this->cell($stay_ws, 'A', $r);
            if ($label === null || $label === '') continue;
            $item = ['key' => $this->norm($label), 'label' => trim((string) $label), 'value' => $this->cell($stay_ws, 'B', $r), 'row' => $r];
            $form_rows[] = $item; // ตามลำดับแถว (แบบฟอร์มรุ่นใหม่มีหัวข้อชื่อซ้ำ เช่น ช่องทางรับเงิน/เลขที่ใบเสร็จ)
            // หัวข้อซ้ำ: เก็บแถวแรกที่มีค่า
            if (!isset($form[$item['key']]) || (($form[$item['key']]['value'] ?? '') === '' || $form[$item['key']]['value'] === null)) {
                $form[$item['key']] = $item;
            }
        }

        // ----- ชีต 2: หาแถวหัวตารางจากข้อความ "เดือน" -----
        $highest_col = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($bill_ws->getHighestColumn());
        $highest_row = $bill_ws->getHighestRow();
        $header_row = null; $headers = [];
        for ($r = 1; $r <= min(10, $highest_row); $r++) {
            for ($c = 1; $c <= $highest_col; $c++) {
                if ($this->norm($this->cellAt($bill_ws, $c, $r)) === 'เดือน') { $header_row = $r; break 2; }
            }
        }
        if (!$header_row) {
            $this->errors[] = 'ชีตบิล: ไม่พบแถวหัวตาราง (คอลัมน์ "เดือน")';
            return null;
        }
        for ($c = 1; $c <= $highest_col; $c++) {
            $h = $this->cellAt($bill_ws, $c, $header_row);
            if ($h !== null && trim((string) $h) !== '') $headers[$c] = $this->norm($h);
        }
        $col = array_flip($headers); // ชื่อหัว (norm) => เลขคอลัมน์

        $rows = [];
        for ($r = $header_row + 1; $r <= $highest_row; $r++) {
            $vals = []; $extra = [];
            for ($c = 1; $c <= $highest_col; $c++) {
                $v = $this->cellAt($bill_ws, $c, $r);
                if ($v === null || (is_string($v) && trim($v) === '')) continue;
                if (isset($headers[$c])) $vals[$headers[$c]] = $v;
                else $extra[] = trim((string) $v); // คอลัมน์ที่ไม่มีหัว (ลูกค้าเขียนโน้ตเพิ่ม) → ต่อเป็นหมายเหตุบิล
            }
            if (!$vals && !$extra) continue;
            $rows[] = ['row' => $r, 'vals' => $vals, 'extra' => $extra];
        }

        return ['path' => $path, 'form' => $form, 'form_rows' => $form_rows, 'bill_sheet' => $bill_ws->getTitle(), 'col' => $col, 'rows' => $rows];
    }

    private function cell($ws, $col_letter, $row)
    {
        return $this->cellValue($ws->getCell($col_letter . $row));
    }
    private function cellAt($ws, $col, $row)
    {
        return $this->cellValue($ws->getCell(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($col) . $row));
    }
    private function cellValue($cell)
    {
        $v = $cell->getCalculatedValue(); // ช่องสูตรใช้ค่าที่คำนวณแล้ว
        return is_string($v) ? trim(str_replace("\xC2\xA0", ' ', $v)) : $v;
    }

    // ทำหัวข้อให้เทียบกันได้: ตัด * และช่องว่างซ้ำ, ตัวพิมพ์เล็ก
    private function norm($s)
    {
        $s = str_replace(['*', "\n", "\r", "\xC2\xA0"], ' ', (string) $s);
        $s = preg_replace('/\s+/u', ' ', $s);
        return mb_strtolower(trim($s));
    }

    private function num($v)
    {
        if ($v === null || $v === '') return null;
        if (is_numeric($v)) return round((float) $v, 2);
        $s = str_replace([',', 'บาท', ' '], '', (string) $v);
        return is_numeric($s) ? round((float) $s, 2) : false;
    }

    // วันที่: Excel serial หรือข้อความ วว/ดด/ปปปป (ปี พ.ศ. แปลงเป็น ค.ศ.)
    private function date($v)
    {
        if ($v === null || $v === '') return null;
        if (is_numeric($v)) {
            return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $v))->startOfDay();
        }
        if (preg_match('#^(\d{1,2})[/\-.](\d{1,2})[/\-.](\d{4})$#', trim((string) $v), $m)) {
            $y = (int) $m[3];
            if ($y > 2400) $y -= 543;
            if (!checkdate((int) $m[2], (int) $m[1], $y)) return false;
            return Carbon::create($y, (int) $m[2], (int) $m[1])->startOfDay();
        }
        return false;
    }

    private function formValue($data, $label)
    {
        return $data['form'][$this->norm($label)]['value'] ?? null;
    }

    // ค่าของหัวข้อแรกที่ตรงกับ $labels (ลองตามลำดับ) — ถ้าให้ $after = หาเฉพาะแถวหลังหัวข้อนั้น
    private function formFirst($data, array $labels, $after = null)
    {
        foreach ($labels as $label) {
            $key = $this->norm($label);
            $started = $after === null;
            foreach ($data['form_rows'] ?? [] as $row) {
                if (!$started) { if ($row['key'] === $this->norm($after)) $started = true; continue; }
                if ($row['key'] === $key && $row['value'] !== null && $row['value'] !== '') return $row['value'];
            }
        }
        return null;
    }

    // ค่าของคอลัมน์ชีตบิลที่หัวขึ้นต้นด้วย $prefix (หัวรุ่นใหม่มีคำอธิบายในวงเล็บต่อท้าย)
    private function colValue($vals, $prefix)
    {
        $p = $this->norm($prefix);
        if (array_key_exists($p, $vals)) return $vals[$p];
        foreach ($vals as $k => $v) {
            if (mb_strpos($k, $p . ' (') === 0) return $v;
        }
        return null;
    }

    // =====================================================================
    // ตรวจข้อมูล + แปลงเป็นโครงสร้างที่ใช้เขียน
    // =====================================================================

    private function validateData(&$data)
    {
        $f = function ($label) use ($data) { return $this->formValue($data, $label); };
        $channels = array_flip(IncomeExpenses::PAYMENT_CHANNELS);

        // ----- สาขา + ห้อง -----
        $branch_opt = $this->option('branch') ?: basename(dirname($data['path']));
        $branch = is_numeric($branch_opt)
            ? DB::table('branchs')->where('id', $branch_opt)->first()
            : DB::table('branchs')->where('name', $branch_opt)->first();
        if (!$branch) {
            $this->errors[] = "ไม่พบสาขา \"$branch_opt\" (ใช้ --branch=id)";
            return;
        }
        $room_name = trim((string) $f('ห้อง'));
        $rooms = Room::join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
            ->where('buildings.ref_branch_id', $branch->id)
            ->where('rooms.name', $room_name)
            ->select('rooms.*', 'floors.ref_building_id as building_id')
            ->get();
        if ($rooms->isEmpty()) { // ชื่อในไฟล์เว้นวรรคไม่ตรงระบบ (เช่น KS001 ↔ KS 001)
            $rooms = Room::join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                ->where('buildings.ref_branch_id', $branch->id)
                ->whereRaw("REPLACE(rooms.name, ' ', '') = ?", [str_replace(' ', '', $room_name)])
                ->select('rooms.*', 'floors.ref_building_id as building_id')
                ->get();
            if ($rooms->count() === 1) $this->warnings[] = "ห้อง \"$room_name\" ในไฟล์ → ห้อง \"{$rooms->first()->name}\" ในระบบ (ต่างกันแค่เว้นวรรค)";
        }
        if ($rooms->count() !== 1) {
            $this->errors[] = "ห้อง \"$room_name\" ในสาขา {$branch->name}: พบ {$rooms->count()} ห้อง (ต้องพบ 1)";
            return;
        }
        $room = $rooms->first();
        if ((int) $room->booking_type === 1) $this->errors[] = "ห้อง $room_name เป็นห้องรายวัน";

        // ----- ผู้เช่า -----
        $renter = [
            'prefix' => $f('คำนำหน้า') ?: null,
            'name' => (string) $f('ชื่อ / ชื่อบริษัท'),
            'surname' => $f('นามสกุล') ?: null,
            'id_card_number' => trim((string) $f('เลขบัตรประชาชน / พาสปอร์ต / เลขผู้เสียภาษี')),
            'phone' => $f('เบอร์โทร') !== null ? (string) $f('เบอร์โทร') : null,
            'address' => trim(implode(' ', array_filter([$f('ที่อยู่ (บ้านเลขที่ ถนน)')]))) ?: null,
            'birthdate' => null,
        ];
        // renters.prefix เป็น ENUM('บริษัท','นาย','นางสาว','นาง') — คำนำหน้าภาษาอังกฤษในแบบฟอร์ม → แปลงเป็นค่าที่ระบบรับได้
        $prefix_map = ['mr.' => 'นาย', 'mr' => 'นาย', 'mrs.' => 'นาง', 'mrs' => 'นาง', 'ms.' => 'นางสาว', 'ms' => 'นางสาว', 'miss' => 'นางสาว'];
        $allowed_prefix = ['บริษัท', 'นาย', 'นางสาว', 'นาง'];
        if ($renter['prefix'] !== null) {
            $p = trim((string) $renter['prefix']);
            if (isset($prefix_map[mb_strtolower($p)])) {
                $this->warnings[] = "คำนำหน้า \"$p\" → \"{$prefix_map[mb_strtolower($p)]}\" (renters.prefix รับเฉพาะ " . implode('/', $allowed_prefix) . ')';
                $p = $prefix_map[mb_strtolower($p)];
            } elseif (!in_array($p, $allowed_prefix, true)) {
                $this->warnings[] = "คำนำหน้า \"$p\" ไม่มีในระบบ → เว้นว่าง";
                $p = null;
            }
            $renter['prefix'] = $p;
        }
        if ($renter['name'] === '') $this->errors[] = 'ชีต 1: ไม่มีชื่อผู้เช่า';
        if ($renter['id_card_number'] === '') $this->errors[] = 'ชีต 1: ไม่มีเลขบัตร';
        foreach (['ตำบล/แขวง', 'อำเภอ/เขต', 'จังหวัด'] as $l) {
            if ($f($l)) $this->warnings[] = "ชีต 1: \"$l\" = {$f($l)} — ยังไม่ได้จับคู่กับตารางที่อยู่ จะต่อท้ายที่อยู่แทน";
        }
        $addr_extra = array_filter([$f('ตำบล/แขวง'), $f('อำเภอ/เขต'), $f('จังหวัด'), $f('รหัสไปรษณีย์')]);
        if ($addr_extra) $renter['address'] = trim($renter['address'] . ' ' . implode(' ', $addr_extra));
        if ($f('วันเกิด')) {
            $bd = $this->date($f('วันเกิด'));
            if ($bd === false) $this->errors[] = 'ชีต 1: วันเกิดอ่านไม่ได้'; else $renter['birthdate'] = $bd->format('Y-m-d');
        }

        // ----- สัญญา -----
        $move_in = $this->date($f('วันที่เข้าพัก'));
        $start = $this->date($f('วันเริ่มสัญญา'));
        $end = $this->date($f('วันสิ้นสุดสัญญา'));
        foreach (['วันที่เข้าพัก' => $move_in, 'วันเริ่มสัญญา' => $start, 'วันสิ้นสุดสัญญา' => $end] as $l => $d) {
            if (!$d) $this->errors[] = "ชีต 1: $l ว่าง/อ่านไม่ได้";
        }
        if ($this->errors) return;
        if ($end->lte($start)) $this->errors[] = 'ชีต 1: วันสิ้นสุดสัญญาต้องหลังวันเริ่มสัญญา';
        $period = $this->num($f('ระยะสัญญา (เดือน)'));
        if (!$period) $period = $start->diffInMonths($end->copy()->addDay());
        $rent = $this->num($f('ค่าเช่าห้อง ต่อเดือน'));
        if (!$rent) $this->errors[] = 'ชีต 1: ไม่มีค่าเช่าห้อง';
        elseif (abs($rent - (float) $room->rent) > 0.01) $this->errors[] = "ชีต 1: ค่าเช่าห้อง $rent ไม่ตรงกับตั้งค่าห้อง ({$room->rent}) — แก้ตั้งค่าห้องก่อน";

        // รายการค่าเช่าแยกของสาขา (หัวข้อในชีต = ชื่อรายการตามตั้งค่า)
        $room_model = Room::find($room->id);
        $branch_items = RoomRentItem::ofRoom($room_model)->keyBy(function ($i) { return $this->norm($i->name); });
        $breakdown = collect($room_model->rent_breakdown)->keyBy('ref_room_rent_item_id');
        $rent_items = [];
        foreach ($data['form'] as $key => $row) {
            if (!$branch_items->has($key)) continue;
            $item = $branch_items[$key];
            $price = $this->num($row['value']);
            if ($price === false) { $this->errors[] = "ชีต 1: {$row['label']} ไม่ใช่ตัวเลข"; continue; }
            if (!$price) continue;
            $set = (float) optional($breakdown->get($item->id))['price'];
            if (abs($set - $price) > 0.01) $this->errors[] = "ชีต 1: {$item->name} = $price ไม่ตรงกับตั้งค่าห้อง ($set)";
            $rent_items[$item->id] = ['id' => $item->id, 'name' => $item->name, 'price' => $price];
        }
        foreach ($breakdown as $id => $b) {
            if ($id && !isset($rent_items[$id])) $this->errors[] = "ห้องตั้งค่ารายการค่าเช่า \"{$b['name']}\" {$b['price']} แต่ชีต 1 ไม่มี";
        }
        if ($f('ค่าเช่าเพิ่มเติม ต่อเดือน')) {
            if ($rent_items) $this->warnings[] = 'ชีต 1: ข้าม "ค่าเช่าเพิ่มเติม ต่อเดือน" (ใช้รายการค่าเช่าแยกของสาขาแทน)';
            elseif (isset($data['col'][$this->norm('ค่าบริการอื่น')]) || isset($data['col'][$this->norm('ค่าเช่าเพิ่มเติม')])) {
                // แบบฟอร์มรุ่นใหม่: ค่าเช่าเพิ่มเติมกรอกในบิลแต่ละเดือน (ค่าบริการอื่น / ค่าเช่าเพิ่มเติม) → ใช้ตามบิล
                $this->warnings[] = 'ชีต 1: "ค่าเช่าเพิ่มเติม ต่อเดือน" = ' . $f('ค่าเช่าเพิ่มเติม ต่อเดือน') . ' — ใช้ตามที่กรอกในบิลแต่ละเดือน (ไม่ได้ตั้งเป็นรายการค่าเช่าของห้อง)';
            }
            else $this->errors[] = 'ชีต 1: "ค่าเช่าเพิ่มเติม ต่อเดือน" แบบข้อความยังไม่รองรับ — ตั้งรายการค่าเช่าแยกในสาขาแล้วกรอกตามชื่อรายการ';
        }
        if ($f('เลขมิเตอร์ไฟ วันเข้าพัก') || $f('เลขมิเตอร์น้ำ วันเข้าพัก')) {
            $this->warnings[] = 'ชีต 1: มีเลขมิเตอร์วันเข้าพัก — เก็บลงสัญญา (water/electricity_meter_start_living)';
        }

        // ----- ค่าจอง / เงินประกัน -----
        $booking = $this->num($f('ค่าจอง')) ?: 0;
        if ($booking > 0 && $this->option('skip-booking')) {
            $this->warnings[] = 'ชีต 1: ข้ามค่าจอง ' . number_format($booking, 2) . ' (--skip-booking)';
            $booking = 0;
        }
        $booking_date = $this->date($f('วันที่รับค่าจอง'));
        if ($this->num($f('ค่าทำสัญญา'))) {
            $this->warnings[] = 'ชีต 1: ข้ามค่าทำสัญญา ' . number_format($this->num($f('ค่าทำสัญญา')), 2) . ' (ไม่นำเข้า)';
        }
        // เงินประกัน: รุ่นเก่า "เงินประกัน" ก้อนเดียว / รุ่นใหม่ "เงินประกันการเช่า" + "เงินประกันการใช้ไฟฟ้า-ประปา" → รวมเป็นบิลเงินประกันใบเดียว แยกบรรทัด
        $deposit_parts = [];
        $part = function ($title, $amount, $date_v, $channel_v, $receipt_v) use (&$deposit_parts, $channels) {
            $amount = $this->num($amount) ?: 0;
            if ($amount <= 0) return;
            $channel_name = trim((string) $channel_v);
            $date = $this->date($date_v);
            if (!$date) $this->errors[] = "ชีต 1: มี{$title}แต่ไม่มีวันที่รับเงิน";
            if (!isset($channels[$channel_name])) $this->errors[] = "ชีต 1: ช่องทางรับ{$title} \"$channel_name\" ไม่รู้จัก";
            $deposit_parts[] = ['title' => $title, 'amount' => $amount, 'payments' => [[
                'date' => $date, 'amount' => $amount, 'channel' => $channels[$channel_name] ?? null, 'channel_name' => $channel_name,
                'receipt_no' => trim((string) $receipt_v) ?: null, 'source' => 'ชีต 1',
            ]]];
        };
        $part('เงินประกันห้อง',
            $this->formFirst($data, ['เงินประกัน', 'เงินประกันการเช่า']),
            $this->formFirst($data, ['วันที่รับเงินประกัน', 'วันที่รับเงินประกันการเช่า']),
            $this->formFirst($data, ['ช่องทางรับเงินประกัน']) ?? $this->formFirst($data, ['ช่องทางรับเงินประกันการเช่า'], 'เงินประกันการเช่า'),
            $this->formFirst($data, ['เลขที่ใบเสร็จเงินประกัน']) ?? $this->formFirst($data, ['เลขที่ใบเสร็จเงินประกันการเช่า'], 'เงินประกันการเช่า'));
        $part('เงินประกันการใช้ไฟฟ้า-ประปา',
            $this->formFirst($data, ['เงินประกันการใช้ไฟฟ้า-ประปา']),
            $this->formFirst($data, ['วันที่รับเงินประกันการใช้ไฟฟ้า-ประปา']),
            $this->formFirst($data, ['ช่องทางรับเงินประกันการใช้ไฟฟ้า-ประปา']) ?? $this->formFirst($data, ['ช่องทางรับเงินประกันการเช่า'], 'วันที่รับเงินประกันการใช้ไฟฟ้า-ประปา'),
            $this->formFirst($data, ['เลขที่ใบเสร็จเงินประกันการเช่า'], 'วันที่รับเงินประกันการใช้ไฟฟ้า-ประปา'));
        $deposit = round(array_sum(array_column($deposit_parts, 'amount')), 2);
        $deposit_channel = $deposit_parts[0]['payments'][0]['channel'] ?? null;
        $deposit_channel_name = $deposit_parts[0]['payments'][0]['channel_name'] ?? '';
        // ภาษีที่ดินฯ ในชีต 1 (ปีภาษี ตามลำดับ) — ยอด/การชำระใช้ตามชีต 2
        $tax_years = [];
        foreach ($data['form_rows'] as $row) {
            if ($row['key'] === $this->norm('ปีภาษี') && $row['value'] !== null && $row['value'] !== '') $tax_years[] = (int) $row['value'];
        }
        if ($booking > $deposit) $this->errors[] = 'ค่าจองมากกว่าเงินประกัน — หักจากเงินประกันไม่ได้';
        $booking_channel_name = $this->option('booking-channel') ?: $deposit_channel_name;
        $booking_channel = $channels[$booking_channel_name] ?? null;
        if ($booking > 0 && !$booking_channel) $this->errors[] = "ช่องทางรับค่าจอง \"$booking_channel_name\" ไม่รู้จัก";
        if ($booking > 0 && !$this->option('booking-channel')) {
            $this->warnings[] = "ไฟล์ไม่มีช่องทางรับค่าจอง — ใช้ \"$booking_channel_name\" ตามเงินประกัน (เปลี่ยนได้ด้วย --booking-channel=)";
        }

        // ----- สถานะ -----
        $status = trim((string) $f('สถานะปัจจุบัน'));
        if ($status === '') {
            $status = 'พักอยู่';
            $this->warnings[] = 'ชีต 1: สถานะว่าง → ถือว่า "พักอยู่"';
        }
        if ($status !== 'พักอยู่') $this->errors[] = "สถานะ \"$status\" ยังไม่รองรับ (รองรับเฉพาะ พักอยู่)";

        // ----- ชีต 2: บิล -----
        $col = $data['col'];
        foreach (['เดือน', 'ปี', 'ค่าเช่าห้อง'] as $h) {
            if (!isset($col[$this->norm($h)])) $this->errors[] = "ชีตบิล: ไม่มีคอลัมน์ \"$h\"";
        }
        $item_cols = [];
        foreach ($rent_items as $id => $it) {
            if (isset($col[$this->norm($it['name'])])) $item_cols[$id] = $this->norm($it['name']);
            else $this->errors[] = "ชีตบิล: ไม่มีคอลัมน์รายการค่าเช่า \"{$it['name']}\"";
        }
        if ($this->errors) return;

        $overrides = [];
        foreach ((array) $this->option('bill-date') as $o) {
            if (!preg_match('#^(\d{1,2})/(\d{4})=(.+)$#', trim($o), $m) || !($d = $this->date($m[3]))) {
                $this->errors[] = "--bill-date \"$o\" รูปแบบไม่ถูก (เดือน/ปี=วว/ดด/ปปปป)";
                continue;
            }
            $overrides[sprintf('%d/%d', $m[1], $m[2])] = $d;
        }

        $bills = [];
        $sheet2_deposit = ['rows' => [], 'payments' => []]; // แถวเงินประกันในชีตบิล (รุ่นใหม่)
        $taxes = ['bills' => [], 'payments' => []];         // ภาษีที่ดินฯ → รายรับ
        $skipped_contract = ['bill' => 0, 'paid' => 0, 'rows' => []]; // ค่าทำสัญญา → ไม่นำเข้า
        foreach ($data['rows'] as $row) {
            $v = $row['vals']; $r = $row['row'];
            $month = $v['เดือน'] ?? null; $year = $v['ปี'] ?? null;
            if ($month !== null && !is_numeric($month)) continue; // แถวคำอธิบายใต้หัวตาราง (เช่น "1-12")
            $pay = null;
            if (isset($v['วันที่ชำระ']) || isset($v['ยอดที่ชำระ'])) {
                $pdate = $this->date($v['วันที่ชำระ'] ?? null);
                $pamount = $this->num($v['ยอดที่ชำระ'] ?? null);
                $pch_name = trim((string) ($v['ช่องทาง'] ?? ''));
                if (!$pdate) $this->errors[] = "ชีตบิล แถว $r: วันที่ชำระว่าง/อ่านไม่ได้";
                if (!$pamount) $this->errors[] = "ชีตบิล แถว $r: ยอดที่ชำระว่าง/ไม่ใช่ตัวเลข";
                if (!isset($channels[$pch_name])) $this->errors[] = "ชีตบิล แถว $r: ช่องทาง \"$pch_name\" ไม่รู้จัก";
                $rno = $this->colValue($v, 'เลขที่ใบเสร็จรับเงิน') ?? ($v['เลขที่ใบเสร็จ'] ?? null);
                $pay = [
                    'row' => $r, 'date' => $pdate, 'amount' => $pamount, 'channel' => $channels[$pch_name] ?? null,
                    'channel_name' => $pch_name, 'receipt_no' => $rno !== null ? trim((string) $rno) : null,
                    'note' => isset($v['หมายเหตุ']) ? trim((string) $v['หมายเหตุ']) : '',
                ];
            }
            // ----- แบบฟอร์มรุ่นใหม่: แถวที่ไม่ใช่บิลค่าเช่า -----
            $note = isset($v['หมายเหตุ']) ? trim((string) $v['หมายเหตุ']) : '';
            $has_rent = isset($v['ค่าเช่าห้อง']);
            $fee = $this->num($v[$this->norm('ค่าทำสัญญา')] ?? null);
            $tax = $this->num($v[$this->norm('ภาษีที่ดินสิ่งปลูกสร้าง')] ?? null);
            $dep_rent = $this->num($v[$this->norm('เงินประกันค่าเช่าห้อง')] ?? null);
            $dep_util = $this->num($v[$this->norm('เงินประกันการใช้ไฟฟ้า-ประปา')] ?? null);
            if (!$has_rent && $fee) { // บิลค่าทำสัญญา → ข้าม
                $skipped_contract['bill'] += $fee;
                $skipped_contract['rows'][] = $r;
                if ($pay) $skipped_contract['paid'] += $pay['amount'];
                continue;
            }
            if ($month !== null && !$has_rent && ($dep_rent || $dep_util)) { // บิลเงินประกัน
                $sheet2_deposit['rows'][] = [
                    'row' => $r, 'part' => $dep_rent ? 'เงินประกันห้อง' : 'เงินประกันการใช้ไฟฟ้า-ประปา', 'amount' => $dep_rent ?: $dep_util,
                    'invoice_no' => ($inv = $this->colValue($v, 'เลขที่ใบแจ้งหนี้')) !== null ? trim((string) $inv) : null,
                    'issue' => $this->date($v['วันที่ออกบิล'] ?? null),
                ];
                if ($pay) $sheet2_deposit['payments'][] = $pay + ['part' => $dep_rent ? 'เงินประกันห้อง' : 'เงินประกันการใช้ไฟฟ้า-ประปา'];
                continue;
            }
            if ($month === null && $tax) { // ยอดภาษีที่ดินฯ (ไม่อยู่ในบิล)
                $taxes['bills'][] = ['row' => $r, 'amount' => $tax];
                if ($pay) $taxes['payments'][] = $pay;
                continue;
            }
            if ($month === null && $pay) { // แถวจ่ายเพิ่ม: ดูจากหมายเหตุว่าเป็นของอะไร
                if (mb_strpos($note, 'ภาษี') !== false) { $taxes['payments'][] = $pay; continue; }
                if (mb_strpos($note, 'เงินประกัน') !== false) {
                    $is_util = mb_strpos($note, 'ไฟฟ้า') !== false || mb_strpos($note, 'ประปา') !== false;
                    $sheet2_deposit['payments'][] = $pay + ['part' => $is_util ? 'เงินประกันการใช้ไฟฟ้า-ประปา' : 'เงินประกันห้อง'];
                    continue;
                }
                if (preg_match('/^จ่ายครั้งที่/u', $note) || mb_strpos($note, 'ค่าทำสัญญา') !== false) {
                    $skipped_contract['paid'] += $pay['amount'];
                    $skipped_contract['rows'][] = $r;
                    continue;
                }
            }
            if ($month === null) { // แถวจ่ายเพิ่มของบิลด้านบน
                if (!$bills) { $this->errors[] = "ชีตบิล แถว $r: มีการชำระแต่ไม่มีบิลด้านบน"; continue; }
                if (!$pay) continue;
                $bills[count($bills) - 1]['payments'][] = $pay;
                if ($row['extra']) $bills[count($bills) - 1]['note'][] = implode(' ', $row['extra']);
                continue;
            }
            if (!is_numeric($year)) { $this->errors[] = "ชีตบิล แถว $r: ปีไม่ถูกต้อง"; continue; }
            $month = (int) $month; $year = (int) $year;
            if ($year > 2400) $year -= 543;
            if ($month < 1 || $month > 12) { $this->errors[] = "ชีตบิล แถว $r: เดือน $month ไม่ถูกต้อง"; continue; }

            $lines = [];
            $rent_v = $this->num($v['ค่าเช่าห้อง'] ?? null);
            if (!$rent_v) $this->errors[] = "ชีตบิล แถว $r: ค่าเช่าห้องว่าง";
            $lines[] = ['title' => sprintf('ค่าเช่าห้อง (Room rate) %s เดือน %02d/%d', $room->name, $month, $year), 'price' => $rent_v, 'item' => 0, 'discount' => 0];
            foreach ($item_cols as $id => $h) {
                $p = $this->num($v[$h] ?? null);
                if ($p === false) $this->errors[] = "ชีตบิล แถว $r: {$rent_items[$id]['name']} ไม่ใช่ตัวเลข";
                if ($p) $lines[] = ['title' => $rent_items[$id]['name'], 'price' => $p, 'item' => $id, 'discount' => 0];
            }
            $other_cols = ['ค่าเช่าเพิ่มเติม' => 'ค่าเช่าเพิ่มเติม', 'ค่าไฟ (บาท)' => 'ค่าไฟฟ้า (Electrical rate) เดือน ' . $month,
                           'ค่าน้ำ (บาท)' => 'ค่าน้ำ (Water rate) เดือน ' . $month, 'ค่าปรับ' => 'ค่าปรับ'];
            foreach ($other_cols as $h => $title) {
                $p = $this->num($v[$this->norm($h)] ?? null);
                if ($p === false) $this->errors[] = "ชีตบิล แถว $r: $h ไม่ใช่ตัวเลข";
                if ($p) $lines[] = ['title' => $title, 'price' => $p, 'item' => null, 'discount' => 0, 'fine' => $h === 'ค่าปรับ' ? 1 : 0];
            }
            if (!empty($v['ค่าบริการอื่น'])) { // "ชื่อ ราคา, ชื่อ ราคา"
                foreach (explode(',', (string) $v['ค่าบริการอื่น']) as $part) {
                    if (!preg_match('/^(.*\S)\s+([\d.,]+)$/u', trim($part), $m)) { $this->errors[] = "ชีตบิล แถว $r: ค่าบริการอื่น \"$part\" อ่านไม่ได้"; continue; }
                    $lines[] = ['title' => $m[1], 'price' => $this->num($m[2]), 'item' => null, 'discount' => 0];
                }
            }
            $disc = $this->num($v['ส่วนลด'] ?? null);
            if ($disc) $lines[] = ['title' => 'ส่วนลด', 'price' => abs($disc), 'item' => null, 'discount' => 1];

            $sum = round(array_sum(array_map(function ($l) { return $l['discount'] ? -$l['price'] : $l['price']; }, $lines)), 2);
            $total_given = $this->num($v['ยอดรวมบิล'] ?? null);
            if ($total_given === false) $this->errors[] = "ชีตบิล แถว $r: ยอดรวมบิลไม่ใช่ตัวเลข";
            elseif ($total_given !== null && abs($total_given - $sum) > 0.01) $this->errors[] = "ชีตบิล แถว $r: ยอดรวมบิล $total_given ≠ ผลรวมรายการ $sum";
            elseif ($total_given === null) $this->warnings[] = sprintf('บิล %02d/%d: ไม่ได้กรอกยอดรวมบิล ใช้ผลรวมรายการ %s', $month, $year, number_format($sum, 2));

            $issue = $this->date($v['วันที่ออกบิล'] ?? null);
            $key = "$month/$year";
            if (isset($overrides[$key])) {
                $this->warnings[] = sprintf('บิล %02d/%d: วันที่ออกบิล %s → %s (--bill-date)', $month, $year, $issue ? $issue->format('d/m/Y') : '-', $overrides[$key]->format('d/m/Y'));
                $issue = $overrides[$key];
                unset($overrides[$key]);
            }
            if (!$issue) $this->errors[] = "ชีตบิล แถว $r: วันที่ออกบิลว่าง/อ่านไม่ได้";

            $bills[] = [
                'row' => $r, 'month' => $month, 'year' => $year, 'invoice_no' => ($inv = $this->colValue($v, 'เลขที่ใบแจ้งหนี้')) !== null ? trim((string) $inv) : null,
                'issue' => $issue, 'lines' => $lines, 'total' => $sum, 'payments' => $pay ? [$pay] : [],
                'note' => $row['extra'] ? [implode(' ', $row['extra'])] : [],
            ];
        }
        foreach ($overrides as $k => $d) $this->errors[] = "--bill-date $k: ไม่พบบิลเดือนนี้ในไฟล์";
        if (!$bills) $this->errors[] = 'ชีตบิล: ไม่มีบิล';

        // ตรวจลำดับ/ยอดของบิล
        $seen = []; $prev = null;
        foreach ($bills as $i => &$b) {
            $label = sprintf('บิล %02d/%d', $b['month'], $b['year']);
            $k = $b['year'] * 12 + $b['month'];
            if (isset($seen[$k])) $this->errors[] = "$label ซ้ำ";
            $seen[$k] = true;
            if ($prev && $k <= $prev['year'] * 12 + $prev['month']) $this->errors[] = "$label ต้องเรียงเดือนจากเก่าไปใหม่";
            if ($prev && $b['issue'] && $prev['issue'] && $b['issue']->lt($prev['issue'])) {
                $this->errors[] = "$label วันที่ออกบิล {$b['issue']->format('d/m/Y')} ก่อนบิลก่อนหน้า ({$prev['issue']->format('d/m/Y')}) — ถ้ากรอกผิดให้แก้ด้วย --bill-date={$b['month']}/{$b['year']}=วว/ดด/ปปปป";
            }
            $paid = round(array_sum(array_column($b['payments'], 'amount')), 2);
            if ($paid - $b['total'] > 0.01) $this->warnings[] = "$label ชำระ $paid เกินยอดบิล {$b['total']} — บันทึกตามที่จ่าย ส่วนเกิน " . ($paid - $b['total']) . ' ใส่บรรทัด "ชำระเกินยอดบิล" ในใบเสร็จ';
            foreach ($b['payments'] as $p) {
                if ($p['date'] && $b['issue'] && $p['date']->lt($b['issue'])) $this->warnings[] = "$label ชำระ {$p['date']->format('d/m/Y')} ก่อนวันออกบิล";
            }
            $b['paid'] = $paid;
            $b['initial'] = $i === 0; // บิลแรกของการเข้าพัก = บิลแรกเข้า
            $prev = $b;
        }
        unset($b);

        // ----- เงินประกันจากชีตบิล (รุ่นใหม่): ใช้วันที่/ช่องทาง/เลขใบเสร็จตามชีตบิล ยอดต้องตรงกับชีต 1 -----
        $deposit_invoice = null; $deposit_issue = null;
        if ($sheet2_deposit['rows']) {
            $deposit_invoice = $sheet2_deposit['rows'][0]['invoice_no'];
            $deposit_issue = $sheet2_deposit['rows'][0]['issue'] ?: null;
            if (count($sheet2_deposit['rows']) > 1) {
                $this->warnings[] = 'เงินประกัน: ชีตบิลมี ' . count($sheet2_deposit['rows']) . ' ใบ (' . implode(', ', array_filter(array_column($sheet2_deposit['rows'], 'invoice_no'))) . ") → รวมเป็นบิลเงินประกันใบเดียว เลขที่ $deposit_invoice";
            }
            foreach ($deposit_parts as &$dp_part) {
                $rows_of = array_filter($sheet2_deposit['rows'], fn ($x) => $x['part'] === $dp_part['title']);
                $amount2 = round(array_sum(array_column($rows_of, 'amount')), 2);
                if ($rows_of && abs($amount2 - $dp_part['amount']) > 0.01) $this->errors[] = "{$dp_part['title']}: ชีต 1 = {$dp_part['amount']} แต่ชีตบิล = $amount2";
                $pays = array_values(array_filter($sheet2_deposit['payments'], fn ($x) => $x['part'] === $dp_part['title']));
                if ($pays) {
                    $p1 = $dp_part['payments'][0];
                    $p2 = $pays[0];
                    if ($p1['date'] && $p2['date'] && !$p1['date']->eq($p2['date'])) {
                        $this->warnings[] = "{$dp_part['title']}: วันที่รับเงินชีต 1 = {$p1['date']->format('d/m/Y')} ไม่ตรงชีตบิล {$p2['date']->format('d/m/Y')} → ใช้ชีตบิล";
                    }
                    $dp_part['payments'] = array_map(fn ($x) => $x + ['source' => 'ชีตบิล แถว ' . $x['row']], $pays);
                }
                $paid2 = round(array_sum(array_column($dp_part['payments'], 'amount')), 2);
                if ($paid2 - $dp_part['amount'] > 0.01) $this->errors[] = "{$dp_part['title']}: ชำระ $paid2 เกินยอด {$dp_part['amount']}";
            }
            unset($dp_part);
            foreach ($sheet2_deposit['rows'] as $x) {
                if (!in_array($x['part'], array_column($deposit_parts, 'title'), true)) $this->errors[] = "ชีตบิล แถว {$x['row']}: มี{$x['part']} แต่ชีต 1 ไม่ได้กรอก";
            }
        }

        // ----- ภาษีที่ดินฯ (ชีตบิล) → รายรับ ไล่จับคู่การชำระกับยอดภาษีแต่ละปีตามลำดับ -----
        $tax_incomes = [];
        if ($taxes['bills'] || $taxes['payments']) {
            $queue = array_map(fn ($tb, $i) => ['amount' => $tb['amount'], 'left' => $tb['amount'], 'year' => $tax_years[$i] ?? null, 'row' => $tb['row']], $taxes['bills'], array_keys($taxes['bills']));
            $qi = 0;
            foreach ($taxes['payments'] as $p) {
                $need = $p['amount'];
                while ($qi < count($queue) && $queue[$qi]['left'] <= 0.009) $qi++;
                $year_of = $queue[$qi]['year'] ?? null;
                if ($qi < count($queue)) $queue[$qi]['left'] = round($queue[$qi]['left'] - $need, 2);
                else $this->warnings[] = "ชีตบิล แถว {$p['row']}: ชำระภาษีที่ดินฯ {$p['amount']} เกินยอดภาษีที่กรอกไว้";
                $tax_incomes[] = $p + ['year' => $year_of];
            }
            foreach ($queue as $q) {
                if ($q['left'] > 0.009) $this->warnings[] = sprintf('ภาษีที่ดินฯ%s (ชีตบิล แถว %d) ยอด %s ยังไม่ได้ชำระ %s — ไม่นำเข้าส่วนที่ยังไม่จ่าย', $q['year'] ? ' ปี ' . $q['year'] : '', $q['row'], number_format($q['amount'], 2), number_format($q['left'], 2));
                if ($q['left'] < -0.009) $this->warnings[] = sprintf('ภาษีที่ดินฯ%s (ชีตบิล แถว %d) ชำระเกินยอด %s', $q['year'] ? ' ปี ' . $q['year'] : '', $q['row'], number_format(-$q['left'], 2));
            }
        }
        if ($skipped_contract['rows']) {
            $this->warnings[] = sprintf('ชีตบิล: ข้ามค่าทำสัญญา (ยอด %s, รับชำระ %s) แถว %s', number_format($skipped_contract['bill'], 2), number_format($skipped_contract['paid'], 2), implode(',', $skipped_contract['rows']));
        }
        // เลขใบเสร็จซ้ำในไฟล์ (ใบเสร็จเดียวจ่ายหลายบิล) → ระบบแยกใบเสร็จต่อบิล ใช้เลขเดิมซ้ำได้
        $nos = [];
        foreach ($bills as $b) foreach ($b['payments'] as $p) if ($p['receipt_no']) $nos[$p['receipt_no']][] = sprintf('%02d/%d', $b['month'], $b['year']);
        foreach ($nos as $no => $where) if (count($where) > 1) $this->warnings[] = "เลขใบเสร็จ $no ใช้กับหลายบิล (" . implode(', ', $where) . ') — สร้างใบเสร็จแยกต่อบิล เลขเดียวกัน';

        $data['branch'] = $branch;
        $data['room'] = $room;
        $data['renter'] = $renter;
        $data['contract'] = [
            'move_in' => $move_in, 'start' => $start, 'end' => $end, 'period' => (int) $period, 'rent' => $rent,
            'remark' => trim((string) $f('หมายเหตุ')),
            'water_start' => (int) $this->num($f('เลขมิเตอร์น้ำ วันเข้าพัก')), 'ele_start' => (int) $this->num($f('เลขมิเตอร์ไฟ วันเข้าพัก')),
        ];
        $data['booking'] = ['amount' => $booking, 'date' => $booking_date, 'channel' => $booking_channel];
        $first_pay = $deposit_parts[0]['payments'][0] ?? null;
        $data['deposit'] = ['amount' => $deposit, 'date' => $first_pay['date'] ?? null, 'channel' => $deposit_channel, 'parts' => $deposit_parts,
                            'invoice_no' => $deposit_invoice, 'issue' => $deposit_issue];
        $data['taxes'] = $tax_incomes;
        $data['bills'] = $bills;
    }

    private function printReconciliation($data)
    {
        $c = $data['contract'];
        $this->line('');
        $this->info("สาขา {$data['branch']->name} (id {$data['branch']->id}) ห้อง {$data['room']->name} (id {$data['room']->id})");
        $this->line(sprintf('ผู้เช่า: %s %s %s  เลขบัตร %s', $data['renter']['prefix'], $data['renter']['name'], $data['renter']['surname'], $data['renter']['id_card_number']));
        $this->line(sprintf('สัญญา %s – %s (%d เดือน) เข้าพัก %s ค่าเช่า %s/เดือน', $c['start']->format('d/m/Y'), $c['end']->format('d/m/Y'), $c['period'], $c['move_in']->format('d/m/Y'), number_format($c['rent'], 2)));
        $d = $data['deposit']; $bk = $data['booking'];
        $this->line(sprintf('ค่าจอง %s (%s) | เงินประกันรวม %s − หักค่าจอง %s = รับเพิ่ม %s  บิลเลขที่ %s',
            number_format($bk['amount'], 2), $bk['date'] ? $bk['date']->format('d/m/Y') : '-',
            number_format($d['amount'], 2), number_format($bk['amount'], 2), number_format($d['amount'] - $bk['amount'], 2), $d['invoice_no'] ?: '(สร้างใหม่)'));
        foreach ($d['parts'] as $pt) {
            foreach ($pt['payments'] as $p) {
                $this->line(sprintf('   - %s %s: รับ %s %s %s เลขที่ %s (%s)', $pt['title'], number_format($pt['amount'], 2), $p['date'] ? $p['date']->format('d/m/Y') : '-',
                    number_format($p['amount'], 2), $p['channel_name'], $p['receipt_no'] ?: '(สร้างใหม่)', $p['source'] ?? ''));
            }
        }
        foreach ($data['taxes'] ?? [] as $t) {
            $this->line(sprintf('รายรับ ภาษีที่ดินฯ%s: %s %s %s  (%s)', $t['year'] ? ' ปี ' . $t['year'] : '', $t['date']->format('d/m/Y'), number_format($t['amount'], 2), $t['channel_name'], $t['note']));
        }
        $rows = [];
        $sum_total = 0; $sum_paid = 0;
        foreach ($data['bills'] as $b) {
            $rows[] = [
                sprintf('%02d/%d', $b['month'], $b['year']) . ($b['initial'] ? ' แรกเข้า' : ''),
                $b['invoice_no'] ?: '(ใหม่)', $b['issue']->format('d/m/Y'),
                number_format($b['total'], 2), number_format($b['paid'], 2), number_format($b['total'] - $b['paid'], 2),
                implode("\n", array_map(function ($p) { return sprintf('%s %s %s %s', $p['date']->format('d/m/Y'), number_format($p['amount'], 2), $p['channel_name'], $p['receipt_no'] ?: '(ไม่มีเลข)'); }, $b['payments'])),
            ];
            $sum_total += $b['total']; $sum_paid += $b['paid'];
        }
        $rows[] = ['รวม', '', '', number_format($sum_total, 2), number_format($sum_paid, 2), number_format($sum_total - $sum_paid, 2), ''];
        $this->table(['บิล', 'เลขที่เดิม', 'ออกบิล', 'ยอดบิล', 'ชำระ', 'ค้าง', 'การชำระ'], $rows);
    }

    // =====================================================================
    // ลบข้อมูลการเข้าพักเดิมของห้อง (--replace-room)
    // =====================================================================

    private function clearRoom($data)
    {
        $room_id = $data['room']->id;
        $occ_ids = DB::table('occupancys')->where('ref_room_id', $room_id)->pluck('id')->all();
        $bill_ids = DB::table('rent_bills')->where(function ($q) use ($occ_ids, $room_id) {
            $q->whereIn('ref_occupancy_id', $occ_ids ?: [0])->orWhere('ref_room_id', $room_id);
        })->pluck('id')->all();
        $receipt_ids = DB::table('receipts')->where(function ($q) use ($occ_ids, $bill_ids, $room_id) {
            $q->whereIn('ref_occupancy_id', $occ_ids ?: [0])->orWhereIn('ref_rent_bill_id', $bill_ids ?: [0])->orWhere('ref_room_id', $room_id);
        })->pluck('id')->all();
        if (!$occ_ids && !$bill_ids && !$receipt_ids) {
            $this->line('ห้องว่าง ไม่มีข้อมูลเดิม');
            return;
        }
        if (!$this->option('replace-room')) {
            $now = DB::table('rooms')->where('id', $room_id)->first(['status', 'ref_occupancy_id']);
            // ห้องว่าง: ref_occupancy_id = 0 หรือยังชี้การเข้าพักเดิมที่จบแล้ว (ย้ายออกในระบบไม่ล้างค่านี้)
            $active = DB::table('occupancys')->whereIn('id', $occ_ids ?: [0])->whereIn('status', [1, 2])->exists();
            if ((int) $now->status === 0 && !$active) {
                $this->line('ห้องว่าง (มีประวัติการเข้าพักเดิม ' . count($occ_ids) . ' ครั้ง เก็บไว้ ไม่ลบ)');
                return;
            }
            throw new \RuntimeException("ห้อง {$data['room']->name} มีข้อมูลการเข้าพักเดิม (occupancy " . implode(',', $occ_ids) . ') — ใส่ --replace-room เพื่อลบก่อนนำเข้า');
        }
        $contract_ids = DB::table('contracts')->whereIn('ref_occupancy_id', $occ_ids ?: [0])->orWhere('ref_room_id', $room_id)->pluck('id')->all();
        $rfr_ids = DB::table('room_for_rents')->whereIn('ref_occupancy_id', $occ_ids ?: [0])->pluck('id')->all();
        $renter_ids = DB::table('room_for_rents')->whereIn('id', $rfr_ids ?: [0])->pluck('ref_renter_id')
            ->merge(DB::table('contracts')->whereIn('id', $contract_ids ?: [0])->pluck('ref_renter_id'))
            ->filter()->unique()->values()->all();

        $plan = [
            ['payment_lists', fn ($q) => $q->where('document_type', 1)->whereIn('ref_payment_id', $bill_ids ?: [0])],
            ['payment_lists', fn ($q) => $q->where('document_type', 2)->whereIn('ref_payment_id', $receipt_ids ?: [0])],
            ['income_expenses', fn ($q) => $q->whereIn('ref_receipt_id', $receipt_ids ?: [0])],
            ['additional_costs', fn ($q) => $q->whereIn('ref_rent_bill_id', $bill_ids ?: [0])],
            ['advance_receipts', fn ($q) => $q->whereIn('ref_occupancy_id', $occ_ids ?: [0])],
            ['room_move_histories', fn ($q) => $q->whereIn('ref_occupancy_id', $occ_ids ?: [0])],
            ['damaged_assets', fn ($q) => $q->whereIn('ref_occupancy_id', $occ_ids ?: [0])->orWhereIn('ref_contract_id', $contract_ids ?: [0])],
            ['check_in_day_room_rents', fn ($q) => $q->whereIn('ref_occupancy_id', $occ_ids ?: [0])],
            ['vehicles', fn ($q) => $q->whereIn('ref_room_for_rent_id', $rfr_ids ?: [0])],
            ['dummy_rooms', fn ($q) => $q->whereIn('ref_contract_id', $contract_ids ?: [0])],
            ['receipts', fn ($q) => $q->whereIn('id', $receipt_ids ?: [0])],
            ['rent_bills', fn ($q) => $q->whereIn('id', $bill_ids ?: [0])],
            ['contracts', fn ($q) => $q->whereIn('id', $contract_ids ?: [0])],
            ['room_for_rents', fn ($q) => $q->whereIn('id', $rfr_ids ?: [0])],
            ['occupancys', fn ($q) => $q->whereIn('id', $occ_ids ?: [0])],
        ];
        $this->line('ลบข้อมูลเดิมของห้อง:');
        foreach ($plan as [$table, $where]) {
            if (!\Illuminate\Support\Facades\Schema::hasTable($table)) continue;
            $rows = $where(DB::table($table))->get();
            if ($rows->isEmpty()) continue;
            $where(DB::table($table))->delete();
            $this->log['deleted'][$table] = array_merge($this->log['deleted'][$table] ?? [], $rows->map(fn ($r) => (array) $r)->all());
            $this->line(sprintf('  - %-20s %d แถว (id %s)', $table, $rows->count(), $rows->pluck('id')->implode(',')));
        }
        // ผู้เช่าที่ไม่มีสัญญา/การจองอื่นแล้ว → ลบด้วย
        foreach ($renter_ids as $rid) {
            $in_use = DB::table('contracts')->where('ref_renter_id', $rid)->exists()
                || DB::table('room_for_rents')->where('ref_renter_id', $rid)->exists()
                || DB::table('receipts')->where('ref_renter_id', $rid)->exists();
            if ($in_use) { $this->line("  = renters $rid ยังถูกใช้ที่อื่น เก็บไว้"); continue; }
            $row = DB::table('renters')->where('id', $rid)->first();
            if (!$row) continue;
            DB::table('renters')->where('id', $rid)->delete();
            $this->log['deleted']['renters'][] = (array) $row;
            $this->line("  - renters              1 แถว (id $rid)");
        }
        // ห้องกลับเป็นห้องว่างก่อนนำเข้า (ตั้งค่าห้อง/มิเตอร์/รายการค่าเช่าเก็บไว้)
        $before = DB::table('rooms')->where('id', $room_id)->first(['id', 'ref_occupancy_id', 'status', 'booking_type']);
        DB::table('rooms')->where('id', $room_id)->update(['ref_occupancy_id' => 0, 'status' => 0]);
        $this->log['updated']['rooms_before_clear'] = (array) $before;
    }

    // =====================================================================
    // เขียนการเข้าพัก
    // =====================================================================

    // created_at ของเอกสาร = วันที่ในไฟล์ (เวลา 09:00 + ลำดับนาที ให้เรียงตามลำดับที่สร้าง)
    private function at(Carbon $d)
    {
        $k = $d->format('Y-m-d');
        $n = $this->clock[$k] = ($this->clock[$k] ?? -1) + 1;
        return $d->copy()->setTime(9, 0)->addMinutes($n)->format('Y-m-d H:i:s');
    }

    // จด id ที่สร้าง + เวลา created_at/updated_at ที่ต้องการ (ตาราง rent_bills/payment_lists/renters/occupancys มี created_at ON UPDATE CURRENT_TIMESTAMP
    // → ทุกครั้งที่ save ซ้ำ created_at จะเปลี่ยนเป็นเวลาปัจจุบัน จึงต้องตั้งกลับตอนท้าย: fixTimestamps)
    private $times = [];
    private function track($table, $model)
    {
        $this->log['inserted'][$table][] = $model->id;
        $at = $model->getAttributes()['created_at'];
        $this->times[$table][$model->id] = [$at, $at];
    }
    private function fixTimestamps()
    {
        foreach ($this->times as $table => $rows) {
            foreach ($rows as $id => [$created, $updated]) {
                DB::table($table)->where('id', $id)->update(['created_at' => $created, 'updated_at' => $updated]);
            }
        }
    }
    // บิลค่าจอง/เงินประกัน: รับเงินครบ → ชำระแล้ว (5) แบบ RoomController::store / insert_receipt
    private function settleBill($bill, $at)
    {
        $bill->load('payment_list', 'receipt.payment_list');
        $paid = $bill->receipt->sum(fn ($r) => $r->total_amount);
        if (abs($paid - $bill->total_amount) < 0.01) $bill->ref_status_id = 5;
        $bill->save();
        $this->times['rent_bills'][$bill->id][1] = $at;
    }

    private function stamp($model, $at)
    {
        $model->created_at = $at;
        $model->updated_at = $at;
        return $model;
    }

    // เลขเอกสารรูปแบบระบบ ลงปีเดือนของวันที่เอกสาร (ใช้เมื่อไฟล์ไม่มีเลขเดิม)
    private function systemInvoiceNo(Carbon $d)
    {
        $head = 'INV' . $d->format('Ym');
        $last = RentBill::where('invoice_number', 'LIKE', $head . '%')->orderByRaw('LENGTH(invoice_number) DESC, invoice_number DESC')->value('invoice_number');
        return $head . str_pad(($last ? (int) substr($last, -6) : 0) + 1, 6, '0', STR_PAD_LEFT);
    }
    private function systemReceiptNo($prefix, Carbon $d)
    {
        $head = $prefix . $d->format('Ym');
        $last = Receipt::where('receipt_number', 'LIKE', $head . '%')->orderByRaw('LENGTH(receipt_number) DESC, receipt_number DESC')->value('receipt_number');
        return $head . str_pad(($last ? (int) substr($last, -6) : 0) + 1, 6, '0', STR_PAD_LEFT);
    }

    private function writeStay($data)
    {
        $room = Room::find($data['room']->id);
        $branch_id = $data['branch']->id;
        $user_id = (int) $this->option('user');
        $bank_id = $this->option('bank-id') ?: null;
        $c = $data['contract']; $bk = $data['booking']; $dp = $data['deposit'];
        $first_date = $bk['amount'] > 0 ? $bk['date'] : ($dp['date'] ?? $c['start']);

        // ----- ผู้เช่า (RoomController::store) -----
        $renter = new Renter;
        $renter->ref_branch_id = $branch_id;
        foreach ($data['renter'] as $k => $v) $renter->$k = $v;
        $renter->booking_date = $first_date->format('Y-m-d');
        $renter->booking_channel = 'จองโดยตรงกับที่พัก';
        $this->stamp($renter, $this->at($first_date))->save();
        $this->track('renters', $renter);

        // ----- การเข้าพัก + ห้องพัก -----
        $occ = new Occupancy;
        $occ->ref_room_id = $room->id;
        $occ->booking_type = 2;
        $occ->status = 2; // เข้าพัก
        $occ->check_in_date = $c['move_in']->format('Y-m-d');
        $occ->check_in_at = $c['move_in']->copy()->setTime(9, 0)->format('Y-m-d H:i:s');
        $this->stamp($occ, $renter->created_at)->save();
        $this->track('occupancys', $occ);

        $rfr = new RoomForRents;
        $rfr->ref_occupancy_id = $occ->id;
        $rfr->start_stay_date = $c['start']->format('Y-m-d');
        $rfr->end_stay_date = $c['end']->format('Y-m-d');
        $rfr->period = $c['period'];
        $rfr->ref_room_id = $room->id;
        $rfr->ref_floor_id = $room->ref_floor_id;
        $rfr->ref_building_id = $data['room']->building_id;
        $rfr->ref_branch_id = $branch_id;
        $rfr->ref_renter_id = $renter->id;
        $rfr->ref_user_id = $user_id;
        $rfr->deposit = $bk['amount']; // ช่อง "ค่าจอง" ของฟอร์มจอง
        $rfr->payment_method = $bk['channel'] ?: 1;
        $rfr->payment_received_date = $first_date->format('Y-m-d');
        $rfr->status = 1;
        $this->stamp($rfr, $renter->created_at)->save();
        $this->track('room_for_rents', $rfr);

        $base = ['occ' => $occ, 'rfr' => $rfr, 'room' => $room, 'renter' => $renter, 'branch_id' => $branch_id, 'user_id' => $user_id, 'bank_id' => $bank_id];

        // ----- บิลค่าจอง + ใบเสร็จค่าจอง (type 3) -----
        $booking_receipt = null;
        if ($bk['amount'] > 0) {
            $at = $this->at($bk['date']);
            $bill = $this->newBill($base, 3, (int) $c['start']->format('m'), (int) $c['start']->format('Y'), $this->systemInvoiceNo($bk['date']), $at, null);
            $this->billLine($bill, 'เงินประกันห้อง', $bk['amount'], 0, null, $at);
            $this->finishBill($bill, $bk['channel']);
            $booking_receipt = $this->newReceipt($base, $bill, null, 3, 1, $bk['channel'], $bk['date'], null, '', $at, 0);
            $this->receiptLine($booking_receipt, 'รับชำระค่าจองห้อง ' . $room->name, $bk['amount'], 0, null, $at);
            $this->finishReceipt($booking_receipt, $at, 'ใบเสร็จค่าจองห้อง');
            $this->settleBill($bill, $at);
        }

        // ----- สัญญา (RoomController::insert_contract) -----
        $contract_at = $this->at($dp['date'] ?? $c['start']);
        $contract = new Contract;
        $contract->ref_occupancy_id = $occ->id;
        $contract->ref_renter_id = $renter->id;
        $contract->prefix = $renter->prefix;
        $contract->name = $renter->name;
        $contract->surname = $renter->surname;
        $contract->phone = $renter->phone;
        $contract->id_card_number = $renter->id_card_number;
        $contract->address = $renter->address;
        $contract->contract_date = $c['start']->format('Y-m-d');
        $contract->period = $c['period'];
        $contract->contract_end_date = $c['end']->format('Y-m-d');
        $contract->remark = trim($c['remark'] . $this->tag);
        $contract->ref_room_id = $room->id;
        $contract->security_deposit = $dp['amount'];
        $contract->deduction_booking_amount = $bk['amount'];
        $contract->deduction_booking_date = $bk['amount'] > 0 ? ($dp['date'] ?? $c['start'])->format('Y-m-d') : null;
        $contract->receipt_no = $booking_receipt ? $booking_receipt->receipt_number : null;
        $contract->water_meter_start_living = $c['water_start'];
        $contract->electricity_meter_start_living = $c['ele_start'];
        $contract->use_start_living_meter = 1;
        $this->stamp($contract, $contract_at)->save();
        $this->track('contracts', $contract);
        $base['contract'] = $contract;

        // ----- บิลเงินประกัน (type 2) หักค่าจอง + ใบเสร็จ (insert_receipt: จ่ายเต็ม ref_type 2) -----
        //   รุ่นใหม่: เงินประกันการเช่า + เงินประกันการใช้ไฟฟ้า-ประปา → บิลเดียว แยกบรรทัด ; จ่ายแยกวัน → ใบเสร็จต่อการชำระ
        if ($dp['amount'] > 0) {
            $bill_at = $dp['issue'] ? $this->at($dp['issue']) : $contract_at;
            $bill = $this->newBill($base, 2, (int) $c['start']->format('m'), (int) $c['start']->format('Y'), $dp['invoice_no'] ?: $this->systemInvoiceNo($dp['date']), $bill_at, $contract->id);
            foreach ($dp['parts'] as $pt) $this->billLine($bill, $pt['title'], $pt['amount'], 0, null, $bill_at);
            if ($bk['amount'] > 0) $this->billLine($bill, 'หักจากค่าจองห้องพัก', $bk['amount'], 1, null, $bill_at);
            $this->finishBill($bill, $dp['channel']);
            $pays = [];
            foreach ($dp['parts'] as $pt) foreach ($pt['payments'] as $p) $pays[] = $p + ['title' => $pt['title']];
            usort($pays, fn ($a, $b) => $a['date'] <=> $b['date']);
            $single = count($pays) === 1;
            foreach ($pays as $i => $p) {
                $at = $this->at($p['date']);
                $rc = $this->newReceipt($base, $bill, $contract->id, 2, $single ? 1 : 2, $p['channel'], $p['date'], $p['receipt_no'] ?: null, $p['note'] ?? '', $at, 0);
                $this->receiptLine($rc, $p['title'] === 'เงินประกันห้อง' ? 'ค่าเงินประกันห้อง' : $p['title'], $p['amount'], 0, null, $at);
                if ($i === 0 && $bk['amount'] > 0) $this->receiptLine($rc, 'หักจากค่าจองห้องพัก', $bk['amount'], 1, null, $at);
                $this->finishReceipt($rc, $at, 'ใบเสร็จค่าประกันห้อง');
                $this->settleBill($bill, $at);
            }
        }

        // ----- บิลค่าเช่า (บิลแรก = แรกเข้า) + การชำระ -----
        $branch = DB::table('branchs')->where('id', $branch_id)->first();
        foreach ($data['bills'] as $b) {
            $at = $this->at($b['issue']);
            $note = $b['note'];
            $bill = $this->newBill($base, 1, $b['month'], $b['year'], $b['invoice_no'] ?: $this->systemInvoiceNo($b['issue']), $at, $contract->id, $b['initial'] ? 1 : 0);
            $bill->remark = trim(implode(' / ', $note) . $this->tag);
            $bill_lines = [];
            foreach ($b['lines'] as $l) {
                $bill_lines[] = $this->billLine($bill, $l['title'], $l['price'], $l['discount'], $l['item'], $at, $l['fine'] ?? 0);
            }
            $this->finishBill($bill, null);

            // แบ่งจ่าย: ไล่ตัดยอดตามรายการในบิล (แบบปุ่ม "เลือกรายการแบ่งจ่ายจากใบแจ้งหนี้") เพื่อคงประเภทรายการ/VAT
            $remain = array_map(function ($pl) { return ['pl' => $pl, 'left' => round((float) $pl->price, 2)]; }, array_values(array_filter($bill_lines, fn ($pl) => !$pl->discount)));
            $discount_lines = array_values(array_filter($bill_lines, fn ($pl) => $pl->discount));
            $full_single = count($b['payments']) === 1 && abs($b['payments'][0]['amount'] - $b['total']) < 0.01;
            foreach ($b['payments'] as $p) {
                $pat = $this->at($p['date']);
                $on_time = 1;
                // ธงจ่ายช้า (BillController::payment_bill): บิลค่าเช่าปกติ ชำระหลังวันสุดท้ายที่ชำระของสาขา
                if (!$b['initial'] && (int) $p['date']->format('d') > (int) $branch->payment_end_date) {
                    $on_time = (int) $room->fine_day > 0 ? 2 : 3;
                }
                $format = $full_single ? 1 : 2;
                $rc = $this->newReceipt($base, $bill, $contract->id, 1, $format, $p['channel'], $p['date'], $p['receipt_no'] ?: null, $p['note'], $pat, $b['initial'] ? 1 : 0, $on_time);
                if ($full_single) { // จ่ายเต็มจำนวน: คัดลอกทุกแถวของบิล
                    foreach ($bill_lines as $pl) $this->receiptLine($rc, $pl->title, $pl->price, $pl->discount, $pl->ref_room_rent_item_id, $pat, $pl->fine);
                } else {
                    $need = round($p['amount'], 2);
                    // ส่วนลดของบิล หักจากการชำระครั้งแรก (เก็บเป็นแถวติดลบ แบบ payment_bill from_invoice)
                    foreach ($discount_lines as $dl) {
                        $this->receiptLine($rc, $dl->title, 0 - abs($dl->price), 0, null, $pat);
                        $need = round($need + abs($dl->price), 2);
                    }
                    $discount_lines = [];
                    foreach ($remain as &$rm) {
                        if ($need <= 0) break;
                        if ($rm['left'] <= 0) continue;
                        $take = round(min($rm['left'], $need), 2);
                        $this->receiptLine($rc, $rm['pl']->title, $take, 0, $rm['pl']->ref_room_rent_item_id, $pat, $rm['pl']->fine);
                        $rm['left'] = round($rm['left'] - $take, 2);
                        $need = round($need - $take, 2);
                    }
                    unset($rm);
                    if ($need > 0.009) $this->receiptLine($rc, 'ชำระเกินยอดบิล', $need, 0, null, $pat); // จ่ายเกิน: บันทึกตามที่รับจริง
                }
                $this->finishReceipt($rc, $pat, 'ใบเสร็จค่าเช่าห้อง');
                $bill->payment_channel = $p['channel'];
            }
            $bill->load('payment_list', 'receipt.payment_list');
            $paid = $bill->receipt->sum(fn ($r) => $r->settled_amount);
            $bill->ref_status_id = ($paid + 0.009 >= $bill->total_amount) ? 5 : 7; // 5 ชำระแล้ว / 7 ค้างชำระ (ยังจ่ายไม่ครบ)
            $bill->total = $bill->total_amount;
            $bill->save();
            if ($b['payments']) $this->times['rent_bills'][$bill->id][1] = $this->lastAt;
        }

        // ----- ภาษีที่ดินฯ → รายรับ หมวด "ภาษีที่ดินและสิ่งปลูกสร้าง" (แบบฟอร์มเพิ่มรายรับ: รายรับ + ใบเสร็จประเภท 0) -----
        if ($data['taxes'] ?? []) {
            $cat_name = 'ภาษีที่ดินและสิ่งปลูกสร้าง';
            $had = \App\Models\Category::where('name', $cat_name)->exists();
            $cat_id = \App\Models\Category::findOrCreateByName($cat_name, 1);
            if (!$had) $this->log['inserted']['categorys'][] = $cat_id;
            foreach ($data['taxes'] as $t) $this->writeTaxIncome($base, $t, $cat_id, $cat_name);
        }

        $this->fixTimestamps();

        // ----- ห้อง: มีผู้พักอาศัย -----
        $before = DB::table('rooms')->where('id', $room->id)->first(['ref_occupancy_id', 'status', 'booking_type']);
        DB::table('rooms')->where('id', $room->id)->update(['ref_occupancy_id' => $occ->id, 'status' => 2, 'booking_type' => 2]);
        $this->log['updated']['rooms'][] = ['id' => $room->id, 'before' => (array) $before, 'after' => ['ref_occupancy_id' => $occ->id, 'status' => 2, 'booking_type' => 2]];
    }

    private $lastAt;

    private function writeTaxIncome($base, $t, $cat_id, $cat_name)
    {
        $at = $this->at($t['date']);
        $label = $cat_name . ($t['year'] ? ' ปี ' . $t['year'] : '');
        $renter = $base['renter'];

        $rc = new Receipt;
        $rc->ref_room_id = $base['room']->id;
        $rc->ref_rent_bill_id = 0;
        $rc->ref_contract_id = 0;
        $rc->ref_renter_id = 0;
        $rc->payment_format = 0;
        $rc->payment_channel = $t['channel'];
        $rc->ref_bank_id = (int) $t['channel'] === 2 ? ($base['bank_id'] ?: 0) : 0;
        $rc->transfer_time = 0;
        $rc->payment_date = $t['date']->format('Y-m-d');
        $rc->amount = $t['amount'];
        $rc->ref_type_id = 0;
        $rc->evidence_of_money_transfer = '';
        $rc->ref_user_id = $base['user_id'];
        $rc->remark = trim($t['note'] . $this->tag);
        $this->stamp($rc, $at)->save();
        $number = $t['receipt_no'] ?: $this->systemReceiptNo(Receipt::receiptPrefix($rc), $t['date']);
        DB::table('receipts')->where('id', $rc->id)->update(['receipt_number' => $number]);
        $this->track('receipts', $rc);
        $this->receiptLine($rc, $label, $t['amount'], 0, null, $at);

        $ie = new IncomeExpenses;
        $ie->type = 1;
        $ie->label = $label;
        $ie->amount = $t['amount'];
        $ie->payment_channel = $t['channel'];
        $ie->time = substr($at, 11, 5);
        $ie->date = substr($at, 0, 10);
        $ie->ref_category_id = $cat_id;
        $ie->ref_room_id = $base['room']->id;
        $ie->name = $renter->fullName();
        $ie->address = $renter->fullThaiAddress();
        $ie->id_card_number = $renter->id_card_number;
        $ie->branch = 0;
        $ie->phone = $renter->phone;
        $ie->remark = trim($t['note'] . $this->tag) ?: 0;
        $ie->ref_user_id = $base['user_id'];
        $ie->ref_receipt_id = $rc->id;
        $ie->ref_branch_id = $base['branch_id'];
        $this->stamp($ie, $at)->save();
        $this->track('income_expenses', $ie);
    }

    private function newBill($base, $type, $month, $year, $invoice_no, $at, $contract_id, $initial = 0)
    {
        $bill = new RentBill;
        $bill->ref_occupancy_id = $base['occ']->id;
        $bill->initial_bill = $initial;
        $bill->ref_room_for_rent_id = $base['rfr']->id;
        $bill->month = $month;
        $bill->year = $year;
        $bill->electricity_unit = 0;
        $bill->electricity_amount = 0;
        $bill->water_unit = 0;
        $bill->water_amount = 0;
        $bill->total = 0;
        $bill->invoice_number = $invoice_no;
        $bill->ref_room_id = $base['room']->id;
        $bill->ref_contract_id = $contract_id;
        $bill->ref_status_id = $type === 1 ? 3 : 7;
        $bill->ref_type_id = $type;
        $bill->ref_user_id = $base['user_id'];
        $bill->remark = $type === 1 ? null : ltrim($this->tag);
        $this->stamp($bill, $at)->save();
        $this->track('rent_bills', $bill);
        return $bill;
    }

    private function billLine($bill, $title, $price, $discount, $item_id, $at, $fine = 0)
    {
        $pl = new PaymentList;
        $pl->title = $title;
        $pl->price = $price;
        $pl->ref_payment_id = $bill->id;
        $pl->document_type = 1;
        $pl->discount = $discount;
        $pl->fine = $fine;
        $pl->ref_room_rent_item_id = $item_id;
        $this->stamp($pl, $at)->save();
        $this->track('payment_lists', $pl);
        return $pl;
    }

    private function finishBill($bill, $channel)
    {
        $bill->load('payment_list');
        $bill->total = $bill->total_amount;
        if ($channel) $bill->payment_channel = $channel;
        $bill->save();
    }

    private function newReceipt($base, $bill, $contract_id, $type, $format, $channel, Carbon $date, $receipt_no, $note, $at, $initial, $on_time = 1)
    {
        $rc = new Receipt;
        $rc->ref_occupancy_id = $base['occ']->id;
        $rc->initial_bill = $initial;
        $rc->payment_on_time = $on_time;
        $rc->ref_room_id = $base['room']->id;
        $rc->ref_rent_bill_id = $bill->id;
        $rc->ref_contract_id = $contract_id;
        $rc->ref_renter_id = $base['renter']->id;
        $rc->payment_format = $format;
        $rc->payment_channel = $channel;
        $rc->ref_bank_id = (int) $channel === 2 ? $base['bank_id'] : null;
        $rc->payment_date = $date->format('Y-m-d');
        $rc->amount = 0;
        $rc->ref_type_id = $type;
        $rc->ref_status_id = 5;
        $rc->evidence_of_money_transfer = '';
        $rc->ref_user_id = $base['user_id'];
        $rc->remark = trim($note . $this->tag);
        $this->stamp($rc, $at)->save(); // creating hook ตั้งเลขรูปแบบระบบ (เดือนปัจจุบัน) → แทนด้านล่าง
        // เลขเดิมตามไฟล์ / ไม่มีเลขเดิม → เลขรูปแบบระบบของปีเดือนวันที่ชำระ
        $number = $receipt_no ?: $this->systemReceiptNo(Receipt::receiptPrefix($rc), $date);
        DB::table('receipts')->where('id', $rc->id)->update(['receipt_number' => $number]);
        $rc->receipt_number = $number;
        $rc->syncOriginal();
        $this->track('receipts', $rc);
        $this->lastAt = $at;
        $this->ctx = $base; // ใช้ตอนสร้าง income_expenses
        return $rc;
    }

    private $ctx;

    private function receiptLine($rc, $title, $price, $discount, $item_id, $at, $fine = 0)
    {
        $pl = new PaymentList;
        $pl->title = $title;
        $pl->price = $price;
        $pl->ref_payment_id = $rc->id;
        $pl->document_type = 2;
        $pl->discount = $discount;
        $pl->fine = $fine;
        $pl->ref_room_rent_item_id = $item_id;
        $this->stamp($pl, $at)->save();
        $this->track('payment_lists', $pl);
        return $pl;
    }

    private function finishReceipt($rc, $at, $label)
    {
        $rc->load('payment_list');
        $rc->amount = $rc->total_amount; // ยอดที่รับจริงของใบนี้
        $rc->save();

        $renter = $this->ctx['renter'];
        $ie = new IncomeExpenses;
        $ie->type = 1;
        $ie->label = $label;
        $ie->amount = 0;
        $ie->date = substr($at, 0, 10);
        $ie->ref_room_id = $this->ctx['room']->id;
        $ie->ref_category_id = 0; // hook ใน IncomeExpenses ตั้งหมวดระบบตามประเภทใบเสร็จ
        $ie->name = $renter->fullName();
        $ie->address = $renter->fullThaiAddress();
        $ie->id_card_number = $renter->id_card_number;
        $ie->branch = 0;
        $ie->phone = $renter->phone;
        $ie->remark = $this->tag !== '' ? ltrim($this->tag) : 0;
        $ie->ref_user_id = $this->ctx['user_id'];
        $ie->ref_receipt_id = $rc->id;
        $ie->ref_branch_id = $this->ctx['branch_id'];
        $this->stamp($ie, $at)->save();
        $this->track('income_expenses', $ie);
    }

    private function printSummary()
    {
        $this->line('');
        $this->info('แถวที่สร้าง:');
        foreach ($this->log['inserted'] as $t => $ids) {
            $this->line(sprintf('  + %-16s %3d  id %s', $t, count($ids), implode(',', $ids)));
        }
    }
}
