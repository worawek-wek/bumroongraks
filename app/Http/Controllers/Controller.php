<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Bus\DispatchesJobs;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Routing\Controller as BaseController;
use Illuminate\Support\Facades\DB;
use App\Models\Room;
use App\Models\RoomForRents;
use App\Models\IncomeExpenses;
use App\Models\RentBill;
use App\Models\Receipt;
use App\Models\Renter;
use App\Models\Contract;
use App\Models\PaymentList;
use Carbon\Carbon;

class Controller extends BaseController
{
    use AuthorizesRequests, DispatchesJobs, ValidatesRequests;

    // ทั้งโปรเจ็คไม่แบ่งหน้า: paginator หน้าเดียวที่ใหญ่พอใส่ทุกแถว (view ยังใช้ firstItem/total ได้, ปุ่มเลขหน้าไม่แสดงเมื่อมีหน้าเดียว)
    //   ใช้: ->paginate(self::NO_PAGINATE_LIMIT, ['*'], 'page', 1)
    const NO_PAGINATE_LIMIT = 1000000;

    // รายงานเงินประกัน: 1 = ห้องมีการแจ้งย้ายออก (notificates type 3 ยังไม่ปิดงาน approve 0/1) และผู้เช่าเจ้าของเงินประกันยังเป็นผู้เช่าปัจจุบันของห้อง
    //   ต้อง join rooms + contracts (left) ไว้แล้ว — ใช้ทั้ง select (move_out_notice) และ filter
    protected function depositNoticeSql(): string
    {
        return "(CASE WHEN EXISTS (SELECT 1 FROM notificates n WHERE n.ref_room_id = rooms.id AND n.type = 3 AND n.approve IN (0,1))"
             ." AND rooms.ref_occupancy_id = COALESCE(contracts.ref_occupancy_id, receipts.ref_occupancy_id) THEN 1 ELSE 0 END)";
    }
    // กรองสถานะรายงานเงินประกัน (จอ/PDF/Excel): renting = เช่าอยู่ (ไม่มีแจ้งย้ายออก), notice = แจ้งย้ายออก, moved = ย้ายออก
    protected function applyDepositStatusFilter($query, $status)
    {
        $query->addSelect(\DB::raw($this->depositNoticeSql().' as move_out_notice'));
        if ($status === 'moved') {
            $query->whereHas('deposit_move_out');
        } elseif ($status === 'renting' || $status === 'notice') {
            $query->whereDoesntHave('deposit_move_out')
                  ->whereRaw($this->depositNoticeSql().' = ?', [$status === 'notice' ? 1 : 0]);
        }
        return $query;
    }

    // ฟิลเตอร์รายงานย้ายเข้า (จอ/PDF/Excel ใช้ร่วมกัน): search = ชื่อห้อง (LIKE), month = YYYY-MM ของ check_in_date
    protected function applyMoveInFilter($query, $request)
    {
        $search = trim((string) $request->search);
        if ($search !== '') {
            $query->whereHas('room', function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%');
            });
        }
        if (!empty($request->month) && preg_match('/^(\d{4})-(\d{2})$/', $request->month, $m)) {
            $query->whereYear('check_in_date', $m[1])->whereMonth('check_in_date', $m[2]);
        }
        return $query;
    }

    // จัดลำดับแถวให้จัดกลุ่ม "ชั้น" แบบผังห้อง (room/table): ชั้นชื่อเดียวกันของทุกตึกรวมเป็นกลุ่มเดียว
    // เรียงชื่อชั้นแบบ natural (ชั้น 2 ก่อน ชั้น 10) → ตึก → ชื่อห้อง → ลำดับเดิมจาก query
    // ต้อง select fg_floor_name, fg_building_id มาด้วย ; ใช้คู่กับ partials.floor-group-header (key = trim(fg_floor_name))
    // รับได้ทั้ง paginator และ Collection (เช่นหน้ามิเตอร์ที่ใช้ ->get())
    protected function sortByFloorGroup($paginator, $roomField = 'room_name')
    {
        $isCollection = $paginator instanceof \Illuminate\Support\Collection;
        $i = 0;
        $items = ($isCollection ? $paginator : $paginator->getCollection())->map(function ($row) use (&$i) {
            $row->fg_order = $i++;
            return $row;
        });
        $sorted = $items->sort(function ($a, $b) use ($roomField) {
            return strnatcasecmp(trim((string) $a->fg_floor_name), trim((string) $b->fg_floor_name))
                ?: ((int) $a->fg_building_id <=> (int) $b->fg_building_id)
                ?: strnatcasecmp((string) $a->{$roomField}, (string) $b->{$roomField})
                ?: ($a->fg_order <=> $b->fg_order);
        })->values();
        if ($isCollection) {
            return $sorted;
        }
        $paginator->setCollection($sorted);
        return $paginator;
    }

    /* =====================================================================
     * ขอบเขต export Excel: เฉพาะสาขานี้ (ค่าเริ่มต้น) / ทั้งโครงการ (?scope=project)
     *   ปุ่ม Excel ทุกหน้าถามผู้ใช้ก่อน (inc_js: exportScope) เมื่อสาขาอยู่ในโครงการที่มี ≥2 สาขาที่ผู้ใช้มีสิทธิ์
     *   ทั้งโครงการ = เฉพาะสาขาในโครงการที่ผู้ใช้มีสิทธิ์ (user_has_branchs) ; หน้าจอปกติไม่ส่ง scope → สาขาเดียวเสมอ
     *   ใช้แทน session('branch_id') ใน query ของ export: ->whereIn('x.ref_branch_id', $this->exportBranchIds())
     * ===================================================================== */
    private $exportSiblingsCache = null;

    protected function exportSiblings()
    {
        if ($this->exportSiblingsCache === null) {
            $this->exportSiblingsCache = request('scope') === 'project'
                ? \App\Models\BranchProject::accessibleSiblings(session('branch_id'), \Illuminate\Support\Facades\Auth::id())
                : collect();
        }
        return $this->exportSiblingsCache;
    }

    // true = export ทั้งโครงการ (ต้องเพิ่มคอลัมน์ "สาขา")
    protected function exportIsProject(): bool
    {
        return $this->exportSiblings()->isNotEmpty();
    }

    // id สาขาที่ต้อง export
    protected function exportBranchIds(): array
    {
        return $this->exportIsProject()
            ? $this->exportSiblings()->pluck('id')->map(fn ($id) => (int) $id)->all()
            : [(int) session('branch_id')];
    }

    // ชื่อสาขาจาก id (ใช้เติมคอลัมน์ "สาขา")
    protected function exportBranchName($branchId): string
    {
        static $names = null;
        if ($names === null) {
            $names = \App\Models\Branch::pluck('name', 'id')->map(fn ($n) => trim((string) $n))->all();
        }
        return $names[$branchId] ?? '';
    }

    // หัวรายงาน/ชื่อไฟล์: ชื่อสาขา หรือ "โครงการ X (สาขา A, B)"
    protected function exportScopeName(): string
    {
        if ($this->exportIsProject()) {
            $branch = \App\Models\Branch::with('project')->find(session('branch_id'));
            $names = $this->exportSiblings()->pluck('name')->map(fn ($n) => trim((string) $n))->implode(', ');
            return 'โครงการ '.trim((string) optional(optional($branch)->project)->name).' ('.$names.')';
        }
        return trim((string) optional(\App\Models\Branch::find(session('branch_id')))->name);
    }

    /**
     * สลับสาขาใน session — อนุญาตเฉพาะสาขาที่ผู้ใช้สังกัด (user_has_branchs)
     * เดิมเปิด /dashboard/{id}, /room/set_branch/{id} ได้ทุกสาขา → เข้าสาขาคนอื่นได้
     */
    protected function switchBranch($branch_id)
    {
        $allowed = \App\Models\UserHasBranch::where('ref_user_id', \Illuminate\Support\Facades\Auth::id())
                        ->where('ref_branch_id', $branch_id)
                        ->exists();
        if (!$allowed) {
            abort(403, 'คุณไม่มีสิทธิ์เข้าถึงสาขานี้');
        }
        session(["branch_id" => $branch_id]);
    }

    /**
     * ข้อมูลหน้า Dashboard / วิเคราะห์รายรับค่าเช่ารายเดือน (ใช้ view dashboard/index ร่วมกัน)
     *   แถบสถิติด้านบน + การ์ดสรุปการชำระค่าเช่าของเดือนที่เลือก + กราฟย้อนหลัง 13 เดือน
     *   filter เดือน ?month=YYYY-MM — ค่าเริ่มต้น = เดือนปัจจุบัน, ห้ามเลือกเดือนในอนาคต
     */
    protected function rentSummaryData(\Illuminate\Http\Request $request)
    {
        $branch_id = session("branch_id");

        $target = Carbon::now()->startOfMonth();
        if ($request->filled('month') && preg_match('/^\d{4}-\d{2}$/', $request->month)) {
            try {
                $picked = Carbon::createFromFormat('Y-m-d', $request->month . '-01')->startOfMonth();
                if ($picked->lte($target)) {
                    $target = $picked;
                }
            } catch (\Exception $e) {
                // ค่าไม่ถูกต้อง → ใช้เดือนปัจจุบัน
            }
        }

        $trend = $this->rentIncomeTrend($branch_id, $target);
        $current = end($trend);

        // แถบสถิติใช้แค่ percent / all_booking_room / vacant_room — เดิมเรียก $this->summary() ทั้งก้อน
        // (โหลดใบเสร็จ/บิลทั้งสาขาหลายรอบ แถม total_amount ไม่ได้ eager load = N+1 ทุกใบเสร็จ)
        // → คิดเฉพาะค่าที่ใช้ ด้วย query เดียวกับใน summary() ผลลัพธ์เท่าเดิม
        $inBranch = function ($q) use ($branch_id) {
            $q->where('ref_branch_id', $branch_id);
        };
        $all_booking_rented = Room::whereHas('floor.building', $inBranch)->where('rooms.status', 2)->count();
        $all_room = Room::join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->where('buildings.ref_branch_id', $branch_id)->count();
        $summary = [
            'percent' => $all_room > 0 ? number_format((100/$all_room)*$all_booking_rented, 2) : 0, // อัตราเข้าพัก
            'all_booking_rented' => $all_booking_rented,
            'all_room' => $all_room,
            'all_booking_room' => Room::whereHas('floor.building', $inBranch)->where('rooms.status', 1)->count(), // ห้องจอง
            'vacant_room' => Room::whereHas('floor.building', $inBranch)->where('status', 0)->count(), // ห้องว่าง
        ];

        return [
            'summary' => $summary,
            'target_month' => $target,
            'rent_trend' => $trend,
            'rent_paid' => $current['paid'],
            'rent_overdue' => $current['overdue'],
            'rent_overdue_bill_count' => $this->overdueRentBillCount($branch_id, $target), // การ์ด "ค้างชำระ"
            'rent_net' => $current['net'],
            'rent_channels' => $this->rentPaidByChannel($branch_id, $target),
        ];
    }

    /**
     * จำนวนบิลค่าเช่าห้อง (type 1) ของเดือนที่กำหนดที่ยังค้างชำระ (ยอดบิล > ยอดใบเสร็จที่ไม่ยกเลิก)
     * ใช้กับการ์ด "ค้างชำระ" หน้า Dashboard — ค่าเริ่มต้น = เดือนปัจจุบัน
     */
    protected function overdueRentBillCount($branch_id, Carbon $month)
    {
        return RentBill::with(['payment_list', 'receipt.payment_list'])
            ->whereHas('room.floor.building', function ($q) use ($branch_id) {
                $q->where('ref_branch_id', $branch_id);
            })
            ->where('ref_type_id', 1)
            ->whereIn('ref_status_id', [2, 4, 5, 7])
            ->where('year', $month->year)
            ->where('month', $month->month)
            ->get()
            ->filter(function ($b) {
                $paid = $b->receipt->where('ref_type_id', 1)->where('ref_status_id', '!=', 0)->sum('total_amount');
                return round((float) $b->total_amount - (float) $paid, 2) > 0;
            })
            ->count();
    }

    /**
     * รายรับค่าเช่ารายเดือนย้อนหลัง 12 เดือน + เดือนที่เลือก (13 จุด)
     *   paid    = ยอดใบเสร็จค่าเช่า (type 1, ไม่ยกเลิก) ตาม "วันที่ชำระเงิน" ในเดือนนั้น
     *   overdue = ยอดบิลค่าเช่าเดือนนั้น − ยอดที่ชำระแล้วของบิลเดือนนั้น (ไม่ติดลบ)
     *   net     = paid + overdue  (= "รวมสุทธิ" ของการ์ดสรุปเดือนปัจจุบัน)
     */
    protected function rentIncomeTrend($branch_id, ?Carbon $endMonth = null)
    {
        $end = ($endMonth ? $endMonth->copy() : Carbon::now())->startOfMonth();
        $start = $end->copy()->subMonths(12);

        $branchScope = function ($q) use ($branch_id) {
            $q->where('ref_branch_id', $branch_id);
        };

        // ยอดชำระตามวันที่ชำระเงิน
        $paidByMonth = Receipt::with('payment_list')
            ->whereHas('room.floor.building', $branchScope)
            ->where('ref_type_id', 1)
            ->where('ref_status_id', '!=', 0)
            ->whereBetween('payment_date', [$start->toDateString(), $end->copy()->endOfMonth()->toDateString()])
            ->get()
            ->groupBy(function ($r) {
                return date('Y-n', strtotime($r->payment_date));
            })
            ->map(function ($g) {
                return $g->sum('total_amount');
            });

        // ยอดบิลค่าเช่าแต่ละเดือน + ยอดที่ชำระแล้วของบิลนั้น
        $bills = RentBill::with(['payment_list', 'receipt.payment_list'])
            ->whereHas('room.floor.building', $branchScope)
            ->where('ref_type_id', 1)
            ->whereIn('ref_status_id', [2, 4, 5, 7])
            ->whereRaw('(year * 100 + month) BETWEEN ? AND ?', [
                $start->year * 100 + $start->month,
                $end->year * 100 + $end->month,
            ])
            ->get()
            ->groupBy(function ($b) {
                return (int) $b->year . '-' . (int) $b->month;
            });

        $months = [];
        for ($m = $start->copy(); $m->lte($end); $m->addMonth()) {
            $key = $m->year . '-' . $m->month;
            $paid = (float) $paidByMonth->get($key, 0);

            $overdue = 0;
            if ($bills->has($key)) {
                $billed = $bills[$key]->sum('total_amount');
                $paidForBills = $bills[$key]->sum(function ($b) {
                    return $b->receipt->where('ref_type_id', 1)->sum('total_amount');
                });
                $overdue = max(0, $billed - $paidForBills);
            }

            $months[] = [
                'label' => $m->format('m/Y'),
                'paid' => round($paid, 2),
                'overdue' => round($overdue, 2),
                'net' => round($paid + $overdue, 2),
            ];
        }

        return $months;
    }

    /**
     * ยอดชำระค่าเช่าของเดือนที่กำหนด แยกตามช่องทางการชำระ (ตามวันที่ชำระเงิน)
     * ช่องทาง: 1 เงินสด, 2 โอนเงิน, 3 บัตรเครดิต, 4-6 Agoda/Expedia/Airbnb, 7 หักจากเงินประกัน
     */
    protected function rentPaidByChannel($branch_id, Carbon $month)
    {
        $byChannel = Receipt::with('payment_list')
            ->whereHas('room.floor.building', function ($q) use ($branch_id) {
                $q->where('ref_branch_id', $branch_id);
            })
            ->where('ref_type_id', 1)
            ->where('ref_status_id', '!=', 0)
            ->whereYear('payment_date', $month->year)
            ->whereMonth('payment_date', $month->month)
            ->get()
            ->groupBy(function ($r) {
                return (int) $r->payment_channel;
            })
            ->map(function ($g) {
                return $g->sum('total_amount');
            });

        $channels = [
            ['label' => 'ชำระด้วยเงินสด', 'color' => '#28c76f', 'amount' => $byChannel->get(1, 0)],
            ['label' => 'ชำระผ่านการโอนเงิน', 'color' => '#1e88ff', 'amount' => $byChannel->get(2, 0)],
            ['label' => 'ชำระผ่านบัตรเครดิต/เดบิต', 'color' => '#f5c000', 'amount' => $byChannel->get(3, 0)],
            ['label' => 'หักจากเงินประกัน', 'color' => '#ff8a00', 'amount' => $byChannel->get(7, 0)],
        ];

        // ช่องทางอื่น (Agoda/Expedia/Airbnb หรือค่าที่ไม่รู้จัก) — แสดงเฉพาะเมื่อมียอด
        $other = $byChannel->except([1, 2, 3, 7])->sum();
        if ($other > 0) {
            $channels[] = ['label' => 'ช่องทางอื่น ๆ', 'color' => '#8e8e99', 'amount' => $other];
        }

        return $channels;
    }

    public function get_summary_menu(){

        if(!@$branch_id){
            $branch_id = session("branch_id");
        }
        $overdue_bill = RentBill::whereHas('room.floor.building', function ($query) use ($branch_id) {
                                            $query->where('ref_branch_id', $branch_id);
                                        })
                                        ->where('ref_type_id', 1)
                                        ->whereNotIn('ref_status_id', [3, 5])
                                        ->get()->count();

        $booking_room = Room::whereHas('floor.building', function ($query) use ($branch_id) {
                                            $query->where('ref_branch_id', $branch_id);
                                        })
                                        ->where('status', 1)
                                        ->get()->count();

        $data['overdue_bill'] = $overdue_bill;
        $data['booking_room'] = $booking_room;

        return $data;
    }

    // ห้องที่ค้างชำระค่าเช่า + ยอดค้างของแต่ละห้อง (ใช้ร่วมกันที่ ตาราง/Excel/PDF หน้า ค้างชำระ
    // และการ์ดสรุปใน summary() เพื่อให้ทุกจุดได้ตัวเลขชุดเดียวกัน)
    // ยอดค้าง = รวม(ยอดบิล - ยอดที่ชำระแล้ว) ของทุกบิลค่าเช่าในห้องนั้น เหลือเป็นบวกจึงถือว่าค้าง
    public function overdue_rooms($branch_id = null, $search = null)
    {
        if(!$branch_id){
            $branch_id = session("branch_id");
        }

        $rooms = Room::with([
                        // eager load payment_list ด้วย ไม่งั้น accessor total_amount จะยิง query ต่อบิล/ต่อใบเสร็จ (N+1)
                        'rent_bill' => function ($q) {
                            $q->whereIn('ref_status_id', [2, 4, 5, 7])
                              ->where('ref_type_id', 1)
                              ->with(['payment_list', 'receipt.payment_list', 'occupancy']);
                        },
                        'room_for_rent.renter',
                    ])
                    ->whereHas('floor.building', function ($q) use ($branch_id) {
                        $q->where('ref_branch_id', $branch_id);
                    })
                    ->get() // ต้อง get ก่อน เพราะใช้ accessor
                    ->map(function ($room) {

                        $totalBill = 0;
                        $totalOverdue = 0;

                        foreach ($room->rent_bill as $bill) {
                            // บิลที่ขึ้น "ชำระแล้ว/ชำระโดยพนักงาน" (5/2) ของการเข้าพักที่ยกเลิก(3)/ย้ายออก(4) ไปแล้ว ไม่นับเป็นค้างชำระ
                            //   (เช่น ใบเสร็จถูกยกเลิกหลังย้ายออก บิลจึงค้างสถานะชำระแล้วแต่ไม่มีใบเสร็จ → เดิมโผล่เป็นค้างชำระทั้งที่ห้องว่าง)
                            //   หนี้จริงของคนที่ย้ายออกแล้ว (บิลสถานะ 7 ค้างชำระ / 4 หนี้สูญ) ยังนับเหมือนเดิม
                            if (in_array((int) $bill->ref_status_id, [2, 5], true)
                                && $bill->occupancy && in_array((int) $bill->occupancy->status, [3, 4], true)) {
                                continue;
                            }
                            $billTotal = $bill->total_amount ?? 0;
                            $receiptTotal = $bill->receipt?->sum('total_amount') ?? 0;

                            // จำนวนเงินรวม นับเฉพาะบิลที่สถานะ "ค้างชำระ" (ref_status_id = 7)
                            // บิลที่ชำระครบแล้ว (5) / รอยืนยัน (2) / หนี้สูญ (4) ไม่นับเข้ายอดนี้
                            if ($bill->ref_status_id == 7) {
                                $totalBill += $billTotal;
                            }

                            $totalOverdue += ($billTotal - $receiptTotal);
                        }

                        $room->total_bill = $totalBill;         // จำนวนเงินรวม = ยอดบิลที่สถานะค้างชำระ (ก่อนหักที่ชำระบางส่วน)
                        $room->total_overdue = $totalOverdue;   // ค้างชำระ = ยอดบิล - ยอดที่ชำระแล้ว

                        return $room;
                    })
                    ->filter(function ($room) {
                        return $room->total_overdue > 0;
                    });

        $search = trim((string) $search);
        if ($search !== '') {
            $rooms = $rooms->filter(function ($room) use ($search) {
                $renter_name = optional(optional($room->room_for_rent)->renter)->fullName() ?? '';

                return mb_stripos((string) $room->name, $search) !== false
                    || ($renter_name !== '' && mb_stripos($renter_name, $search) !== false);
            });
        }

        return $rooms->values(); // รี index ใหม่
    }

    public function summary($branch_id, $month = null, $year = null)
    {
        if(!$branch_id){
            $branch_id = session("branch_id");
        }
        $lastMonth = Carbon::now();
        // $lastMonth = Carbon::now()->subMonth();

// ------------------------------------------------------------------------------------- //
        // ใบเสร็จทั้งสาขา — ดึงครั้งเดียว + eager load รายการ แล้วคิด 3 ยอดจากชุดเดียวกัน
        // (เดิมดึงใบเสร็จทั้งสาขา 3 รอบ และยิง query รายการทีละใบ (N+1) → หน้าผังห้อง/รายงาน/dashboard ช้า)
        $branch_receipts = Receipt::with(['payment_list', 'payment_list_fine', 'payment_list_not_fine'])
                                        ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                                            $query->where('ref_branch_id', $branch_id);
                                        })
                                        ->get();

        // ยอดชำระเงินทั้งหมด
        $all_receipt = $branch_receipts->sum(function ($receipt) {
                                            return $receipt->total_amount; // <-- ใช้ accessor ได้ที่นี่
                                        });

// ------------------------------------------------------------------------------------- //
        // ยอดชำระเงิน ค่าปรับ ทั้งหมด
        $all_receipt_fine = $branch_receipts->sum(function ($receipt) {
                                            return $receipt->total_fine_amount; // <-- ใช้ accessor ได้ที่นี่
                                        });

// ------------------------------------------------------------------------------------- //
        // ยอดชำระเงิน ทั้งหมด ไม่รวม ค่าปรับ
        $all_receipt_not_fine = $branch_receipts->sum(function ($receipt) {
                                            return $receipt->total_not_fine_amount; // <-- ใช้ accessor ได้ที่นี่
                                        });
        unset($branch_receipts);
        
// ------------------------------------------------------------------------------------- //
        // รายรับค่าเช่า (ใบเสร็จ ref_type_id = 1) แยกตามการจ่าย: 1 = ตรงเวลา, 2 = ล่าช้าแบบนัด, 3 = ล่าช้าไม่ได้นัด (null = ทุกแบบ)
        //   ระบุเดือน → นับตาม "วันที่ชำระเงิน" (receipts.payment_date) ไม่ใช่เดือนของบิล
        //   (ของเดิมกรองด้วย invoice.month/year — จ่ายบิลเดือนก่อนในเดือนนี้จะไปโผล่เป็นรายรับเดือนก่อน)
        //   ไม่นับใบเสร็จที่ยกเลิกแล้ว (ref_status_id = 0)
        $sum_rent_receipts = function ($payment_on_time, $month, $year) use ($branch_id) {
            $query = Receipt::with('payment_list')
                            ->whereHas('room.floor.building', function ($q) use ($branch_id) {
                                $q->where('ref_branch_id', $branch_id);
                            })
                            ->where('ref_type_id', 1)
                            ->where('ref_status_id', '!=', 0);
            if($payment_on_time){
                $query->where('payment_on_time', $payment_on_time);
            }
            if($month){
                $query->whereYear('payment_date', $year)->whereMonth('payment_date', $month);
            }
            return $query->get()->sum(function ($receipt) {
                return $receipt->total_amount;
            });
        };
        $all_receipt_on_time = $sum_rent_receipts(1, $month, $year); // จ่ายตรงเวลา
        $all_receipt_late_with_appointment = $sum_rent_receipts(2, $month, $year); // จ่ายล่าช้าแบบนัด
        $all_receipt_late = $sum_rent_receipts(3, $month, $year); // จ่ายล่าช้าแบบไม่ได้นัดเวลา

// ------------------------------------------------------------------------------------- //
        // ยอดเรียกเก็บเงิน ทั้งหมด
        $all_invoice = RentBill::with('payment_list') // eager load กัน N+1 (เดิมยิง query ทีละบิล)
                                        ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                                            $query->where('ref_branch_id', $branch_id);
                                        })
                                        ->whereIn('ref_status_id', [2,4,5,7])
                                        ->get()
                                        ->sum(function ($invoice) {
                                            return $invoice->total_amount; // <-- ใช้ accessor ได้ที่นี่
                                        });

// ------------------------------------------------------------------------------------- //

        $total_confirm_by_employee = Receipt::with('payment_list')
                                        ->where('ref_status_id', 5)
                                        ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                                            $query->where('ref_branch_id', $branch_id);
                                        })
                                        ->get()
                                        // ->filter(function ($bill) {
                                        //     return $bill->total_amount;
                                        // })
                                        ->sum('total_amount');

// ------------------------------------------------------------------------------------- //
        // รายรับค่าเช่าเดือนนี้ — ตามวันที่ชำระเงิน (ยอด "รวม" ของการ์ดวิเคราะห์รายรับค่าเช่ารายเดือน)
        $all_receipt_last_month = $sum_rent_receipts(null, $lastMonth->month, $lastMonth->year);

        // ยอดที่ชำระแล้วของ "บิลเดือนนี้" (ไม่สนว่าจ่ายเมื่อไร) — ใช้คิดยอดค้างชำระของบิลเดือนนี้เท่านั้น
        // ต้องแยกจากยอดด้านบน ไม่งั้นการจ่ายบิลเดือนก่อนในเดือนนี้จะไปหักยอดค้างของบิลเดือนนี้
        $paid_this_month_bills = Receipt::with('payment_list')
                                        ->whereHas('invoice', function ($q) use ($lastMonth) {
                                            $q->where('year', $lastMonth->year)
                                                ->where('month', $lastMonth->month);
                                        })
                                        ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                                            $query->where('ref_branch_id', $branch_id);
                                        })
                                        ->where('ref_type_id', 1)
                                        ->where('ref_status_id', '!=', 0)
                                        ->get()
                                        ->sum(function ($receipt) {
                                            return $receipt->total_amount; // <-- ใช้ accessor ได้ที่นี่
                                        });

// ------------------------------------------------------------------------------------- //
        $confirm_by_ceo = Receipt::with('payment_list')->where('ref_status_id', 5)->whereIn('ref_type_id', [1,2,3])
                                        ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                                            $query->where('ref_branch_id', $branch_id);
                                        })
                                        ->get()
                                        ->sum('total_amount');
// ------------------------------------------------------------------------------------- //
        $confirm_by_ceo_this_month = RentBill::with('payment_list')->where('month', explode('-', date('m-Y'))[0])           //
                                                ->where('year', explode('-', date('m-Y'))[1])->where('ref_status_id', 5)      //
                                                ->get()->sum('total_amount');
// ------------------------------------------------------------------------------------- //
        $all_rent_bill_last_month = RentBill::with('payment_list')->where('month', explode('-', date('m-Y'))[0])            //
                                                ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                                                    $query->where('ref_branch_id', $branch_id);
                                                })
                                                ->whereIn('ref_status_id', [2,4,5,7])
                                                ->where('year', explode('-', date('m-Y'))[1])       //
                                                ->where('ref_type_id', 1)->get()->sum('total_amount');

// ------------------------------------------------------------------------------------- // เงินสดคอนเฟิร์มแล้ว
        $cash = Receipt::with('payment_list')
                        ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                            $query->where('ref_branch_id', $branch_id);
                        })
                        ->where('ref_type_id', 1)
                        ->where('payment_channel', 1)
                        ->whereHas('invoice', function ($query) use ($month, $year) {
                                $query->where('ref_status_id', 5);
                            });
        if($month){
            $cash = $cash->whereHas('invoice', function ($query) use ($month, $year) {
                                $query->where('month', $month)
                                    ->where('year', $year);
                            });
        }
        $cash = $cash->get()
                        ->sum(function ($receipt) {
                            return $receipt->total_amount; // <-- ใช้ accessor ได้ที่นี่
                        });
// ------------------------------------------------------------------------------------- // เงินสดรอคอนเฟิร์ม
        $cash_wait_for_confirm = Receipt::with('payment_list')
                                        ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                                            $query->where('ref_branch_id', $branch_id);
                                        })
                                        ->where('payment_channel', 1)
                                        ->where('ref_status_id', 5);
        if($month){
            // $cash_wait_for_confirm = $cash_wait_for_confirm->where('month', $month)
            //                                                 ->where('year', $year);
        }
        $cash_wait_for_confirm = $cash_wait_for_confirm->get()
                                                        ->filter(function ($bill) {
                                                            return $bill->total_amount;
                                                        })
                                                        ->sum('total_amount');
// ------------------------------------------------------------------------------------- // เงินสดรอคอนเฟิร์ม
        $transfer_wait_for_confirm = Receipt::with('payment_list')
                                        ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                                            $query->where('ref_branch_id', $branch_id);
                                        })
                                        ->where('payment_channel', 2)
                                        ->where('ref_status_id', 5);
        if($month){
            // $transfer_wait_for_confirm = $transfer_wait_for_confirm->where('month', $month)
            //                                                 ->where('year', $year);
        }
        $transfer_wait_for_confirm = $transfer_wait_for_confirm->get()
                                                        ->filter(function ($bill) {
                                                            return $bill->total_amount;
                                                        })
                                                        ->sum('total_amount');
        // dd($cash_wait_for_confirm);
// -------------------------------------------------------------------------------------
        // eager load ใบเสร็จ+รายการ ที่ accessor total_not_discount_amount / total_paid_transfer ใช้ (เดิม N+1)
        $transfer = RentBill::with(['payment_list', 'receipt.payment_list', 'receipt_pay_transfer.payment_list'])
                                        ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                                            $query->where('ref_branch_id', $branch_id);
                                        })
                                        ->where('ref_type_id', 1)
                                        // ->where('payment_channel', 1)
                                        ->where('ref_status_id', 5);
        if($month){
            $transfer = $transfer->where('month', $month)
                                    ->where('year', $year);
        }
        $transfer = $transfer->get()
                            ->filter(function ($bill) {
                                return $bill->total_not_discount_amount >= $bill->total_amount;
                            })
                            ->sum('total_paid_transfer');


        $all_renter = Renter::join('room_for_rents', 'renters.id', '=', 'room_for_rents.ref_renter_id')
                            ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                            ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->distinct('renters.id')
                            ->where('buildings.ref_branch_id', $branch_id)
                            ->count();

        $all_renter_for_room = Contract::join('rooms', 'contracts.ref_room_id', '=', 'rooms.id')
                            ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->distinct('rooms.id')
                            ->where('buildings.ref_branch_id', $branch_id)
                            ->count();

        // $all_booking_room = RoomForRents::join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
        //                                 ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
        //                                 ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
        //                                 ->where('rooms.status', 1)
        //                                 ->where('buildings.ref_branch_id', $branch_id)
        //                                 ->distinct('rooms.id')
        //                                 ->count();
        
        $all_booking_rented = Room::whereHas('floor.building', function ($query) use ($branch_id) {
                                        $query->where('ref_branch_id', $branch_id);
                                    })
                                    ->where('rooms.status', 2)->count();

                                    
        $all_booking_room = Room::whereHas('floor.building', function ($query) use ($branch_id) {
                                        $query->where('ref_branch_id', $branch_id);
                                    })
                                    ->where('rooms.status', 1)->count();


        $all_room = Room::join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                            ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                            ->where('buildings.ref_branch_id', $branch_id)->count();

        $vacant_room = Room::whereHas('floor.building', function ($query) use ($branch_id) {
                                $query->where('ref_branch_id', $branch_id);
                            })
                            ->where('status', 0)->count();
// บิลค่าเช่าทั้งหมด
        $all_overdue = RentBill::join('room_for_rents', 'rent_bills.ref_room_for_rent_id', '=', 'room_for_rents.id')
                                ->join('rooms', 'room_for_rents.ref_room_id', '=', 'rooms.id')
                                ->join('floors', 'rooms.ref_floor_id', '=', 'floors.id')
                                ->join('buildings', 'floors.ref_building_id', '=', 'buildings.id')
                                ->where('buildings.ref_branch_id', $branch_id)
                                ->whereIn('rent_bills.ref_status_id', [2, 5, 7])
                                ->distinct()
                                ->count('rooms.id'); // ✅ ใช้ count กับคอลัมน์ตรง ๆ
// ยอดบิลค่าเช่าห้องทั้งหมด เดือน ล่าสุด
        $all_rent_bill_invoice_last_month = RentBill::with('payment_list') // eager load กัน N+1
                                            ->whereHas('room.floor.building', function ($query) use ($branch_id) {
                                                $query->where('ref_branch_id', $branch_id);
                                            })
                                            ->where('year', $lastMonth->year)
                                            ->where('month', $lastMonth->month)
                                            ->whereIn('ref_status_id', [2, 4, 5, 7])
                                            ->where('ref_type_id', 1)
                                            ->get()
                                            ->sum(function ($invoice) {
                                                return $invoice->total_amount; // <-- ใช้ accessor ได้ที่นี่
                                            });
                                            
        $overdueData_1 = $all_rent_bill_invoice_last_month-$paid_this_month_bills;

        // การ์ด "ห้องที่ค้างชำระ" + "รวมยอดค้างชำระทั้งหมด" ต้องได้ตัวเลขชุดเดียวกับตารางหน้า ค้างชำระ
        // จึงคิดจาก overdue_rooms() ตัวเดียวกัน
        // (ของเดิม: overdueTotalAmount = ยอดบิลค้าง - ยอดใบเสร็จ "ทั้งสาขา" ซึ่งรวมใบเสร็จของบิลที่ไม่ได้นับ
        //  และรวมใบเสร็จที่ยกเลิกแล้วด้วย ทำให้ยอดเพี้ยน/ติดลบ)
        $overdue_rooms = $this->overdue_rooms($branch_id);

        // นับจำนวนห้องไม่ซ้ำ
        $overdueRoomCount = $overdue_rooms->count();

        // รวมยอดค้างชำระทั้งหมด
        $overdueTotalAmount = $overdue_rooms->sum('total_overdue');
// บิลค่าเช่าค้างชำระทั้งหมด               

        $data['percent'] = 0; // อัตราเข้าพัก
        if ($all_room > 0) {
            $data['percent'] = number_format((100/$all_room)*$all_booking_rented, 2); // อัตราเข้าพัก
        }
        
        $data['all_receipt'] = number_format($all_receipt); // ยอดชำระเงินทั้งหมด
        $data['all_receipt_fine'] = number_format($all_receipt_fine); // ยอดชำระเงิน ค่าปรับ ทั้งหมด
        $data['all_receipt_not_fine'] = number_format($all_receipt_not_fine); // ยอดชำระเงิน ทั้งหมด ไม่รวม ค่าปรับ
        $data['all_invoice'] = number_format($all_invoice); // ยอดเรียกเก็บเงินทั้งหมด
        $data['outstanding_balance'] = number_format($all_invoice - $all_receipt_not_fine); // ยอดค้างชำระทั้งหมด
        $data['all_receipt_last_month'] = $all_receipt_last_month;
        $data['confirm_by_employee'] = number_format($total_confirm_by_employee).' บาท'; // ชำระเงินโดยพนักงาน
        $data['confirm_by_ceo'] = number_format($confirm_by_ceo).' บาท'; // ชำระเงินโดยผู้บริหาร
        $data['confirm_by_ceo_this_month'] = number_format($confirm_by_ceo_this_month); // ชำระเงินโดยผู้บริหาร
        $data['all_rent_bill_last_month'] = $all_rent_bill_last_month; // ชำระเงินโดยผู้บริหาร
        $data['overdue_this_month'] = $overdueData_1; // ชำระเงินโดยผู้บริหาร
        $data['confirm_by_employee_confirm_by_ceo'] = number_format($total_confirm_by_employee + $confirm_by_ceo).' บาท'; // ชำระเงินหลังคอนเฟิร์ม
        $data['transfer'] = $transfer; // เงินโอน
        $data['transfer_wait_for_confirm'] = $transfer_wait_for_confirm; // เงินโอน
        $data['cash'] = $cash; // เงินสด
        $data['cash_wait_for_confirm'] = $cash_wait_for_confirm; // เงินสด

        $data['all_renter_for_room'] = $all_renter_for_room; // จำนวนห้องที่เคยมีสัญญาเช่า (รวมสัญญาที่จบแล้ว)
        $data['all_booking_rented'] = $all_booking_rented; // ห้องมีผู้พักอาศัย (rooms.status = 2)
        $data['all_room'] = $all_room; // ห้องทั้งหมด
        $data['all_renter'] = $all_renter; // ผู้เช่า
        $data['all_booking_room'] = $all_booking_room; // ห้องจอง
        $data['all_overdue'] = $all_overdue; // ห้องค้างชำระ
        $data['overdueRoomCount'] = $overdueRoomCount; // จำนวนห้องค้างชำระ
        $data['overdueTotalAmount'] = $overdueTotalAmount; // รวมยอดค้างชำระทั้งหมด
        $data['vacant_room'] = $vacant_room; // ห้องว่าง
        $data['all_receipt_on_time'] = $all_receipt_on_time; // ห้องว่าง
        $data['all_receipt_late_with_appointment'] = $all_receipt_late_with_appointment; // ห้องว่าง
        $data['all_receipt_late'] = $all_receipt_late; // ห้องว่าง
        return $data;
    }
    
    public function summary_calculate()
    {
        // ใบเสร็จที่ถูกยกเลิก (ref_status_id = 0) ต้องไม่ถูกนับเป็นยอดรายรับ/รายจ่าย
        // whereDoesntHave = แถวที่ไม่มีใบเสร็จเลย (ข้อมูลเก่า) ยังถูกนับเหมือนเดิม
        $not_cancelled = function ($query) {
            $query->whereDoesntHave('receipt', function ($q) {
                $q->where('ref_status_id', 0);
            });
        };

        $income = IncomeExpenses::with('receipt_payment_list')->where('ref_branch_id', session("branch_id"))->where('type', 1)
                                    ->where($not_cancelled)
                                    ->get()
                                    ->sum(function ($item) {
                                        return $item->getTotalFromPaymentList();
                                    });
        $income_2 = PaymentList::whereHas('receipt.room.floor.building', function ($query) {
                                    $query->where('ref_branch_id', session("branch_id"));
                                })
                                // ->whereHas('receipt', function ($query) {
                                //     $query->where('ref_type_id', 2);
                                // })
                                // ->where('discount', 0)->sum('price')-PaymentList::whereHas('receipt.room.floor.building', function ($query) {
                                //     $query->where('ref_branch_id', session("branch_id"));
                                // })
                                // ->whereHas('receipt', function ($query) {
                                //     $query->where('ref_type_id', 2);
                                // })
                                ->where('discount', 0)->sum('price');
                                
        $income_3 = PaymentList::whereHas('receipt.room.floor.building', function ($query) {
                                    $query->where('ref_branch_id', session("branch_id"));
                                })
                                ->whereHas('receipt', function ($query) {
                                    $query->where('ref_type_id', 2);
                                })
                                ->where('discount', 1)->sum('price');
        
        $expenses = IncomeExpenses::where('type', 2)->where('ref_branch_id', session("branch_id"))
                                    ->where($not_cancelled)
                                    ->sum('amount');

        $data['income'] = $income;
        $data['income_3'] = $income_3;
        $data['expenses'] = $expenses;
        $data['total'] = $income-$expenses;
        return $data;
    }

    // เช็คบัญชีดำจากเลขบัตรประชาชน/Passport (ใช้ร่วมกันทุกจุดที่ จอง/เข้าพัก)
    // - เลขบัตรว่าง = ข้ามการเช็ค ไม่งั้นจะไปแมตช์ผู้เช่าคนอื่นที่เลขบัตรว่างเหมือนกัน แล้วบล็อกทุกคน
    // - ชื่อสาขาอาจไม่มี (ผู้เช่าที่ถูกขึ้นบัญชีดำจากเมนูตั้งค่า โดยยังไม่เคยมีห้อง) จึงต้อง null-safe
    // - ข้อความถูกเอาไปแสดงเป็น HTML ใน Swal จึง escape ข้อมูลที่ผู้ใช้กรอกก่อน
    //   (จุดที่เรียกครอบด้วย <div style="color:red;font-size:20px"> อยู่ จึงต้องกำหนดสี/ขนาดตัวอักษรเองทุกชิ้น)
    // คืนข้อความแจ้งเตือนถ้าติดบัญชีดำ / คืน null ถ้าผ่าน
    protected function blacklist_message($id_card_number, $action = 'เข้าพัก')
    {
        $id_card_number = trim((string) $id_card_number);
        if ($id_card_number === '') {
            return null;
        }

        $renter_blacklist = Renter::where('id_card_number', $id_card_number)->where('blacklist_status', 1)->first();
        if (!$renter_blacklist) {
            return null;
        }

        $branch_name = optional(optional($renter_blacklist->room_for_rent)->branch)->name;
        $full_name = trim((string) $renter_blacklist->fullName());
        $reason = trim((string) $renter_blacklist->blacklist_detail);
        $blacklist_date = $renter_blacklist->blacklist_date
                            ? date('d/m/Y', strtotime($renter_blacklist->blacklist_date))
                            : null;

        // รายการข้อมูลผู้เช่า — เว้นแถวที่ไม่มีข้อมูล
        $rows = [];
        if ($full_name !== '') {
            $rows[] = ['ti-user', 'ชื่อผู้เช่า', $full_name];
        }
        $rows[] = ['ti-id', 'เลขบัตร/Passport', $id_card_number];
        if ($branch_name) {
            $rows[] = ['ti-building-community', 'สาขา', $branch_name];
        }
        if ($blacklist_date) {
            $rows[] = ['ti-calendar-event', 'วันที่ขึ้นบัญชีดำ', $blacklist_date];
        }

        $rows_html = '';
        foreach ($rows as $index => $row) {
            $border = $index === count($rows) - 1 ? '' : 'border-bottom:1px solid #f1eaea;';
            $rows_html .= '<div style="display:flex;align-items:center;gap:10px;padding:9px 12px;'.$border.'">'
                            .'<i class="ti '.$row[0].'" style="font-size:18px;color:#e05252;line-height:1;"></i>'
                            .'<div style="min-width:118px;font-size:13px;color:#8a8d93;font-weight:400;">'.e($row[1]).'</div>'
                            .'<div style="flex:1;font-size:15px;color:#3a3541;font-weight:600;word-break:break-word;">'.e($row[2]).'</div>'
                        .'</div>';
        }

        $reason_html = '<div style="margin-top:12px;padding:10px 12px;background:#fff5f5;border:1px solid #f5cfcf;'
                        .'border-left:4px solid #e05252;border-radius:8px;">'
                        .'<div style="font-size:13px;color:#b94a4a;font-weight:600;margin-bottom:2px;">'
                            .'<i class="ti ti-alert-triangle" style="font-size:15px;vertical-align:-2px;"></i> เหตุผลที่ขึ้นบัญชีดำ'
                        .'</div>'
                        .'<div style="font-size:15px;color:#3a3541;word-break:break-word;">'.($reason !== '' ? e($reason) : 'ไม่ได้ระบุเหตุผล').'</div>'
                    .'</div>';

        return '<div style="text-align:left;font-size:15px;line-height:1.6;color:#4b4b57;">'
                    .'<div style="text-align:center;margin-bottom:14px;">'
                        .'<div style="font-size:20px;font-weight:700;color:#d63030;">ไม่สามารถ'.e($action).'ได้</div>'
                        .'<div style="font-size:14px;color:#8a8d93;">บุคคลนี้ถูกขึ้นบัญชีดำ จึงไม่สามารถทำรายการต่อได้</div>'
                    .'</div>'
                    .'<div style="border:1px solid #f1eaea;border-radius:10px;background:#fff;overflow:hidden;">'.$rows_html.'</div>'
                    .$reason_html
                .'</div>';
    }
}
