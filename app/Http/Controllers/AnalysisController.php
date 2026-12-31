<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\LeaveController;
use App\Models\RentBill;
use App\Models\Room;
use App\Models\Meter;
use App\Models\User;
use App\Models\Electricity;
use App\Models\Water;
use App\Models\PaymentList;
use App\Models\Receipt;
use App\Models\IncomeExpenses;
use App\Models\Position;
use App\Models\Branch;
use App\Models\Floor;
use App\Models\Contract;
use App\Models\Leave;
use App\Models\UserLeave;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

DB::beginTransaction();

class AnalysisController extends Controller
{
    
    protected $LeaveController;

    public function __construct(LeaveController $LeaveController)
    {
        $this->LeaveController = $LeaveController;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function monthly_rent(Request $request)
    {
        // if(!is_null($id)){
        //     session(["branch_id" => $id]);
        //     return redirect('dashboard');
        // }

        // หน้าตา/ข้อมูลเหมือน Dashboard ทุกอย่าง (view เดียวกัน) — filter เดือนจะพากลับมาที่ URL ของหน้านี้
        $data = $this->rentSummaryData($request);
        $data['page_url'] = 'analysis/monthly-rent';

        return view('dashboard/index', $data);
    }
    public function income_expense(Request $request)
    {
        // ตัวเลือกเดือนของ dropdown ทุกการ์ด: เดือนปัจจุบันย้อนหลัง 24 เดือน (value = YYYY-MM)
        $thaiMonths = [1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
                       'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
        $options = [];
        $cursor = Carbon::now()->startOfMonth();
        for ($i = 0; $i < 24; $i++) {
            $label = $i === 0 ? 'เดือนปัจจุบัน' : ($i === 1 ? 'เดือนที่แล้ว' : $thaiMonths[$cursor->month].' '.($cursor->year + 543));
            $options[$cursor->format('Y-m')] = $label;
            $cursor->subMonth();
        }
        $data['month_options'] = $options;
        $data['page_url'] = "analysis/income-expense";

        return view('analysis/analysis-incomeExpense', $data);
    }

    // สรุปรายรับ-รายจ่ายของเดือนที่เลือก (month=YYYY-MM) จาก income_expenses (แหล่งเดียวกับหน้ารายรับ-รายจ่าย)
    //   ยอดต่อแถวเหมือน IncomeExpensesController::totalsOf — รายจ่าย = amount, รายรับ = ยอดใบเสร็จ; ไม่นับใบเสร็จยกเลิก
    //   จัดวันด้วย income_expenses.date
    //   รายรับแยกตาม occupancys.booking_type ของใบเสร็จ (2=รายเดือน 1=รายวัน) ที่เหลือ (บันทึกรายรับเอง) = อื่นๆ
    //   รายจ่าย: ใบเสร็จ type 6 = คืนเงินประกัน, ผูกกับ waters/electricitys.ref_income_expense_id = ค่าน้ำ/ค่าไฟ, ที่เหลือ = อื่นๆ
    public function income_expense_summary(Request $request)
    {
        $month = $this->selectedMonth($request);
        $days = $month->daysInMonth;

        $rows = IncomeExpenses::with(['receipt.payment_list', 'receipt.occupancy', 'payment_list'])
                    ->where('ref_branch_id', session("branch_id"))
                    ->whereBetween('date', [$month->format('Y-m-01'), $month->copy()->endOfMonth()->format('Y-m-d')])
                    ->get();

        $ids = $rows->pluck('id')->all();
        $waterIds = array_flip(Water::whereIn('ref_income_expense_id', $ids)->pluck('ref_income_expense_id')->all());
        $eleIds = array_flip(Electricity::whereIn('ref_income_expense_id', $ids)->pluck('ref_income_expense_id')->all());

        $incomeDaily = array_fill(0, $days, 0);
        $expenseDaily = array_fill(0, $days, 0);
        $incomeTypes = ['monthly' => 0, 'daily' => 0, 'other' => 0];
        $expenseTypes = ['deposit' => 0, 'water' => 0, 'electricity' => 0, 'other' => 0];

        foreach ($rows as $row) {
            if ($row->receipt && (string) $row->receipt->ref_status_id === '0') {
                continue; // ใบเสร็จถูกยกเลิก
            }
            $dayIndex = (int) Carbon::parse($row->date)->format('j') - 1;

            if ($row->type == 2) {
                $amount = abs($row->amount);
                $expenseDaily[$dayIndex] += $amount;
                if ($row->receipt && (int) $row->receipt->ref_type_id === 6) {
                    $expenseTypes['deposit'] += $amount;
                } elseif (isset($waterIds[$row->id])) {
                    $expenseTypes['water'] += $amount;
                } elseif (isset($eleIds[$row->id])) {
                    $expenseTypes['electricity'] += $amount;
                } else {
                    $expenseTypes['other'] += $amount;
                }
            } else {
                $amount = abs($row->receipt->total_amount ?? $row->total_amount);
                $incomeDaily[$dayIndex] += $amount;
                $bookingType = (int) optional(optional($row->receipt)->occupancy)->booking_type;
                if ($bookingType === 2) {
                    $incomeTypes['monthly'] += $amount;
                } elseif ($bookingType === 1) {
                    $incomeTypes['daily'] += $amount;
                } else {
                    $incomeTypes['other'] += $amount;
                }
            }
        }

        return response()->json([
            'days' => range(1, $days),
            'income_daily' => array_map(fn ($v) => round($v, 2), $incomeDaily),
            'expense_daily' => array_map(fn ($v) => round($v, 2), $expenseDaily),
            'income_types' => [
                ['label' => 'ค่าเช่าค่าบริการรายเดือน', 'amount' => round($incomeTypes['monthly'], 2)],
                ['label' => 'ค่าเช่าค่าบริการรายวัน', 'amount' => round($incomeTypes['daily'], 2)],
                ['label' => 'อื่นๆ', 'amount' => round($incomeTypes['other'], 2)],
            ],
            'expense_types' => [
                ['label' => 'คืนเงินประกัน', 'amount' => round($expenseTypes['deposit'], 2)],
                ['label' => 'ค่าน้ำประปา', 'amount' => round($expenseTypes['water'], 2)],
                ['label' => 'ค่าไฟฟ้า', 'amount' => round($expenseTypes['electricity'], 2)],
                ['label' => 'อื่นๆ', 'amount' => round($expenseTypes['other'], 2)],
            ],
            'income_total' => round(array_sum($incomeDaily), 2),
            'expense_total' => round(array_sum($expenseDaily), 2),
        ]);
    }
    public function get_income(Request $request)
    {

        $year = $request->input('year', now()->year);

        $invoiceByMonth = IncomeExpenses::with('receipt_payment_list')
                                                ->where('ref_branch_id', session("branch_id"))
                                                ->where('type', 1)
                                                ->whereDoesntHave('receipt', fn ($q) => $q->where('ref_status_id', 0)) // ไม่นับใบเสร็จที่ยกเลิก
                                                ->get()
                                                ->groupBy(function ($item) {
                                                    return (int) Carbon::parse($item->date)->format('m');
                                                })
                                                ->map(function ($group) {
                                                    return $group->sum('total_from_payment_list');
                                                });
        $monthlyTotals = collect(range(1, 12))->map(function ($month) use ($invoiceByMonth) {
            return $invoiceByMonth->get($month, 0);
        });

        return $monthlyTotals->values();
        
        // return [
        //                                     'tenant' => $monthlyTotals->values(),
        //                                     'common' => [10000,5000,0,0,0,0,0,5000,0,0,7000,0]
        //                                 ];
    }
    public function get_expense(Request $request)
    {

        $year = $request->input('year', now()->year);

        $invoiceByMonth = IncomeExpenses::selectRaw('MONTH(date) as month, SUM(amount) as total')
                                        ->where('ref_branch_id', session("branch_id"))
                                        ->whereDoesntHave('receipt', fn ($q) => $q->where('ref_status_id', 0)) // ไม่นับใบเสร็จที่ยกเลิก
                                        ->whereYear('date', $year)
                                        ->groupBy('month')
                                        ->pluck('total', 'month');

        $monthlyTotals = collect(range(1, 12))->map(function ($month) use ($invoiceByMonth) {
            return $invoiceByMonth->get($month, 0);
        });

        return $monthlyTotals->values();
    }
    public function income(Request $request)
    {
        $seriesData = [];
        for ($i = 1; $i <= 12; $i++) {
            
            $seriesData[] = rand(100, 999) ?? 0;
        }

        return response()->json([
            'seriesData' => $seriesData
        ]);
    }

    // ---------------------------------------------------------------
    // ฟิลเตอร์หน้าวิเคราะห์ค่าน้ำ/ค่าไฟ = "เลือกเดือน" (YYYY-MM)
    //   การ์ดสรุป (รายรับ/รายจ่าย/กำไรขาดทุน/โดนัท) = เฉพาะเดือนที่เลือก
    //   กราฟ 12 เดือน                              = ทั้งปีของเดือนที่เลือก
    // ---------------------------------------------------------------
    private function selectedMonth(Request $request)
    {
        $month = $request->input('month');
        if($month){
            try {
                return Carbon::createFromFormat('!Y-m', $month)->startOfMonth();
            } catch (\Exception $e) {
                // รูปแบบไม่ถูกต้อง → ใช้เดือนปัจจุบัน
            }
        }
        return Carbon::now()->startOfMonth();
    }

    // ยอดจ่ายค่าน้ำ/ค่าไฟ (ตาราง waters / electricitys) ของสาขา ตามปี (+เดือน ถ้าระบุ)
    //   นับตาม bill_month = เดือนที่เลือกตอนทำรายการ (ไม่ใช่เดือนของวันที่จ่าย) — database/sql/utility_bill_month.sql
    private function utilityExpenseQuery($model, $year, $month = null)
    {
        $q = $model::where("ref_branch_id", session("branch_id"))->whereYear('bill_month', $year);
        if($month){
            $q = $q->whereMonth('bill_month', $month);
        }
        return $q;
    }

    // บิลค่าเช่าของสาขา ตามปี (+เดือน ถ้าระบุ) — rent_bills เก็บเดือน/ปีเป็นคอลัมน์ month/year
    private function rentBillQuery($year, $status, $month = null)
    {
        $q = RentBill::with('payment_list')
                    ->whereHas('room.floor.building', function ($query) {
                        $query->where('ref_branch_id', session("branch_id"));
                    })
                    ->where('ref_type_id', 1) // บิลค่าเช่ารายเดือนเท่านั้น (บิลย้ายออกค้างสถานะ 7 ตลอด ไม่ใช่ค่าน้ำไฟค้างชำระ)
                    ->where('ref_status_id', $status)
                    ->where('year', $year);
        if($month){
            $q = $q->where('month', $month);
        }
        return $q;
    }

    // บิลค่าเช่าที่เก็บค่าน้ำ/ค่าไฟ "ของเดือนที่ใช้" — บิลเดือน X+1 เก็บค่าน้ำไฟที่ใช้ในเดือน X
    //   ระบุ $month → บิลเดือนถัดไปของเดือนนั้น (ธ.ค. → ม.ค. ปีหน้า)
    //   ไม่ระบุ   → บิล ก.พ.–ธ.ค. ของปีนี้ + ม.ค. ปีหน้า (= ค่าน้ำไฟที่ใช้ ม.ค.–ธ.ค. ของปีนี้)
    //   แต่ละบิลติด usage_month (1–12) ไว้ใช้ group กราฟ 12 เดือน
    private function utilityBills($year, $status, $month = null)
    {
        if ($month) {
            $billMonth = Carbon::create($year, $month, 1)->addMonth();
            $bills = $this->rentBillQuery($billMonth->year, $status, $billMonth->month)->get();
        } else {
            $bills = RentBill::with('payment_list')
                        ->whereHas('room.floor.building', function ($query) {
                            $query->where('ref_branch_id', session("branch_id"));
                        })
                        ->where('ref_type_id', 1) // บิลค่าเช่ารายเดือนเท่านั้น
                        ->where('ref_status_id', $status)
                        ->where(function ($q) use ($year) {
                            $q->where(function ($q2) use ($year) {
                                $q2->where('year', $year)->where('month', '>=', 2);
                            })->orWhere(function ($q2) use ($year) {
                                $q2->where('year', $year + 1)->where('month', 1);
                            });
                        })
                        ->get();
        }
        return $bills->each(function ($bill) {
            $bill->usage_month = (int) $bill->month === 1 ? 12 : (int) $bill->month - 1;
        });
    }

    // แตกค่าเป็น array 12 ช่อง (ม.ค.–ธ.ค.) จาก collection ที่ group ด้วยเลขเดือน
    private function toMonthlySeries($grouped)
    {
        return collect(range(1, 12))->map(function ($month) use ($grouped) {
            return $grouped->get($month, 0);
        })->values();
    }

    // รายการชำระค่าน้ำ/ไฟล่าสุด "ของเดือนที่เลือก" ของสาขา — ใช้เติมค่าเริ่มต้นในฟอร์มบันทึก (เดือนนั้นไม่มี = null → ฟอร์มว่าง)
    private function latestUtilityPayment($model, Request $request)
    {
        $sel = $this->selectedMonth($request);
        return $this->utilityExpenseQuery($model, $sel->year, $sel->month)
                    ->orderBy('payment_date', 'DESC')->orderBy('id', 'DESC')->first();
    }
    // JSON ให้หน้าเว็บเติมฟอร์มใหม่ตอนเปลี่ยนเดือน (partials.latest-utility-hint → loadLatestUtility)
    private function latestUtilityJson($model, Request $request)
    {
        $row = $this->latestUtilityPayment($model, $request);
        return response()->json($row ? [
            'payment_date' => Carbon::parse($row->payment_date)->format('d/m/Y'),
            'use_unit' => (float) $row->use_unit,
            'amount' => (float) $row->amount,
        ] : null);
    }
    public function water_latest_payment(Request $request)
    {
        return $this->latestUtilityJson(Water::class, $request);
    }
    public function electricity_latest_payment(Request $request)
    {
        return $this->latestUtilityJson(Electricity::class, $request);
    }

    public function water(Request $request)
    {
        $data['latest'] = $this->latestUtilityPayment(Water::class, $request);
        // เดิมคำนวณ total_expense / total_income ตรงนี้ (โหลดบิลชำระแล้วทุกปี + รายการทั้งหมด) แต่ view ไม่ได้ใช้
        // → หน้าเปิดช้า ; ตัวเลขจริงโหลดผ่าน AJAX calculate-income-expense อยู่แล้ว
        $data['page_url'] = "analysis/water";
        return view('analysis/analysis-water', $data);
    }
    public function calculate_water_income_expense(Request $request)
    {
        $sel = $this->selectedMonth($request);
        $total_expense = $this->utilityExpenseQuery(Water::class, $sel->year, $sel->month)->sum('amount');
        $total_income  = $this->utilityBills($sel->year, 5, $sel->month)->sum->total_water_amount;
        $profit = $total_income - $total_expense;

        // ทศนิยม 2 ตำแหน่ง + ค่ากำไร/ขาดทุนแบบตัวเลข (profit_value) ให้หน้าเว็บเลือกสีแดง/เขียว
        return [
            'total_expense' => number_format($total_expense, 2),
            'total_income' => number_format($total_income, 2),
            'total_income_total_expense' => number_format($profit, 2),
            'profit_value' => round($profit, 2),
        ];
    }
    // ข้อมูลการใช้น้ำ (หน่วย) ของเดือนที่เลือก — เหมือน calculate_ele_usage
    //   ทั้งหมด = หน่วยที่จ่ายการประปา (waters.use_unit) / ผู้เช่า = หน่วยค่าน้ำในบิลค่าเช่า / ส่วนกลาง = ทั้งหมด − ผู้เช่า
    public function calculate_water_usage(Request $request)
    {
        $sel = $this->selectedMonth($request);
        $total  = (float) $this->utilityExpenseQuery(Water::class, $sel->year, $sel->month)->sum('use_unit');
        $tenant = $this->tenantUtilityUnits('ค่าน้ำ', $sel);
        $common = max($total - $tenant, 0);

        return ['tenant' => $tenant, 'common' => $common, 'total' => $total];
    }
    public function calculate_water_profit_loss(Request $request)
    {
        $year = $this->selectedMonth($request)->year;

        $water = $this->toMonthlySeries(
            $this->utilityExpenseQuery(Water::class, $year)->get()
                ->groupBy(function ($item) {
                    return (int) Carbon::parse($item->bill_month)->format('m');
                })
                ->map(function ($group) { return $group->sum('amount'); })
        );

        $total_income = $this->toMonthlySeries(
            $this->utilityBills($year, 5)
                ->groupBy(function ($item) { return (int) $item->usage_month; })
                ->map(function ($group) { return $group->sum->total_water_amount; }) // ค่าน้ำจากรายการในบิล (คอลัมน์ water_amount ไม่ได้บันทึก)
        );

        $cepl = [];
        for($i = 0; $i < 12; $i++){
            $cepl[] = $water[$i] - $total_income[$i];
        }

        return $cepl;
    }
    public function water_expenses(Request $request)
    {
        $year = $this->selectedMonth($request)->year;

        return $this->toMonthlySeries(
            $this->utilityExpenseQuery(Water::class, $year)->get()
                ->groupBy(function ($item) {
                    return (int) Carbon::parse($item->bill_month)->format('m');
                })
                ->map(function ($group) { return $group->sum('amount'); })
        );
    }
    public function water_renter_income_baht(Request $request)
    {
        $year = $this->selectedMonth($request)->year;

        $total_income = $this->toMonthlySeries(
            $this->utilityBills($year, 5)
                ->groupBy(function ($item) { return (int) $item->usage_month; })
                ->map(function ($group) { return $group->sum->total_water_amount; }) // ค่าน้ำจากรายการในบิล (คอลัมน์ water_amount ไม่ได้บันทึก)
        );

        $total_overdue = $this->toMonthlySeries(
            $this->utilityBills($year, 7)
                ->groupBy(function ($item) { return (int) $item->usage_month; })
                ->map(function ($group) { return $group->sum->total_water_amount; }) // ค่าน้ำจากรายการในบิล (คอลัมน์ water_amount ไม่ได้บันทึก)
        );

        return [
            'total_income' => $total_income,
            'total_overdue' => $total_overdue
        ];
    }
    public function water_usage_unit(Request $request)
    {
        $year = $this->selectedMonth($request)->year;

        $total_by_renter = $this->toMonthlySeries(
            $this->utilityBills($year, 9)
                ->groupBy(function ($item) { return (int) $item->usage_month; })
                ->map(function ($group) { return $group->sum('water_unit'); })
        );

        $total_water = $this->toMonthlySeries(
            $this->utilityExpenseQuery(Water::class, $year)->get()
                ->groupBy(function ($item) {
                    return (int) Carbon::parse($item->bill_month)->format('m');
                })
                ->map(function ($group) { return $group->sum('use_unit'); })
        );

        return [
            'total_by_renter' => $total_by_renter,
            'total_water' => $total_water
        ];
    }
    // รายการชำระเงินค่าน้ำที่บันทึกไว้ (ของเดือนที่เลือก)
    public function water_payments(Request $request)
    {
        $sel = $this->selectedMonth($request);
        $data['title'] = 'รายการชำระเงินค่าน้ำประปา';
        $data['unit_label'] = 'หน่วยน้ำที่ใช้';
        $data['slip_path'] = 'upload/slip/';
        $data['cancel_url'] = 'analysis/water/cancel-payment/';
        $data['list_data'] = $this->utilityExpenseQuery(Water::class, $sel->year, $sel->month)
                                    ->orderBy('payment_date', 'DESC')->orderBy('id', 'DESC')->get();
        $data['month_text'] = $sel->format('m/Y');
        return view('analysis/analysis-utility-payments', $data);
    }
    // ----------------------------------------------
    // ----------------------------------------------
    // ----------------------------------------------
    // ----------------------------------------------
    // ----------------------------------------------
    public function elect(Request $request)
    {
        $data['latest'] = $this->latestUtilityPayment(Electricity::class, $request);
        $data['page_url'] = "analysis/elect";
        return view('analysis/analysis-elect', $data);
    }
    public function calculate_ele_income_expense(Request $request)
    {
        $sel = $this->selectedMonth($request);
        $total_expense = $this->utilityExpenseQuery(Electricity::class, $sel->year, $sel->month)->sum('amount');
        $total_income  = $this->utilityBills($sel->year, 5, $sel->month)->sum->total_e_l_e_amount;
        $profit = $total_income - $total_expense;

        // ทศนิยม 2 ตำแหน่ง + ค่ากำไร/ขาดทุนแบบตัวเลข (profit_value) ให้หน้าเว็บเลือกสีแดง/เขียว
        return [
            'total_expense' => number_format($total_expense, 2),
            'total_income' => number_format($total_income, 2),
            'total_income_total_expense' => number_format($profit, 2),
            'profit_value' => round($profit, 2),
        ];
    }
    // ข้อมูลการใช้ไฟฟ้า (หน่วย) ของเดือนที่เลือก — กราฟวงกลม + รายการใต้กราฟ หน้าวิเคราะห์ค่าไฟ
    //   ทั้งหมด  = หน่วยที่จ่ายการไฟฟ้า (electricitys.use_unit) ของเดือนนั้น
    //   ผู้เช่า   = หน่วยค่าไฟที่เรียกเก็บในบิลค่าเช่าของเดือนที่ใช้ (บิลเดือนถัดไป — เหมือน utilityBills)
    //   ส่วนกลาง = ทั้งหมด − ผู้เช่า (ไม่ต่ำกว่า 0)
    public function calculate_ele_usage(Request $request)
    {
        $sel = $this->selectedMonth($request);
        $total  = (float) $this->utilityExpenseQuery(Electricity::class, $sel->year, $sel->month)->sum('use_unit');
        $tenant = $this->tenantUtilityUnits('ค่าไฟ', $sel);
        $common = max($total - $tenant, 0);

        return ['tenant' => $tenant, 'common' => $common, 'total' => $total];
    }
    // หน่วยน้ำ/ไฟที่เรียกเก็บผู้เช่า ของเดือนที่ใช้ $sel — อ่านจากชื่อรายการในบิล "... (81 - 54 = 27 ยูนิต)"
    //   (คอลัมน์ rent_bills.electricity_unit / payment_lists.unit ไม่ได้บันทึกค่า จึงใช้ตัวเลขหลัง "=" ในชื่อรายการ)
    //   บิลค่าเช่าที่ออกแล้ว: ชำระ(2,5) / หนี้สูญ(4) / ค้างชำระ(7) — ไม่นับรอออกบิล(1) / ไม่สมบูรณ์(3)
    private function tenantUtilityUnits($keyword, Carbon $sel)
    {
        $billMonth = $sel->copy()->addMonth();
        $titles = PaymentList::where('document_type', 1)
                    ->where('discount', 0)
                    ->where('title', 'like', '%'.$keyword.'%')
                    ->whereIn('ref_payment_id', RentBill::select('id')
                        ->where('ref_type_id', 1)
                        ->whereIn('ref_status_id', [2, 4, 5, 7])
                        ->where('year', $billMonth->year)
                        ->where('month', $billMonth->month)
                        ->whereHas('room.floor.building', function ($query) {
                            $query->where('ref_branch_id', session("branch_id"));
                        }))
                    ->pluck('title');

        return (float) $titles->sum(function ($title) {
            return preg_match('/=\s*(-?\d+(?:\.\d+)?)\s*ยูนิต/u', $title, $m) ? max((float) $m[1], 0) : 0;
        });
    }
    public function calculate_ele_profit_loss(Request $request)
    {
        $year = $this->selectedMonth($request)->year;

        $electricity = $this->toMonthlySeries(
            $this->utilityExpenseQuery(Electricity::class, $year)->get()
                ->groupBy(function ($item) {
                    return (int) Carbon::parse($item->bill_month)->format('m');
                })
                ->map(function ($group) { return $group->sum('amount'); })
        );

        $total_income = $this->toMonthlySeries(
            $this->utilityBills($year, 5)
                ->groupBy(function ($item) { return (int) $item->usage_month; })
                ->map(function ($group) { return $group->sum->total_e_l_e_amount; }) // ค่าไฟจากรายการในบิล (คอลัมน์ electricity_amount ไม่ได้บันทึก)
        );

        $cepl = [];
        for($i = 0; $i < 12; $i++){
            $cepl[] = $electricity[$i] - $total_income[$i];
        }

        return $cepl;
    }
    public function electricity_expenses(Request $request)
    {
        $year = $this->selectedMonth($request)->year;

        return $this->toMonthlySeries(
            $this->utilityExpenseQuery(Electricity::class, $year)->get()
                ->groupBy(function ($item) {
                    return (int) Carbon::parse($item->bill_month)->format('m');
                })
                ->map(function ($group) { return $group->sum('amount'); })
        );
    }
    public function renter_income_baht(Request $request)
    {
        $year = $this->selectedMonth($request)->year;

        $total_income = $this->toMonthlySeries(
            $this->utilityBills($year, 5)
                ->groupBy(function ($item) { return (int) $item->usage_month; })
                ->map(function ($group) { return $group->sum->total_e_l_e_amount; }) // ค่าไฟจากรายการในบิล (คอลัมน์ electricity_amount ไม่ได้บันทึก)
        );

        $total_overdue = $this->toMonthlySeries(
            $this->utilityBills($year, 7)
                ->groupBy(function ($item) { return (int) $item->usage_month; })
                ->map(function ($group) { return $group->sum->total_e_l_e_amount; }) // ค่าไฟจากรายการในบิล (คอลัมน์ electricity_amount ไม่ได้บันทึก)
        );

        return [
            'total_income' => $total_income,
            'total_overdue' => $total_overdue
        ];
    }
    public function electricity_usage_unit(Request $request)
    {
        $year = $this->selectedMonth($request)->year;

        $total_by_renter = $this->toMonthlySeries(
            $this->utilityBills($year, 9)
                ->groupBy(function ($item) { return (int) $item->usage_month; })
                ->map(function ($group) { return $group->sum('electricity_unit'); })
        );

        $total_elect = $this->toMonthlySeries(
            $this->utilityExpenseQuery(Electricity::class, $year)->get()
                ->groupBy(function ($item) {
                    return (int) Carbon::parse($item->bill_month)->format('m');
                })
                ->map(function ($group) { return $group->sum('use_unit'); })
        );

        return [
            'total_by_renter' => $total_by_renter,
            'total_elect' => $total_elect
        ];
    }
    // รายการชำระเงินค่าไฟฟ้าที่บันทึกไว้ (ของเดือนที่เลือก)
    public function electricity_payments(Request $request)
    {
        $sel = $this->selectedMonth($request);
        $data['title'] = 'รายการชำระเงินค่าไฟฟ้า';
        $data['unit_label'] = 'หน่วยไฟที่ใช้';
        $data['slip_path'] = 'upload/slip/';
        $data['cancel_url'] = 'analysis/elect/cancel-payment/';
        $data['list_data'] = $this->utilityExpenseQuery(Electricity::class, $sel->year, $sel->month)
                                    ->orderBy('payment_date', 'DESC')->orderBy('id', 'DESC')->get();
        $data['month_text'] = $sel->format('m/Y');
        return view('analysis/analysis-utility-payments', $data);
    }
    public function meter(Request $request)
    {
        // $year = date('Y');
        // $room = Room::orderBy('rooms.id')->limit(10)->get();
        // foreach($room as $ro){
        //     // $meter = Meter::orderBy('year')->orderBy('month')->where('year', date('Y'))->where('ref_room_id', $ro->id)->get();
        //     $start = now()->subMonths(11); // 11 เดือนก่อนหน้า + เดือนปัจจุบัน = 12 เดือน
        //     $end   = now();
            
        //     $months = collect(range(0, 11)) // 12 เดือน
        //                 ->mapWithKeys(function ($i) {
        //                     $month = \Carbon\Carbon::now()->subMonths(11 - $i)->month;
        //                     return [$month => 0];
        //                 })
        //                 ->toArray();

        //     $meters = Meter::where('ref_room_id', $ro->id)
        //                     ->whereBetween(DB::raw("STR_TO_DATE(CONCAT(year,'-',LPAD(month,2,'0'),'-01'), '%Y-%m-%d')"), [
        //                         $start->startOfMonth(),
        //                         $end->endOfMonth()
        //                     ])
        //                     ->orderBy('year')
        //                     ->orderBy('month')
        //                     ->get();
        //     foreach($meters as $key => $meter){
        //             $meter;
        //             $electricity_unit = Meter::where('ref_room_id', $ro->id)->where('id', '<' , $meter->id)->latest('id')->first()->electricity_unit ?? 0;
        //             $months[$meter->month] = intval($meter->electricity_unit) - intval($electricity_unit);
        //         // $months[$meter->month]
        //     }
        //     return $months;

        // }
        // return $results = Room::orderBy('rooms.name')
        //                 ->leftJoin('meters', 'meters.ref_room_id', '=', 'rooms.id')
        //                 ->leftJoin('floors', 'floors.id', '=', 'rooms.ref_floor_id')
        //                 ->leftJoin('buildings', 'buildings.id', '=', 'floors.ref_building_id')
        //                 ->Where('meters.year', $year)
        //                 ->where('ref_branch_id',session("branch_id"))
        //                 ->with([
        //                     'meterPrevious' => fn($q) => $q->where('year', $year),
        //                 ])
        //                 ->select('rooms.id as room_id',
        //                         'meters.water_unit',
        //                         'meters.meter_before_change',
        //                         'meters.start_value_of_new_meter',
        //                         'meters.electricity_unit',
        //                         DB::raw("
        //                             CASE meters.ref_reason_id
        //                                 WHEN 1 THEN 'มิเตอร์เต็ม'
        //                                 WHEN 2 THEN 'เปลี่ยนมิเตอร์'
        //                                 ELSE ''
        //                             END as reason_name
        //                         "),
        //                         'meters.id as meters_id')
        //                 ->get();

        $data['page_url'] = "analysis/meter";
        return view('analysis/analysis-meter', $data);
    }
    public function meter_usage_unit(Request $request)
    {
        
        $year = $request->input('year', now()->year);

        $invoiceByMonth = RentBill::with('payment_list')
                                            ->whereHas('room.floor.building', function ($query) {
                                                $query->where('ref_branch_id', session("branch_id"));
                                            })
                                            ->where('ref_status_id', 9)
                                            ->where('year', $year)
                                            ->get()
                                            ->groupBy(function ($item) {
                                                return (int) Carbon::parse($item->date)->format('m');
                                            })
                                            ->map(function ($group) {
                                                return $group->sum('electricity_unit');
                                            });
        $total_by_renter = collect(range(1, 12))->map(function ($month) use ($invoiceByMonth) {
            return $invoiceByMonth->get($month, 0);
        })->values();

        $elect = Electricity::where("ref_branch_id", session("branch_id"))
                                        ->whereYear('payment_date', $year)
                                            ->get()
                                            ->groupBy(function ($item) {
                                                return (int) Carbon::parse($item->date)->format('m');
                                            })
                                            ->map(function ($group) {
                                                return $group->sum('use_unit');
                                            });
        $total_elect = collect(range(1, 12))->map(function ($month) use ($elect) {
            return $elect->get($month, 0);
        })->values();
        
        return $cepl = [
            'total_by_renter' => $total_by_renter,
            'total_elect' => $total_elect
        ];
    }
    
    public function get_room_floor(Request $request)
    {
        $floors_previous_id = Floor::orderBy('ref_building_id')->orderBy('name')->whereHas('building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            })
                            ->where('id', '<', $request->ref_floor_id)
                            ->latest('name')
                            ->first()->id ?? null;

        $floors_next_id = Floor::orderBy('ref_building_id')->orderBy('name')->whereHas('building', function ($query) {
                                $query->where('ref_branch_id', session("branch_id"));
                            })
                            ->where('id', '>', $request->ref_floor_id)
                            ->oldest('name')
                            ->first()->id ?? null;

        $results = Room::orderBy('rooms.name')
                                ->where('ref_floor_id', $request->ref_floor_id)
                                ->get();
                                
        $months = collect(range(0, 5)) // 6 เดือนล่าสุด
                    ->mapWithKeys(function ($i) {
                        $date = \Carbon\Carbon::now()->subMonths(5 - $i); // 5 - $i เพื่อเรียงจากเก่า -> ใหม่
                        $key = $date->month . '/' . $date->year; // รวมเดือน/ปี
                        return [$key => 0];
                    })
                    ->toArray();

        $months_water = $months;

        // ดึงมิเตอร์ทุกห้องของชั้นครั้งเดียว กัน N+1 (เดิม query ทีละห้อง + ทีละมิเตอร์เพื่อหาแถวก่อนหน้า)
        $start = now()->subMonths(5); // 11 เดือนก่อนหน้า + เดือนปัจจุบัน = 12 เดือน
        $end   = now();
        $room_ids = $results->pluck('id')->all();
        $metersByRoom = Meter::whereIn('ref_room_id', $room_ids)
                            ->whereBetween(DB::raw("STR_TO_DATE(CONCAT(year,'-',LPAD(month,2,'0'),'-01'), '%Y-%m-%d')"), [
                                $start->startOfMonth(),
                                $end->endOfMonth()
                            ])
                            ->orderBy('year')
                            ->orderBy('month')
                            ->get()
                            ->groupBy('ref_room_id');
        // มิเตอร์ทั้งหมดของห้อง (เรียง id) ไว้หา "แถวก่อนหน้า" = id ที่น้อยกว่าที่ใกล้สุด (เหมือน where id < x ->latest('id')->first())
        $allMetersByRoom = $room_ids
                            ? Meter::whereIn('ref_room_id', $room_ids)
                                ->select('id', 'ref_room_id', 'electricity_unit', 'water_unit')
                                ->orderBy('id')
                                ->get()
                                ->groupBy('ref_room_id')
                            : collect();

        foreach($results as $ro){
            // $meter = Meter::orderBy('year')->orderBy('month')->where('year', date('Y'))->where('ref_room_id', $ro->id)->get();
            $meters = $metersByRoom->get($ro->id, collect());
            $roomAllMeters = $allMetersByRoom->get($ro->id, collect());
            foreach($meters as $key => $meter){
                    $last_unit = $roomAllMeters->filter(fn ($m) => $m->id < $meter->id)->last();
                    $months[$meter->month.'/'.$meter->year] = intval($meter->electricity_unit) - intval($last_unit->electricity_unit ?? 0);
                    $months_water[$meter->month.'/'.$meter->year] = intval($meter->water_unit) - intval($last_unit->water_unit ?? 0);
                // $months[$meter->month]
            }
            $ro['months'] = [
                                'elect' => array_values($months),
                                'water' => array_values($months_water)
                            ];
        }
        
        $data['rooms'] = $results;
        $data['months'] = array_keys($months);
        $data['floor_id'] = $request->ref_floor_id;
        $data['floors_previous_id'] = $floors_previous_id;
        $data['floors_next_id'] = $floors_next_id;

        return view('analysis/analysis-meter-table', $data);
    }

    public function tenants(Request $request)
    {
        $all_receipt_men = Receipt::with('payment_list') // eager load กัน N+1 (accessor total_amount อ่าน payment_list ทีละใบเสร็จ)
                                        ->whereHas('room.floor.building', function ($query) {
                                            $query->where('ref_branch_id',  session("branch_id"));
                                        })
                                        ->whereHas('renter', function ($q) {
                                            $q->where('prefix', 'นาย');
                                        })
                                        ->get() // ดึงข้อมูลออกมาเป็น Collection
                                        ->sum(function ($receipt) {
                                            return $receipt->total_amount; // ใช้ accessor ที่คุณเขียนไว้
                                        });

        $all_receipt_women = Receipt::with('payment_list') // eager load กัน N+1 (accessor total_amount อ่าน payment_list ทีละใบเสร็จ)
                                        ->whereHas('room.floor.building', function ($query) {
                                            $query->where('ref_branch_id',  session("branch_id"));
                                        })
                                        ->whereHas('renter', function ($q) {
                                            $q->whereIn('prefix', ['นาง','นางสาว']);
                                        })
                                        ->get() // ดึงข้อมูลออกมาเป็น Collection
                                        ->sum(function ($receipt) {
                                            return $receipt->total_amount; // ใช้ accessor ที่คุณเขียนไว้
                                        });

        $all_receipt_not_specified = Receipt::with('payment_list') // eager load กัน N+1 (accessor total_amount อ่าน payment_list ทีละใบเสร็จ)
                                        ->whereHas('room.floor.building', function ($query) {
                                            $query->where('ref_branch_id',  session("branch_id"));
                                        })
                                        ->whereHas('renter', function ($q) {
                                            $q->whereIn('prefix', ['บริษัท']);
                                        })
                                        ->get() // ดึงข้อมูลออกมาเป็น Collection
                                        ->sum(function ($receipt) {
                                            return $receipt->total_amount; // ใช้ accessor ที่คุณเขียนไว้
                                        });
        $total = $all_receipt_men + $all_receipt_women + $all_receipt_not_specified;

            $percent_all_receipt_men = 0;
            $percent_all_receipt_women = 0;
            $percent_all_receipt_not_specified = 0;

        if ($total > 0) {
            $percent_all_receipt_men = ($all_receipt_men / $total) * 100;
            $percent_all_receipt_women = ($all_receipt_women / $total) * 100;
            $percent_all_receipt_not_specified = ($all_receipt_not_specified / $total) * 100;
        }
        $data['percent_all_receipt_men'] = number_format($percent_all_receipt_men);
        $data['percent_all_receipt_women'] = number_format($percent_all_receipt_women);
        $data['percent_all_receipt_not_specified'] = number_format($percent_all_receipt_not_specified);

        $data['page_url'] = "analysis/tenants";
        return view('analysis/analysis-tenants', $data);
    }
    public function move_in_out(Request $request)
    {
        // $contract = Contract::orderBy('id','ASC')->whereYear('created_at', 2025)->get();
        $raw = Contract::selectRaw('MONTH(created_at) as month, COUNT(*) as total')
                        // ->whereHas('room', function ($query) {
                        //     $query->where('status', '!=', 0);
                        // })
                        ->whereYear('created_at', $request->year)
                        ->groupBy(DB::raw('MONTH(created_at)'))
                        ->pluck('total','month');

        $raw_out = Receipt::selectRaw('MONTH(created_at) as month, COUNT(*) as total')
                        // ->whereHas('room', function ($query) {
                        //     $query->where('status', 0);
                        // })
                        ->where('ref_type_id', 7)
                        ->whereYear('created_at', $request->year)
                        ->groupBy(DB::raw('MONTH(created_at)'))
                        ->pluck('total','month');

        $rentIn = [];
        $rentOut = [];
        for ($i = 1; $i <= 12; $i++) {
            $rentIn[] = $raw[$i] ?? 0;
            $rentOut[] = $raw_out[$i] ?? 0;
        }

        $data['rentIn']  = $rentIn;
        $data['rentOut'] = $rentOut;
        return $data;
    }
}
