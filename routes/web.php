<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Controller;
use App\Http\Controllers\DummyController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PDFController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserTimeController;
use App\Http\Controllers\DarkModeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\MeterController;
use App\Http\Controllers\RenterController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\BillController;
use App\Http\Controllers\AdvanceReceiptController;
use App\Http\Controllers\ApartmentController;
use App\Http\Controllers\BuildingController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\IncomeExpensesController;
use App\Http\Controllers\UserSettingController;
use App\Http\Controllers\NotificateController;
use App\Http\Controllers\WelfareController;
use App\Http\Controllers\ExportExcelController;
use App\Http\Controllers\AnnualHolidayController;
use App\Http\Controllers\ColorSchemeController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/clc', function() {

	Artisan::call('cache:clear');
	Artisan::call('config:clear');
	Artisan::call('config:cache');
	Artisan::call('view:clear');
    Artisan::call('route:clear');
  
	return "Cleared!";
  
  });

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('branch.manage'); // หรือหน้า dashboard ที่ต้องการ
    }
    return redirect()->route('login.index');
});

Route::get('dark-mode-switcher', [DarkModeController::class, 'switch'])->name('dark-mode-switcher');
Route::get('color-scheme-switcher/{color_scheme}', [ColorSchemeController::class, 'switch'])->name('color-scheme-switcher');
Route::get('user/check-have-email', [UserController::class, 'check_have_email'])->name('user.check-have-email');

Route::controller(AuthController::class)->middleware('loggedin')->group(function() {
    Route::get('login', 'loginView')->name('login.index');
    Route::post('login', 'login')->name('login.check');
});
Route::controller(UserController::class)->middleware('loggedin')->group(function() {
    Route::get('register', 'register')->name('register.index');
    // Route::post('register', 'store')->name('register.store');
    Route::post('user', 'store')->name('user.insert');    //////////////////////////
});
// หน้าแจ้งเตือนโหมดปรับปรุงฐานข้อมูล (เปิด/ปิดด้วย DB_UPGRADE_MODE ใน .env)
Route::get('maintenance', function () {
    if (!config('maintenance.db_upgrade')) {
        return redirect('/');
    }
    return response()->view('maintenance.db-upgrade', [], 503);
})->name('maintenance.db');

Route::middleware(['auth', 'db.upgrade'])->group(function() {
    Route::controller(Controller::class)->group(function() {                    //////////////////////////
        Route::get('get-summary-menu', 'get_summary_menu')->name('get-summary-menu');    //////////////////////////
    });
    Route::controller(AnalysisController::class)->group(function() {                    //////////////////////////
        Route::get('analysis/monthly-rent', 'monthly_rent')->middleware('perm:16')->name('analysis.monthly-rent');    //////////////////////////
        Route::get('analysis/income-expense', 'income_expense')->middleware('perm:16')->name('analysis.income-expense');    //////////////////////////
        Route::get('analysis/income-expense/income', 'income')->middleware('perm:16')->name('analysis.income');    //////////////////////////
        Route::get('analysis/income-expense/get-income', 'get_income')->middleware('perm:16')->name('analysis.get-income');    //////////////////////////
        Route::get('analysis/income-expense/get-expense', 'get_expense')->middleware('perm:16')->name('analysis.get-expense');    //////////////////////////
        Route::get('analysis/income-expense/summary', 'income_expense_summary')->middleware('perm:16')->name('analysis.income-expense.summary'); // สรุปรายรับ-รายจ่ายรายวัน+แยกประเภท ของเดือนที่เลือก
        Route::get('analysis/water', 'water')->middleware('perm:16')->name('analysis.water');    //////////////////////////
        Route::get('analysis/water/calculate-income-expense', 'calculate_water_income_expense')->middleware('perm:16')->name('analysis.water.calculate-income-expense');    //////////////////////////
        Route::get('analysis/water/calculate-water-usage', 'calculate_water_usage')->middleware('perm:16')->name('analysis.water.calculate-water-usage');    //////////////////////////
        Route::get('analysis/water/calculate-water-profit-loss', 'calculate_water_profit_loss')->middleware('perm:16')->name('analysis.water.calculate-water-profit-loss');    //////////////////////////
        Route::get('analysis/water/water-expenses', 'water_expenses')->middleware('perm:16')->name('analysis.water.water-expenses');    //////////////////////////
        Route::get('analysis/water/renter-income-baht', 'water_renter_income_baht')->middleware('perm:16')->name('analysis.water.renter-income-baht');    //////////////////////////
        Route::get('analysis/water/water-usage-unit', 'water_usage_unit')->middleware('perm:16')->name('analysis.water-usage-unit');    //////////////////////////
        Route::get('analysis/water/payments', 'water_payments')->middleware('perm:16')->name('analysis.water.payments');    //////////////////////////
        Route::get('analysis/water/latest-payment', 'water_latest_payment')->middleware('perm:16')->name('analysis.water.latest-payment');    // รายการชำระค่าน้ำล่าสุดของเดือนที่เลือก (เติมฟอร์ม)
        Route::get('analysis/elect', 'elect')->middleware('perm:16')->name('analysis.elect');    //////////////////////////
        Route::get('analysis/elect/calculate-income-expense', 'calculate_ele_income_expense')->middleware('perm:16')->name('analysis.ele.calculate-income-expense');    //////////////////////////
        Route::get('analysis/elect/calculate-ele-usage', 'calculate_ele_usage')->middleware('perm:16')->name('analysis.ele.calculate-ele-usage');    //////////////////////////
        Route::get('analysis/elect/calculate-ele-profit-loss', 'calculate_ele_profit_loss')->middleware('perm:16')->name('analysis.elect.calculate-ele-profit-loss');    //////////////////////////
        Route::get('analysis/elect/electricity-expenses', 'electricity_expenses')->middleware('perm:16')->name('analysis.elect.electricity-expenses');    //////////////////////////
        Route::get('analysis/elect/renter-income-baht', 'renter_income_baht')->middleware('perm:16')->name('analysis.elect.renter-income-baht');    //////////////////////////
        Route::get('analysis/elect/electricity-usage-unit', 'electricity_usage_unit')->middleware('perm:16')->name('analysis.electricity-usage-unit');    //////////////////////////
        Route::get('analysis/elect/payments', 'electricity_payments')->middleware('perm:16')->name('analysis.elect.payments');    //////////////////////////
        Route::get('analysis/elect/latest-payment', 'electricity_latest_payment')->middleware('perm:16')->name('analysis.elect.latest-payment');    // รายการชำระค่าไฟล่าสุดของเดือนที่เลือก (เติมฟอร์ม)
        Route::get('analysis/meter', 'meter')->middleware('perm:16')->name('analysis.meter');    //////////////////////////
        Route::get('analysis/meter/get-room-floor', 'get_room_floor')->middleware('perm:16')->name('analysis.meter.get-room-floor');    //////////////////////////
        Route::get('analysis/tenants', 'tenants')->middleware('perm:16')->name('analysis.tenants');    //////////////////////////
        Route::get('analysis/tenants/move-in-out', 'move_in_out')->middleware('perm:16')->name('analysis.tenants.move-in-out');    //////////////////////////
    });

    Route::controller(AuditController::class)->group(function() {                   //////////////////////////
        Route::get('audit', 'index')->middleware('perm:20')->name('audit');    //////////////////////////
        
        Route::get('audit/invoice/datatable', 'invoice_datatable')->middleware('perm:20')->name('audit.invoice-datatable');    //////////////////////////
        Route::get('audit/receipt/datatable', 'receipt_datatable')->middleware('perm:20')->name('audit.receipt-datatable');    //////////////////////////
        Route::get('audit/invoice/export/excel', 'invoice_export_excel')->middleware('perm:20')->name('audit.current-export-excel');    //////////////////////////
        Route::get('audit/receipt/export/excel', 'receipt_export_excel')->middleware('perm:20')->name('audit.receipt-export-excel');    //////////////////////////
        
        ////////////////
    });
    Route::controller(ReportController::class)->group(function() {                    //////////////////////////
        Route::get('report/view-overview', 'view_overview')->middleware('perm:17')->name('report.view_overview');    //////////////////////////
        Route::get('report/rent-bill', 'rent_bill')->middleware('perm:17')->name('report.rent_bill');    //////////////////////////
        Route::get('report/rent-bill/datatable', 'rent_bill_datatable')->middleware('perm:17')->name('report.rent-bill-datatable');    //////////////////////////
        Route::get('report/rent-bill/summary', 'rent_bill_summary')->middleware('perm:17')->name('report.rent-bill-summary');    //////////////////////////
        Route::get('report/move-in', 'move_in')->middleware('perm:17')->name('report.move_in');    //////////////////////////
        Route::get('report/move-in/datatable', 'move_in_datatable')->middleware('perm:17')->name('report.move-in-datatable');    //////////////////////////
        Route::get('report/income', 'income')->middleware('perm:17')->name('report.income');    //////////////////////////
        Route::get('report/income/other-view', 'income_other_view')->middleware('perm:17')->name('report.income-other-view');    //////////////////////////
        Route::get('report/income/datatable', 'income_datatable')->middleware('perm:17')->name('report.income-datatable');    //////////////////////////
        Route::get('report/tax-invoice', 'tax_invoice')->middleware('perm:17')->name('report.tax-invoice');    //////////////////////////
        Route::get('report/tax-invoice/datatable', 'tax_invoice_datatable')->middleware('perm:17')->name('report.tax-invoice-datatable');    //////////////////////////
        Route::get('report/tax-invoice/get-invoice-by-room/{roomId}', 'get_invoice_by_room')->middleware('perm:17')->name('report.tax-invoice-get-invoice-by-room');    //////////////////////////
        Route::get('report/tax-invoice/get-receipt-by-invoice/{invoiceId}', 'get_receipt_by_invoice')->middleware('perm:17')->name('report.tax-invoice-get-receipt-by-invoice');
        Route::get('report/tax-invoice/excel', 'tax_invoice_excel')->middleware('perm:17')->name('report.tax-invoice-excel');
        Route::get('report/move-out/datatable', 'move_out_datatable')->middleware('perm:17')->name('report.move-out-datatable');    //////////////////////////
        Route::get('report/move-out/export/excel', 'move_out_export_excel')->middleware('perm:17')->name('report.move-out-export-excel');    //////////////////////////
        Route::get('report/move-out', 'move_out')->middleware('perm:17')->name('report.move_out');    //////////////////////////
        Route::get('report/bad-debt', 'badDebt')->middleware('perm:17')->name('report.bad_debt');    //////////////////////////
        Route::get('report/bad-debt/datatable', 'badDebt_datatable')->middleware('perm:17')->name('report.bad-debt-datatable');    //////////////////////////
        Route::post('report/bad-debt/cancel/{id}', 'badDebt_cancel')->middleware('perm:17')->name('report.bad-debt-cancel'); // ยกเลิกรายงานหนี้สูญ
        Route::get('report/bad-debt/export/excel', 'badDebt_export_excel')->middleware('perm:17')->name('room.export_excel');    //////////////////////////
        Route::get('report/deposit', 'deposit')->middleware('perm:17')->name('report.deposit');    //////////////////////////
        Route::get('report/deposit/summary', 'deposit_summary')->middleware('perm:17')->name('report.deposit-summary');    //////////////////////////
        Route::get('report/deposit/datatable', 'deposit_datatable')->middleware('perm:17')->name('report.deposit-datatable');    //////////////////////////
        Route::get('report/deposit/excel', 'deposit_excel')->middleware('perm:17')->name('report.deposit-excel');    //////////////////////////
        Route::get('report/damaged-asset', 'damaged_asset')->middleware('perm:17')->name('report.damaged-asset');    //////////////////////////
        Route::get('report/damaged-asset/summary', 'damaged_asset_summary')->middleware('perm:17')->name('report.damaged-asset-summary');    //////////////////////////
        Route::get('report/damaged-asset/datatable', 'damaged_asset_datatable')->middleware('perm:17')->name('report.damaged-asset-datatable');    //////////////////////////
        Route::get('report/damaged-asset/excel', 'damaged_asset_excel')->middleware('perm:17')->name('report.damaged-asset-excel');    //////////////////////////
        Route::get('report/equipment-movement', 'equipment_movement')->middleware('perm:17')->name('report.equipment-movement');    //////////////////////////
        Route::get('report/equipment-movement/summary', 'equipment_movement_summary')->middleware('perm:17')->name('report.equipment-movement-summary');    //////////////////////////
        Route::get('report/equipment-movement/datatable', 'equipment_movement_datatable')->middleware('perm:17')->name('report.equipment-movement-datatable');    //////////////////////////
        Route::get('report/equipment-movement/excel', 'equipment_movement_excel')->middleware('perm:17')->name('report.equipment-movement-excel');    //////////////////////////
        Route::get('report/monthly-booking', 'monthly_booking')->middleware('perm:17')->name('report.monthly_booking');    //////////////////////////
        Route::get('report/monthly-booking/datatable', 'monthly_booking_datatable')->middleware('perm:17')->name('report.monthly_booking-datatable');    //////////////////////////
        Route::get('report/monthly-booking/excel', 'monthly_booking_excel')->middleware('perm:17')->name('report.monthly_booking-excel');    //////////////////////////
        Route::get('pdf/report/monthly-booking', 'monthly_booking_pdf')->middleware('perm:17')->name('pdf.report-monthly-booking');    //////////////////////////
        Route::get('report/daily-booking', 'daily_booking')->middleware('perm:17')->name('report.daily_booking');    //////////////////////////
        Route::get('report/daily-booking/datatable', 'daily_booking_datatable')->middleware('perm:17')->name('report.daily_booking-datatable');    //////////////////////////
        Route::get('report/daily-booking/excel', 'daily_booking_excel')->middleware('perm:17')->name('report.daily_booking-excel');    //////////////////////////
        Route::get('pdf/report/daily-booking', 'daily_booking_pdf')->middleware('perm:17')->name('pdf.report-daily-booking');    //////////////////////////
        Route::get('report/bill-cancellation', 'bill_cancellation')->middleware('perm:17')->name('report.bill_cancellation');    //////////////////////////
        Route::get('report/bill-cancellation/datatable', 'bill_cancellation_datatable')->middleware('perm:17')->name('report.bill_cancellation-datatable');    //////////////////////////
        Route::get('report/bill-cancellation/excel', 'bill_cancellation_excel')->middleware('perm:17')->name('report.bill_cancellation-excel');    //////////////////////////
        Route::get('pdf/report/bill-cancellation', 'bill_cancellation_pdf')->middleware('perm:17')->name('pdf.report-bill-cancellation');    //////////////////////////
        Route::get('report/view-overview/datatable', 'view_overview_datatable')->middleware('perm:17')->name('report.view-overview-datatable');    //////////////////////////
        Route::get('report/view-overview/excel', 'view_overview_excel')->middleware('perm:17')->name('report.view-overview-excel');    //////////////////////////
        Route::get('report/rent-bill/excel', 'rent_bill_excel')->middleware('perm:17')->name('report.rent-bill-excel');    //////////////////////////
        Route::get('report/move-in/excel', 'move_in_excel')->middleware('perm:17')->name('report.move-in-excel');    //////////////////////////
    });
    Route::controller(SettingController::class)->group(function() {                    //////////////////////////

        Route::get('setting/fine', 'fine')->middleware('perm:21,66')->name('setting.fine');    //////////////////////////
        Route::get('setting/fine/datatable', 'fine_datatable')->middleware('perm:21,66')->name('setting.fine-datatable');    //////////////////////////
        Route::get('setting/fine/{id}', 'fine_edit')->middleware('perm:21,66')->name('setting.fine-edit');    //////////////////////////
        Route::post('user/insert_user_has_branch', 'insert_user_has_branch')->middleware('perm:75')->name('user.insert-user-has-branch');    //////////////////////////
        Route::post('user/insert_user_to_branch', 'insert_user_to_branch')->middleware('perm:75')->name('user.insert-user-has-branch');    //////////////////////////
        Route::post('user/change-position/{user_has_branch_id}', 'change_position')->middleware('perm:75')->name('user.insert-user-has-branch');    //////////////////////////
        // สิทธิ์เริ่มต้นตามตำแหน่ง
        Route::get('user/position-permission/{position_id}', 'position_permission')->middleware('perm:75')->name('user.position-permission');
        Route::get('user/position-permission/{position_id}/defaults', 'position_permission_defaults')->middleware('perm:75')->name('user.position-permission-defaults');
        Route::post('user/position-permission/{position_id}', 'position_permission_update')->middleware('perm:75')->name('user.position-permission-update');
        Route::post('user/{user_id}', 'update_user')->name('user.update-user');    //////////////////////////
        Route::delete('setting/user/{id}', 'delete_user_in_branch')->middleware('perm:75')->name('registration.delete-user-in-branch');    //////////////////////////
        Route::post('setting/fine/update/{id}', 'fine_update')->middleware('perm:21,66')->name('setting.fine-update');    //////////////////////////

        Route::get('setting/manage-bill', 'manage_bill')->middleware('perm:21,60')->name('setting.manage_bill');    //////////////////////////
        Route::get('setting/rental-contract', 'rental_contract')->middleware('perm:21,61')->name('setting.rental_contract');            
        Route::post('setting/manage-bill', 'manage_billSubmit')->middleware('perm:21,60');    //////////////////////////

        Route::get('setting/rental-contract', 'rental_contract')->middleware('perm:21,61')->name('setting.rental_contract');    //////////////////////////
        Route::post('setting/rental-contract', 'rental_contractSubmit')->middleware('perm:21,61,48');    //////////////////////////
        Route::get('setting/rental-contract-en', 'rental_contract_en')->middleware('perm:21,61')->name('setting.rental-contract-en');    //////////////////////////

        Route::get('setting/dorm-info', 'dorm_info')->middleware('perm:21,59')->name('setting.dorm_info');    //////////////////////////
        Route::post('setting/dorm-info/update_branch', 'update_branch')->middleware('perm:21,59')->name('setting.update_branch');    //////////////////////////
        Route::post('setting/dorm-info/ele-3phase', 'dorm_info_ele_3phase')->middleware('perm:21,59')->name('setting.dorm_info_ele_3phase');    // มิเตอร์ไฟ 3 เฟส
        Route::post('setting/dorm-info/project', 'dorm_info_project_save')->middleware('perm:21,59')->name('setting.dorm_info_project_save');    // โครงการ (กลุ่มสาขา) ใช้ตอน export Excel
        Route::post('setting/dorm-info/project/rename/{id}', 'dorm_info_project_rename')->middleware('perm:21,59')->name('setting.dorm_info_project_rename');    // แก้ชื่อโครงการ
        Route::post('setting/dorm-info/project/delete/{id}', 'dorm_info_project_delete')->middleware('perm:21,59')->name('setting.dorm_info_project_delete');    // ลบโครงการ
        Route::get('setting/room-rent', 'room_rent')->middleware('perm:21,64')->name('setting.room_rent');    //////////////////////////
        Route::get('setting/room-rent/datatable', 'room_rent_datatable')->middleware('perm:21,64')->name('setting.room-rent-datatable');    //////////////////////////
        Route::get('setting/room-rent/day/{id}', 'room_rent_day_edit')->middleware('perm:21,64')->name('setting.room-rent-day-edit');    //////////////////////////
        Route::get('setting/room-rent/month/{id}', 'room_rent_month_edit')->middleware('perm:21,64')->name('setting.room-rent-month-edit');    //////////////////////////
        Route::post('setting/room-rent/update/{id}', 'room_rent_update')->middleware('perm:21,64')->name('setting.room-rent-update');    //////////////////////////
        Route::get('setting/room-rent/items', 'room_rent_items')->middleware('perm:21,64')->name('setting.room-rent-items');    //////////////////////////
        Route::post('setting/room-rent/items/store', 'room_rent_item_store')->middleware('perm:21,64')->name('setting.room-rent-item-store');    //////////////////////////
        Route::post('setting/room-rent/items/update/{id}', 'room_rent_item_update')->middleware('perm:21,64')->name('setting.room-rent-item-update');    //////////////////////////
        Route::post('setting/room-rent/items/delete/{id}', 'room_rent_item_delete')->middleware('perm:21,64')->name('setting.room-rent-item-delete');    //////////////////////////

        Route::get('setting/room-layout', 'room_layout')->middleware('perm:21,62')->name('setting.room_layout');    //////////////////////////
        Route::post('insert_all', 'insert_all')->middleware('perm:21,62')->name('setting.insert_all');    //////////////////////////
        ////////////////
        Route::get('setting/room-layout/qr-code', 'room_layout_qr_code')->middleware('perm:21,62')->name('setting.room_layout_qr-code');    //////////////////////////
        Route::get('setting/room-layout/building', 'room_layout_building')->middleware('perm:21,62')->name('setting.room_layout_building');    //////////////////////////
        Route::post('setting/room-layout/building', 'room_layout_building_insert')->middleware('perm:21,62')->name('setting.room_layout_building_insert');    //////////////////////////
        Route::post('setting/room-layout/upload_qr_code', 'upload_qr_code')->middleware('perm:21,62')->name('setting.upload_qr_code');    //////////////////////////
        Route::post('setting/room-layout/update_qr_code', 'update_qr_code')->middleware('perm:21,62')->name('setting.update_qr_code');    //////////////////////////
        Route::delete('setting/room-layout/delete_qr_code/{id}', 'delete_qr_code')->middleware('perm:21,62')->name('setting.delete_qr_code');    //////////////////////////
        Route::delete('setting/room-layout/building/{id}', 'room_layout_building_delete')->middleware('perm:21,62')->name('setting.room_layout_building_delete');    //////////////////////////
        Route::get('setting/room-layout/floor/{building_id}', 'room_layout_floor')->middleware('perm:21,62')->name('setting.room_layout_floor');    //////////////////////////
        Route::post('setting/room-layout/floor', 'room_layout_floor_insert')->middleware('perm:21,62')->name('setting.room_layout_floor_insert');    //////////////////////////
        Route::delete('setting/room-layout/floor/{id}', 'room_layout_floor_delete')->middleware('perm:21,62')->name('setting.room_layout_floor_delete');    //////////////////////////
        Route::get('setting/room-layout/room/{floor_id}', 'room_layout_room')->middleware('perm:21,62')->name('setting.room_layout_room');    //////////////////////////
        Route::post('setting/room-layout/room/all', 'room_layout_room_update')->middleware('perm:21,62')->name('setting.room_layout_room_update');    //////////////////////////
        Route::post('setting/room-layout/room', 'room_layout_room_insert')->middleware('perm:21,62')->name('setting.room_layout_room_insert');    //////////////////////////
        Route::delete('setting/room-layout/room/{id}', 'room_layout_room_delete')->middleware('perm:21,62')->name('setting.room_layout_room_delete');    //////////////////////////
        ////////////////
        Route::get('setting/water-electric-bill', 'water_electric_bill')->middleware('perm:21,63')->name('setting.water_electric_bill');    //////////////////////////
        Route::get('setting/water-electric-bill/datatable', 'water_electric_bill_datatable')->middleware('perm:21,63')->name('setting.water_electric_bill-datatable');    //////////////////////////
        Route::get('setting/water-bill/{id}', 'water_bill_edit')->middleware('perm:21,63')->name('setting.water-bill-edit');    //////////////////////////
        Route::post('setting/water-bill/update/{id}', 'water_bill_update')->middleware('perm:21,63')->name('setting.water-bill-update');    //////////////////////////
        Route::get('setting/electric-bill/{id}', 'electric_bill_edit')->middleware('perm:21,63')->name('setting.electric-bill-edit');    //////////////////////////
        Route::post('setting/electric-bill/update/{id}', 'electric_bill_update')->middleware('perm:21,63')->name('setting.water-electric-bill-update');    //////////////////////////

        Route::get('setting/service-discount', 'service_discount')->middleware('perm:21,65')->name('setting.service_discount');    //////////////////////////
        
        Route::get('setting/service/datatable', 'service_datatable')->middleware('perm:21,65')->name('setting.service-datatable');    //////////////////////////
        Route::get('setting/service/get_service', 'get_service')->middleware('perm:21,65')->name('setting.service-get_service');    //////////////////////////
        Route::get('setting/service/delete_service', 'delete_service')->middleware('perm:21,65')->name('setting.service-delete_service');    //////////////////////////
        Route::post('setting/service/insert', 'service_insert')->middleware('perm:21,65')->name('setting.service-insert');    //////////////////////////
        Route::post('setting/service/update/{id}', 'service_update')->middleware('perm:21,65')->name('setting.service-update');    //////////////////////////
        Route::get('setting/service/room/{id}', 'service_room')->middleware('perm:21,65')->name('setting.service-room');    //////////////////////////
        Route::post('setting/service/room/update', 'service_room_update')->middleware('perm:21,65')->name('setting.service-room-update');    //////////////////////////
        Route::delete('setting/service/delete_on_room', 'service_on_room_delete')->middleware('perm:21,65')->name('setting.service-on-room-delete');    //////////////////////////
        Route::delete('setting/service/delete/{id}', 'service_delete')->middleware('perm:21,65')->name('setting.service-delete');    //////////////////////////

        Route::get('setting/discount/datatable', 'discount_datatable')->middleware('perm:21,65')->name('setting.discount-datatable');    //////////////////////////
        Route::get('setting/discount/get_discount', 'get_discount')->middleware('perm:21,65')->name('setting.discount-get_discount');    //////////////////////////
        Route::get('setting/discount/delete_discount', 'delete_discount')->middleware('perm:21,65')->name('setting.discount-delete_discount');    //////////////////////////
        Route::post('setting/discount/insert', 'discount_insert')->middleware('perm:21,65')->name('setting.discount-insert');    //////////////////////////
        Route::post('setting/discount/update/{id}', 'discount_update')->middleware('perm:21,65')->name('setting.discount-update');    //////////////////////////
        Route::get('setting/discount/room/{id}', 'discount_room')->middleware('perm:21,65')->name('setting.discount-room');    //////////////////////////
        Route::post('setting/discount/room/update', 'discount_room_update')->middleware('perm:21,65')->name('setting.discount-room-update');    //////////////////////////
        Route::delete('setting/discount/delete_on_room', 'discount_on_room_delete')->middleware('perm:21,65')->name('setting.discount-on-room-delete');    //////////////////////////
        Route::delete('setting/discount/delete/{id}', 'discount_delete')->middleware('perm:21,65')->name('setting.discount-delete');    //////////////////////////
        ////////////////
        Route::get('setting/equipments', 'equipments')->middleware('perm:76')->name('setting.equipments');    //////////////////////////
        Route::get('setting/equipments/datatable', 'equipments_datatable')->middleware('perm:76')->name('setting.equipments-datatable');    //////////////////////////
        Route::post('setting/equipments/insert', 'equipments_insert')->middleware('perm:76')->name('setting.equipments-insert');    //////////////////////////
        Route::get('setting/equipments/import/{id}', 'get_form_import')->middleware('perm:76')->name('setting.equipments-edit');    //////////////////////////
        Route::get('setting/equipments/history/{id}', 'get_history')->middleware('perm:76')->name('setting.equipments-history');    //////////////////////////
        Route::get('setting/equipments/{id}', 'equipments_edit')->middleware('perm:76')->name('setting.equipments-edit');    //////////////////////////
        Route::post('setting/equipments/update/{id}', 'equipments_update')->middleware('perm:76')->name('setting.equipments-update');    //////////////////////////
        Route::post('setting/equipments/update_stock/{id}', 'equipments_update_stock')->middleware('perm:76')->name('setting.equipments-update_stock');    //////////////////////////
        Route::delete('setting/equipments/{id}', 'equipments_delete')->middleware('perm:76')->name('setting.equipments-delete');    //////////////////////////
        ////////////////
        Route::get('setting/bank', 'bank')->middleware('perm:21,67')->name('setting.bank');    //////////////////////////
        Route::get('setting/bank/datatable', 'bank_datatable')->middleware('perm:21,67')->name('setting.bank-datatable');    //////////////////////////
        Route::post('setting/bank/insert', 'bank_insert')->middleware('perm:21,67')->name('setting.bank-insert');    //////////////////////////
        Route::get('setting/bank/{id}', 'bank_edit')->middleware('perm:21,67')->name('setting.bank-edit');    //////////////////////////
        Route::post('setting/bank/update/{id}', 'bank_update')->middleware('perm:21,67')->name('setting.bank-update');    //////////////////////////
        Route::delete('setting/bank/{id}', 'bank_delete')->middleware('perm:21,67')->name('setting.bank-delete');    //////////////////////////

        ////////////////
        Route::get('setting/asset', 'asset')->middleware('perm:21,79')->name('setting.asset');    //////////////////////////
        Route::get('setting/asset/datatable', 'asset_datatable')->middleware('perm:21,79')->name('setting.asset-datatable');    //////////////////////////
        Route::post('setting/asset/insert', 'asset_insert')->middleware('perm:21,79')->name('setting.asset-insert');    //////////////////////////
        Route::get('setting/asset/{id}', 'asset_edit')->middleware('perm:21,79')->name('setting.asset-edit');    //////////////////////////
        Route::post('setting/asset/update/{id}', 'asset_update')->middleware('perm:21,79')->name('setting.asset-update');    //////////////////////////
        Route::delete('setting/asset/{id}', 'asset_delete')->middleware('perm:21,79')->name('setting.asset-delete');    //////////////////////////
        ////////////////
        Route::get('setting/blacklist', 'blacklist')->middleware('perm:21,68')->name('setting.blacklist');    //////////////////////////
        Route::get('setting/blacklist/datatable', 'blacklist_datatable')->middleware('perm:21,68')->name('setting.blacklist-datatable');    //////////////////////////
        Route::post('setting/blacklist/insert', 'blacklist_insert')->middleware('perm:21,68')->name('setting.blacklist-insert');    //////////////////////////
        Route::get('setting/blacklist/{id}', 'blacklist_edit')->middleware('perm:21,68')->name('setting.blacklist-edit');    //////////////////////////
        Route::post('setting/blacklist/update', 'blacklist_update')->middleware('perm:21,68')->name('setting.blacklist-update');    //////////////////////////
        Route::delete('setting/blacklist/{id}', 'blacklist_delete')->middleware('perm:21,68')->name('setting.blacklist-delete');    //////////////////////////
        ////////////////
        Route::get('setting/company', 'company')->middleware('perm:21')->name('setting.company');    //////////////////////////
        Route::get('setting/company/datatable', 'company_datatable')->middleware('perm:21')->name('setting.company-datatable');    //////////////////////////
        Route::post('setting/company/insert', 'company_insert')->middleware('perm:21')->name('setting.company-insert');    //////////////////////////
        Route::get('setting/company/{id}', 'company_edit')->middleware('perm:21')->name('setting.company-edit');    //////////////////////////
        Route::post('setting/company/update/{id}', 'company_update')->middleware('perm:21')->name('setting.company-update');    //////////////////////////
        Route::delete('setting/company/{id}', 'company_delete')->middleware('perm:21')->name('setting.company-delete');    //////////////////////////
        ////////////////
        Route::post('analysis/elect/insert-electricity-bill', 'insert_electricity_bill')->middleware('perm:16')->name('analysis.insert-electricity-bill');    //////////////////////////
        Route::post('analysis/water/insert-water-bill', 'insert_water_bill')->middleware('perm:16')->name('analysis.insert-water-bill');    //////////////////////////
        Route::post('analysis/elect/cancel-payment/{id}', 'cancel_electricity_bill')->middleware('perm:16')->name('analysis.cancel-electricity-bill');    // ยกเลิกรายการชำระเงินค่าไฟ
        Route::post('analysis/water/cancel-payment/{id}', 'cancel_water_bill')->middleware('perm:16')->name('analysis.cancel-water-bill');    // ยกเลิกรายการชำระเงินค่าน้ำ

        // Route::get('setting/company', 'company')->middleware('perm:21')->name('setting.company');    //////////////////////////
        // Route::get('setting/company/datatable', 'company_datatable')->middleware('perm:21')->name('setting.company-datatable');    //////////////////////////
        // Route::post('setting/company/insert', 'company_insert')->middleware('perm:21')->name('setting.company-insert');    //////////////////////////
        // Route::get('setting/company/{id}', 'company_edit')->middleware('perm:21')->name('setting.company-edit');    //////////////////////////
        // Route::post('setting/company/update/{id}', 'company_update')->middleware('perm:21')->name('setting.company-update');    //////////////////////////
        // Route::delete('setting/company/{id}', 'company_delete')->middleware('perm:21')->name('setting.company-delete');    //////////////////////////
        // ////////////////
    });
    Route::controller(DashboardController::class)->group(function() {                    //////////////////////////
        Route::get('dashboard', 'index')->middleware('perm:1')->name('dashboard');    ////////////////////////// 
        Route::get('dashboard/datatable', 'datatable')->middleware('perm:1')->name('room.datatable');    //////////////////////////
        Route::get('dashboard/monthly-rent-income', 'monthly_rent_income')->middleware('perm:1')->name('room.monthly-rent-income');    //////////////////////////
        Route::get('dashboard/overdue', 'overdue')->middleware('perm:1')->name('dashboard.overdue');    //////////////////////////
        Route::get('dashboard/overdue/excel', 'overdue_excel')->middleware('perm:1')->name('dashboard.overdue_excel');    //////////////////////////
        Route::get('dashboard/overdue/{id}', 'invoice')->middleware('perm:1')->name('dashboard.invoice');    //////////////////////////
        Route::get('dashboard/{branch_id}', 'index')->name('dashboard');    //////////////////////////
        Route::get('dashboard/bill/{id}/{overdue}', 'detail_invoice')->middleware('perm:1')->name('dashboard.invoice-overdue');    //////////////////////////
    });
    Route::controller(NotificateController::class)->group(function() {                    //////////////////////////
        Route::get('notificate', 'index')->middleware('perm:51')->name('notificate');    ////////////////////////// 
        Route::get('notificate/datatable', 'datatable')->middleware('perm:51')->name('notificate.datatable');    //////////////////////////
        Route::post('notificate', 'store')->name('notificate.store');    //////////////////////////
        Route::get('notificate/overdue', 'overdue')->middleware('perm:51')->name('notificate.overdue');    //////////////////////////
        Route::get('notificate/overdue/{id}', 'invoice')->middleware('perm:51')->name('notificate.invoice');    //////////////////////////
        Route::get('notificate/view/{id}', 'show')->name('notificate.detail');    //////////////////////////
        Route::post('notificate/approve/{id}', 'approve')->name('notificate.approve');    ////////////////////////// ช่างซ่อมอนุมัติ
        Route::post('notificate/complete/{id}', 'complete')->name('notificate.complete');    // ธุระการกดเสร็จสิ้น
        Route::post('notificate/cancel/{id}', 'cancel')->name('notificate.cancel');    // ธุระการกดยกเลิก (คืนสต็อก)
        Route::get('notificate/alerts', 'alerts')->name('notificate.alerts');    // แจ้งเตือนลอยทุกหน้า (ต้องอยู่ก่อน notificate/{branch_id})
        Route::get('notificate/{branch_id}', 'index')->middleware('perm:51')->name('notificate');    //////////////////////////
    });
    Route::controller(PDFController::class)->group(function() {                    //////////////////////////
        // Route::get('pdf', 'index')->name('dashboard');    ////////////////////////// 
        Route::get('pdf/receipt_all/{receipt_id}', 'receipt_all')->name('pdf.receipt');    //////////////////////////
        Route::get('pdf/receipt_all_download/{receipt_id}', 'receipt_all_download')->name('pdf.receipt');    //////////////////////////
        Route::get('pdf/invoice_all/{invoice_id}', 'invoice_all')->name('pdf.invoice');    //////////////////////////
        Route::get('pdf/receipt/{receipt_id}', 'receipt')->name('pdf.receipt');    //////////////////////////
        Route::get('pdf/invoice/{invoice_id}', 'invoice')->name('pdf.invoice');    //////////////////////////
        Route::get('pdf/invoice/move-out/not-yet-recorded/{invoice_id}', 'move_out_not_yet_recorded')->name('pdf.invoice');    //////////////////////////
        Route::get('pdf/invoice/bad-debt/not-yet-recorded/{invoice_id}', 'bad_debt_not_yet_recorded')->name('pdf.bad-debt-not-yet-recorded'); // ใบย้ายออก(ผู้เช่าหนี) ก่อนบันทึก
        Route::get('pdf/overdue/invoice/{room_id}', 'overdue_invoice')->name('pdf.overdue_invoice');    //////////////////////////
        Route::get('pdf/overdue/all', 'overdue_all')->name('pdf.overdue-all');    //////////////////////////
        Route::get('pdf/invoice-many/{invoice_id}', 'invoice_many')->name('pdf.invoice_many');    //////////////////////////
        Route::get('pdf/invoice-bill-all/{invoice_id}', 'invoice_bill')->name('pdf.invoice_bill');    //////////////////////////
        Route::get('pdf/income-expenses-all/{invoice_id}', 'income_expenses_all')->middleware('perm:15')->name('pdf.income_expenses_all');    //////////////////////////
        Route::get('pdf/income-expenses/receipt/{id}', 'receipt_income_expenses')->middleware('perm:15')->name('pdf.income_expenses_receipt');    //////////////////////////
        Route::get('pdf/checkCarPDF/{status}', 'checkCarPDF')->middleware('perm:19')->name('pdf.checkCarPDF');
        Route::get('pdf/report/view-overview', 'report_view_overview')->middleware('perm:17')->name('pdf.report-view-overview');
        Route::get('pdf/report/rent-bill', 'report_rent_bill')->middleware('perm:17')->name('pdf.report-rent-bill');
        Route::get('pdf/report/move-in', 'report_move_in')->middleware('perm:17')->name('pdf.report-move-in');
        Route::get('pdf/report/bad-debt', 'report_bad_debt')->middleware('perm:17')->name('pdf.report-bad-debt');
        Route::get('pdf/report/income', 'report_income')->middleware('perm:17')->name('pdf.report-income');
        Route::get('pdf/report/tax-invoice', 'report_tax_invoice')->middleware('perm:17')->name('pdf.report-tax-invoice');
        Route::get('pdf/report/deposit', 'report_deposit')->middleware('perm:17')->name('pdf.report-deposit');
        Route::get('pdf/report/damaged-asset', 'report_damaged_asset')->middleware('perm:17')->name('pdf.report-damaged-asset');
        Route::get('pdf/report/equipment-movement', 'report_equipment_movement')->middleware('perm:17')->name('pdf.report-equipment-movement');
    });
    Route::controller(RoomController::class)->group(function() {                    //////////////////////////
        Route::get('room', 'index')->middleware('perm:2')->name('room');    //////////////////////////
        Route::get('room/get-expires', 'get_expires')->middleware('perm:2')->name('get-expires');    //////////////////////////
        Route::get('room/get-today-check-in', 'get_today_check_in')->middleware('perm:2')->name('get-today-check-in');    //////////////////////////
        Route::get('room/reserve', 'reserve_form')->middleware('perm:2')->name('reserve');    //////////////////////////
        Route::get('room/reserve/day', 'reserve_day_form')->middleware('perm:2')->name('reserve.day');    //////////////////////////
        Route::get('room/reserve/{room_id}', 'reserve_form')->middleware('perm:2')->name('reserve');    //////////////////////////
        Route::get('room/reserve/day/{room_id}', 'reserve_day_form')->middleware('perm:2')->name('reserve.day');    //////////////////////////
        Route::get('room/booking-channels', 'booking_channel_list')->middleware('perm:2')->name('booking-channel.list');    // รายการช่องทางการจอง (แยกตามสาขา)
        Route::post('room/booking-channel', 'booking_channel_store')->middleware('perm:2')->name('booking-channel.store');    // เพิ่มช่องทางการจอง
        Route::post('room/booking-channel/delete/{id}', 'booking_channel_delete')->middleware('perm:2')->name('booking-channel.delete');    // ลบช่องทางการจอง
        Route::get('room/form-room-rental-contract', 'room_rental_contract_form')->middleware('perm:2')->name('form-room-rental-contract');    //////////////////////////
        Route::get('room/check-in-detail/{occupancy_id}', 'get_check_in_detail')->middleware('perm:2')->name('check-in-detail');    ////////////////////////// (รองรับ ?embed=1 สำหรับฝังใน modal)
        Route::get('room/check-in/{room_id}', 'get_check_in')->middleware('perm:2')->name('check-in');    //////////////////////////
        Route::get('room/walk-in-day/{room_id}', 'get_walk_in_day')->middleware('perm:2')->name('walk-in-day');    ////////////////////////// 
        Route::post('room/walk-in', 'insert_walk_in')->middleware('perm:2')->name('walk-in');    //////////////////////////
        Route::post('room/day-walk-in', 'day_insert_walk_in')->middleware('perm:2')->name('day-walk-in');    //////////////////////////
        Route::post('room/day-check-in/{occupancy_id}', 'day_insert_check_in')->middleware('perm:2')->name('check-in');    //////////////////////////
        Route::post('room/day-check-out/{occupancy_id}', 'day_insert_check_out')->middleware('perm:2')->name('check-out');    //////////////////////////
        Route::post('room/day-reserve', 'day_reserve')->middleware('perm:2')->name('day-reserve');    //////////////////////////
        // Route::post('room/contract/day-check-in', 'day_insert_check_in')->middleware('perm:2')->name('day-check-in');    //////////////////////////
        // Route::post('room/reserve/chec-user', 'reserve_form_check_user')->middleware('perm:2')->name('reserve_form_check_user');    ////////////////////////// 
        
        Route::get('check-date-rent-room/{room_id}', 'check_date_rent_room')->middleware('perm:2')->name('check-date-rent-room');    //////////////////////////
        Route::get('room/get-form-add-renter/{room_id}', 'get_form_add_renter')->middleware('perm:2')->name('get-form-add-renter');    //////////////////////////
        Route::get('room/get-form-add-renter/{room_id}/{renter_id}', 'get_form_add_renter')->middleware('perm:2')->name('get-form-add-renter');    //////////////////////////
        Route::post('room/delete-reserve/{occupancy_id}', 'delete_reserve')->middleware('perm:2')->name('delete-reserve');    //////////////////////////
        Route::post('room/check-in/{occupancy_id}', 'check_in')->middleware('perm:2')->name('room.check-in');    // เช็คอิน (เปลี่ยนสถานะเป็นเข้าพัก ก่อนทำสัญญา)
        Route::post('room/update-reserve/{occupancy_id}', 'update_reserve')->middleware('perm:2')->name('room.update-reserve');    // แก้ไขการจอง
        Route::get('room/check-in-info-view/{occupancy_id}', 'get_check_in_info_view')->middleware('perm:2')->name('room.check-in-info-view');    // คืน HTML ข้อมูลผู้เข้าพักรายวัน (re-render หลังแก้ไข ไม่ refresh)
        Route::get('room/get-deposit', 'get_deposit')->middleware('perm:2')->name('get-deposit');    //////////////////////////
        Route::get('room/get-reservation', 'get_reservation')->middleware('perm:2')->name('get-reservation');    //////////////////////////
        Route::post('room', 'store')->middleware('perm:2')->name('insert');    //////////////////////////
        Route::post('room/move-out-submit', 'move_out_submit')->middleware('perm:2')->name('move-out-submit');    //////////////////////////
        Route::post('room/save-move-out-receipt', 'save_move_out_receipt')->middleware('perm:2')->name('save-move-out-receipt');    //////////////////////////
        Route::post('room/update-deposit-refund', 'update_deposit_refund')->middleware('perm:2')->name('update-deposit-refund');    //////////////////////////
        Route::post('room/payment-receipt-move-out-bill', 'payment_receipt_move_out_bill')->middleware('perm:2')->name('payment-receipt-move-out-bill');    //////////////////////////
        Route::get('room/get-move-out-detail-receipt/{room_id}', 'get_move_out_detail_receipt')->middleware('perm:2')->name('get-move-out-detail-receipt');    //////////////////////////
        Route::get('room/get-move-out-form-receipt/{room_id}', 'get_move_out_form_receipt')->middleware('perm:2')->name('get-move-out-form-receipt');    //////////////////////////
        Route::get('room/get-move-out-detail-bad-debt-bill/{room_id}', 'get_move_out_detail_bad_debt_bill')->middleware('perm:2')->name('get-move-out-detail-bad-debt-bill');    //////////////////////////
        Route::get('room/get-move-out-form-bad-debt-bill/{room_id}', 'get_move_out_form_bad_debt_bill')->middleware('perm:2,43')->name('get-move-out-form-bad-debt-bill');    //////////////////////////
        Route::post('room/save-move-out-bad-debt-bill', 'save_move_out_bad_debt_bill')->middleware('perm:2,43')->name('save-move-out-bad-debt-bill');    //////////////////////////
        Route::post('room/insert_contract', 'insert_contract')->middleware('perm:2')->name('insert_contract');    //////////////////////////
        Route::post('room/receipt', 'insert_receipt')->middleware('perm:2')->name('insert-receipt');    //////////////////////////
        Route::post('room/receipt-rent', 'insert_receipt_rent')->middleware('perm:2')->name('insert-receipt-rent');    // ชำระค่าเช่าห้องแรกเข้า (แยกจากค่าประกัน)
        Route::post('room/insert-initial-bill', 'insert_initial_bill')->middleware('perm:2')->name('insert-receipt');    //////////////////////////
        Route::post('room/save-bill-items', 'save_bill_items')->middleware('perm:2')->name('save-bill-items');    // แท็บสัญญาเช่า: บันทึกรายการบิลแรกเข้า/ค่าประกัน โดยยังไม่ชำระ
        Route::post('room/receipt/all', 'insert_receipt_all')->middleware('perm:2')->name('insert-receipt-all');    //////////////////////////
        Route::post('room/update_contract/{id}', 'update_contract')->middleware('perm:2,47')->name('update_contract');    //////////////////////////
        Route::get('room/get-room-rental-contract/{id}', 'get_room_rental_contract')->middleware('perm:2,46')->name('get_room_rental_contract');    //////////////////////////
        Route::get('room/get-room-rental-move-out/{id}', 'get_room_rental_move_out')->middleware('perm:2')->name('get_room_rental_move_out');    //////////////////////////
        Route::get('room/get-room-current-renter/{id}', 'get_room_current_renter')->name('get_room_current_renter');    // ผู้เช่าปัจจุบันของห้อง (เติมใบเสร็จ รายรับ/รับชำระล่วงหน้า)
        Route::get('room/get-room-rental-reservation/{id}', 'get_room_rental_reservation')->middleware('perm:2')->name('get_room_rental_reservation');    //////////////////////////
        Route::get('room/get-room-detail-contract/{id}', 'get_room_detail_contract')->middleware('perm:2,46')->name('get_room_detail_contract');    //////////////////////////
        Route::get('room/print-rental-contract/{contract_id}', 'print_rental_contract')->middleware('perm:2,46')->name('print_rental_contract');    // พิมพ์สัญญาเช่า (?lang=en = ฉบับอังกฤษ)
        Route::get('room/get-room-form-contract/{id}/{renter_id?}', 'get_room_form_contract')->middleware('perm:2')->name('get_room_form_contract');    // {renter_id} = ผู้เช่าที่เลือกจาก dropdown
        Route::get('room/get-bill/{id}/{month}', 'get_bill')->middleware('perm:2')->name('get_bill');    //////////////////////////
        Route::get('room/get-move-out/{id}', 'get_move_out')->middleware('perm:2')->name('get-move-out');    //////////////////////////
        Route::get('get-districts/{id}', 'get_districts')->name('get-districts');    //////////////////////////
        Route::get('get-subdistricts/{id}', 'get_subdistricts')->name('get-subdistricts');    //////////////////////////
        Route::get('get-zipcode/{id}', 'get_zipcode')->name('get-zipcode');    //////////////////////////
        Route::get('room/renter-lookup', 'renter_lookup')->name('room.renter-lookup');    // ดึงข้อมูลผู้เช่าเดิมจากเลขบัตร (partial room.partials.renter-lookup)
        Route::get('address-search', 'address_search')->name('address-search');    // autocomplete ตำบล/อำเภอ/จังหวัด/รหัสไปรษณีย์ (script กลาง inc_js)
        Route::get('get-floors/{id}', 'get_floors')->name('get-floors');    //////////////////////////
        Route::get('room/selected', 'selected')->middleware('perm:2')->name('room-selected');    //////////////////////////
        Route::get('room/datatable', 'datatable')->middleware('perm:2')->name('room.datatable');    //////////////////////////
        Route::get('room/summary', 'room_summary')->middleware('perm:2')->name('room.summary');    //////////////////////////
        Route::post('room/change_room/{old}/{new}', 'change_room')->middleware('perm:2,42')->name('room.change_room');    //////////////////////////
        Route::post('room/insert-or-update-renter', 'insert_or_update_renter')->middleware('perm:2,58')->name('room.insert_or_update_renter');    //////////////////////////
        Route::get('room/export/excel', 'export_excel')->middleware('perm:2')->name('room.export_excel');    //////////////////////////
        Route::get('room/{id}', 'show')->middleware('perm:2')->name('show');    //////////////////////////
        Route::get('room/asset/{room_id}/{asset_id}', 'get_asset')->middleware('perm:2')->name('room.get_asset');    ////////////////////////// 
        Route::post('room/asset/update_asset', 'update_asset')->middleware('perm:2')->name('room.update_asset');    //////////////////////////
        Route::post('room/asset/update-condition', 'update_asset_condition')->middleware('perm:2')->name('room.update_asset_condition');    // จำสถานะทรัพย์สินในหน้าย้ายออก
        Route::post('room/asset/asset-upload-image-move-out', 'asset_upload_image_move_out')->middleware('perm:2')->name('room.asset-upload-image-move-out');    //////////////////////////
        Route::get('room/set_branch/{branch_id}', 'index')->name('room.set_branch');    //////////////////////////


    });
    Route::controller(MeterController::class)->group(function() {                   //////////////////////////
        Route::get('meter', 'index')->middleware('perm:3')->name('meter');    //////////////////////////
        Route::get('meter/unit-rate/{room_id}', 'unit_rate')->name('meter.unit-rate');    //////////////////////////
        Route::get('meter/get-expenses-water-ele/{room_id}', 'get_expenses_water_ele')->name('meter.get-expenses-water-ele');    //////////////////////////
        Route::get('meter/water/datatable', 'water_datatable')->middleware('perm:3')->name('meter.water-datatable');    //////////////////////////
        Route::get('meter/get-water-meter-unit/{id}', 'get_water_meter_unit')->middleware('perm:3')->name('meter.get-water-meter-unit');    ////////////////////////// 
        Route::get('meter/get-electricity-meter-unit/{id}', 'get_electricity_meter_unit')->middleware('perm:3')->name('meter.get-electricity-meter-unit');    ////////////////////////// 
        Route::post('meter/water_unit', 'water_unit_update')->middleware('perm:3,49')->name('meter.water-unit_update');    //////////////////////////
        Route::post('meter/electricity_unit', 'electricity_unit_update')->middleware('perm:3,50')->name('meter.electricity-unit_update');    //////////////////////////
        Route::post('meter/change-meter/{type}/{id}', 'change_meter')->whereIn('type', ['water', 'electricity'])->middleware('perm:3')->name('meter.water-change-meter');    //////////////////////////
        Route::get('meter/electricity/datatable', 'electricity_datatable')->middleware('perm:3')->name('meter.electricity-datatable');    //////////////////////////
        Route::get('meter/electricity/export/excel', 'electricityExportExcel')->middleware('perm:3')->name('meter.electricity-export-excel');    //////////////////////////
        Route::get('meter/water/export/excel', 'waterExportExcel')->middleware('perm:3')->name('meter.water-export-excel');    //////////////////////////
        Route::get('meter/all/export/excel', 'allExportExcel')->middleware('perm:3')->name('meter.all-export-excel');    //////////////////////////
    });
    Route::controller(RenterController::class)->group(function() {                   //////////////////////////
        Route::get('renter', 'index')->middleware('perm:18,57')->name('renter');    //////////////////////////
        Route::delete('renter/{renter_id}/{room_id}', 'destroy')->middleware('perm:58')->name('renter.destroy');    //////////////////////////
        Route::get('renter/current/datatable', 'current_datatable')->middleware('perm:18,57')->name('renter.current-datatable');    //////////////////////////
        Route::get('renter/old/datatable', 'old_datatable')->middleware('perm:18,57')->name('renter.old-datatable');    //////////////////////////
        Route::get('renter/detail/{room_for_rent_id}', 'detail')->middleware('perm:18,57')->name('renter.detail');    // modal ดูรายละเอียดผู้เช่า
        Route::get('renter/export/excel', 'exportExcel')->middleware('perm:18,57'); 
        Route::get('renter/export/excel-old', 'exportExcelOld')->middleware('perm:18,57'); 
    });
    Route::controller(VehicleController::class)->group(function() {                   //////////////////////////
        Route::get('vehicle', 'index')->middleware('perm:19')->name('vehicle');    //////////////////////////
        Route::post('vehicle/store', 'store')->middleware('perm:19')->name('vehicle.store');
Route::get('vehicle/{id}/images', 'images')->whereNumber('id')->middleware('perm:19')->name('vehicle.images');    // รูปรถ
Route::post('vehicle/{id}/images', 'images_upload')->whereNumber('id')->middleware('perm:19')->name('vehicle.images.upload');
Route::post('vehicle/{id}/images/delete', 'images_delete')->whereNumber('id')->middleware('perm:19')->name('vehicle.images.delete');
        Route::get('vehicle/current/datatable', 'current_datatable')->middleware('perm:19')->name('vehicle.current-datatable');    //////////////////////////
        Route::get('vehicle/old/datatable', 'old_datatable')->middleware('perm:19')->name('vehicle.old-datatable');    //////////////////////////
        Route::get('vehicle/current/export/excel', 'current_export_excel')->middleware('perm:19')->name('vehicle.current-export-excel');    //////////////////////////
        Route::get('vehicle/old/export/excel', 'old_export_excel')->middleware('perm:19')->name('vehicle.old-export-excel');    //////////////////////////
        
    });
    Route::controller(UserController::class)->group(function() {                   //////////////////////////
        Route::get('user', 'index')->middleware('perm:75')->name('user');    //////////////////////////
        Route::get('user/datatable', 'datatable')->middleware('perm:75')->name('user.datatable');    //////////////////////////
        Route::get('user/check-user/{email}', 'check_user')->middleware('perm:75')->name('user.check-user');    //////////////////////////
        Route::get('user/{id}', 'edit')->name('user');    //////////////////////////
        // Route::post('user/{id}', 'update')->name('user.update');    //////////////////////////
        Route::get('user/export/excel', 'exportExcel')->middleware('perm:75')->name('pdf.userPdf'); 
    });
    
    Route::controller(DummyController::class)->group(function() {                   //////////////////////////
        ////////////////
        Route::get('dummy', 'index')->middleware('perm:77')->name('dummy');    //////////////////////////
        Route::get('dummy/datatable', 'datatable')->middleware('perm:77')->name('dummy.datatable');    //////////////////////////
        Route::post('dummy/insert', 'insert')->middleware('perm:77')->name('dummy.insert');    //////////////////////////
        Route::get('dummy/{id}', 'edit')->middleware('perm:77')->name('dummy.edit');    //////////////////////////
        Route::post('dummy/update/{id}', 'update')->middleware('perm:77')->name('dummy.update');    //////////////////////////
        Route::delete('dummy/{id}', 'delete')->middleware('perm:77')->name('dummy.delete');    //////////////////////////
        
        ////////////////
    });
    Route::controller(BillController::class)->group(function() {                    //////////////////////////
        Route::get('bill', 'index')->middleware('perm:4')->name('bill');    //////////////////////////
        Route::get('bill/summary', 'bill_summary')->middleware('perm:4')->name('bill.summary');    //////////////////////////
        Route::get('bill/datatable', 'datatable')->middleware('perm:4')->name('bill.datatable');    //////////////////////////
        Route::get('bill/waiting-for-confirmation', 'waiting_for_confirmation')->middleware('perm:4')->name('bill.waiting-for-confirmation');    //////////////////////////
        Route::get('bill/export/excel', 'export_excel')->middleware('perm:4')->name('bill.export-excel');    //////////////////////////
        Route::get('bill/export/excel-summary', 'export_excel_summary')->middleware('perm:4')->name('bill.export-excel-summary');    //////////////////////////
        Route::post('bill/incomplete_update', 'incomplete_update')->name('bill.incomplete_update');    //////////////////////////
        Route::post('bill/incomplete_save', 'incomplete_save')->middleware('perm:26')->name('bill.incomplete_save');    //////////////////////////
        Route::post('bill/payment_bill', 'payment_bill')->name('bill.payment_bill');    //////////////////////////
        Route::post('bill/cancel', 'cancel')->name('bill.cancel');    //////////////////////////
        Route::get('bill/{id}', 'invoice')->middleware('perm:4,22')->name('bill.invoice');    //////////////////////////
        Route::get('bill/{id}/{overdue}', 'invoice')->middleware('perm:4,22')->name('bill.invoice-overdue');    //////////////////////////
        Route::post('bill/change_status_bill/{id}', 'change_status_bill')->middleware('perm:25')->name('bill.change-status-bill');    //////////////////////////
        Route::post('bill/delete-receipt/{receipt_id}', 'delete_receipt')->name('bill.delete-receipt');    //////////////////////////
        Route::post('bill/cancel-receipt/{receipt_id}', 'cancel_receipt')->name('bill.cancel-receipt');    //////////////////////////
    });
    // แก้ไขหัวบิล ใบแจ้งหนี้ / ใบเสร็จ (partials.bill-head)
    Route::post('bill-head/{type}/{id}', [\App\Http\Controllers\BillHeadController::class, 'update'])
        ->where('type', 'invoice|receipt')->whereNumber('id')->name('bill-head.update');
    Route::controller(AdvanceReceiptController::class)->group(function() {                    //////////////////////////
        Route::get('advance-receipt', 'index')->middleware('perm:78')->name('advance-receipt');    //////////////////////////
        Route::get('advance-receipt/datatable', 'datatable')->middleware('perm:78')->name('advance-receipt.datatable');    //////////////////////////
        Route::get('advance-receipt/{id}', 'invoice')->middleware('perm:78')->name('advance-receipt.invoice');    //////////////////////////
        Route::post('advance-receipt', 'store')->middleware('perm:78')->name('advance-receipt.insert');    //////////////////////////
        Route::post('advance-receipt/cancel', 'cancel')->middleware('perm:78')->name('advance-receipt.cancel');    //////////////////////////
    });
    Route::controller(ApartmentController::class)->group(function() {                    //////////////////////////
        Route::get('apartment', 'index')->name('apartment');    //////////////////////////
        Route::get('apartment/add', 'add')->name('apartment.add');    //////////////////////////
        Route::post('apartment/add', 'store')->name('apartment.insert');    //////////////////////////
        Route::get('apartment/manage', 'manage')->name('apartment.manage');    //////////////////////////
    });
    Route::controller(BuildingController::class)->group(function() {                    //////////////////////////
        Route::get('building', 'index')->name('building');    //////////////////////////
        Route::get('building/add', 'add')->name('building.add');    //////////////////////////
        Route::post('building/add', 'store')->name('building.insert');    //////////////////////////
        Route::get('building/manage', 'manage')->name('building.manage');    //////////////////////////
    });
    Route::controller(BranchController::class)->group(function() {                    //////////////////////////
        Route::get('branch', 'index')->name('branch');    //////////////////////////
        Route::get('branch/add', 'add')->name('branch.add');    //////////////////////////
        Route::post('branch/add', 'store')->name('branch.insert');    //////////////////////////
        Route::get('branch/manage', 'manage')->name('branch.manage');    //////////////////////////
    });
    Route::controller(IncomeExpensesController::class)->group(function() {                    //////////////////////////
        Route::get('income-expenses', 'index')->middleware('perm:15')->name('income-expenses');    //////////////////////////
        Route::get('income-expenses/get-form-add', 'get_form_add')->middleware('perm:15')->name('income-expenses.get-form-add');    //////////////////////////
        Route::get('income-expenses/summary', 'summary_IE')->middleware('perm:15')->name('income-expenses.summary');    //////////////////////////
        Route::post('income-expenses', 'store')->middleware('perm:15')->name('income-expenses.insert');    //////////////////////////
        Route::get('income-expenses/datatable', 'datatable')->middleware('perm:15')->name('income-expenses.datatable');    //////////////////////////
        Route::post('income-expenses/cancel-receipt/{id}', 'cancel_receipt')->middleware('perm:15')->name('income-expenses.cancel-receipt');    //////////////////////////
        Route::get('income-expenses/{id}/edit-income', 'edit_income')->whereNumber('id')->middleware('perm:15')->name('income-expenses.edit-income');      // แก้ไขรายรับที่เพิ่มเอง (ข้อมูลเติมฟอร์ม)
        Route::post('income-expenses/update-income/{id}', 'update_income')->whereNumber('id')->middleware('perm:15')->name('income-expenses.update-income'); // บันทึกการแก้ไขรายรับที่เพิ่มเอง
        Route::post('income-expenses/cancel-bill-receipt/{receipt_id}', 'cancel_bill_receipt')->middleware('perm:15')->name('income-expenses.cancel-bill-receipt');    // ยกเลิกจากการ์ดใบเสร็จ (หน้าต่างแบบบิลค่าเช่า)
// แก้ไขใบเสร็จย้ายออก (แก้รายการบิล + ใบเสร็จเลขเดิม + ยอดรายรับ-รายจ่าย ไม่ต้องชำระใหม่)
Route::get('income-expenses/move-out-receipt/{id}', 'move_out_receipt_form')->middleware('perm:15')->name('income-expenses.move-out-receipt');
Route::post('income-expenses/move-out-receipt/{id}', 'move_out_receipt_update')->middleware('perm:15')->name('income-expenses.move-out-receipt.update');
        // จัดการหมวดหมู่ (ตาราง categorys) — ต้องอยู่ก่อน income-expenses/{id} ไม่งั้น "category" ถูกจับเป็น {id}
        Route::get('income-expenses/category', 'category_list')->middleware('perm:15')->name('income-expenses.category');
        Route::post('income-expenses/category', 'category_save')->middleware('perm:15')->name('income-expenses.category.save');
        Route::post('income-expenses/category/delete/{id}', 'category_delete')->middleware('perm:15')->name('income-expenses.category.delete');
        Route::get('income-expenses/{id}', 'show')->middleware('perm:15')->name('income-expenses.show');    //////////////////////////
        Route::get('income-expenses/export/excel', 'exportExcel')->middleware('perm:15'); 
    });
    Route::get('logout', [AuthController::class, 'logout'])->name('logout');
    // แก้ไขข้อมูลส่วนตัวของผู้ใช้ที่ล็อกอินอยู่ (เมนูผู้ใช้มุมขวาบน) — แก้ได้เฉพาะบัญชีตัวเอง ไม่ต้องใช้สิทธิ์
    Route::post('profile/update', [UserController::class, 'update_profile'])->name('profile.update');

    // Route::post('dashboard/edit_news', [DashboardController::class, 'edit_news'])->name('dashboard.edit_news');    //////////////////////////
    // Route::controller(DashboardController::class)->group(function() {                    //////////////////////////
    //     Route::get('dashboard', 'index')->middleware('perm:1')->name('dashboard');    //////////////////////////
    //     Route::get('change_password', 'change_password_form')->name('change_password_form');    //////////////////////////
    // });

    // Route::get('profile',  [UserController::class, 'profile'])->name('profile');    //////////////////////////
    // Route::get('profile/{id}',  [UserController::class, 'profile'])->name('profile.id');    //////////////////////////
    // // Route::get('profile',  [UserController::class, 'profile'])->name('profile');    //////////////////////////

    // Route::get('user/datatable', [UserController::class, 'datatable'])->name('user.datatable');    //////////////////////////
    // Route::resource('user', UserController::class);                         //////////////////////////
    // Route::controller(UserController::class)->group(function() {     
    //     Route::post('edit_news/{id}', 'edit_news')->name('edit_news');    //////////////////////////
    //     Route::post('edit_news', 'edit_news')->name('edit_news');    //////////////////////////               //////////////////////////
    //     Route::post('change_password', 'change_password')->name('change_password');    //////////////////////////
    //     Route::get('check_password', 'check_password')->name('check_password');    //////////////////////////
    //     Route::post('user/import_excel_user', 'import_excel_user')->name('user.import_excel_user');    //////////////////////////
    //     Route::post('user/{id}', 'update')->name('user.update');    //////////////////////////
    //     Route::get('user-page', 'index')->name('user');    //////////////////////////
    // });

    Route::controller(ExportExcelController::class)->group(function() {                    //////////////////////////
        Route::get('export-excel/import-excel-user', 'user_detail')->middleware('perm:75')->name('export-excel.import_excel_user');    //////////////////////////
        Route::get('export-excel/import-excel-user-leave', 'user_leave')->middleware('perm:75')->name('export-excel.import_excel_user_leave');    //////////////////////////
        Route::get('export-excel-page', 'index')->middleware('perm:75')->name('export-excel');    //////////////////////////
    });


/////////////// Ajax ////////////////
Route::get('change_date_format/{date}', [UserController::class, 'ChangeDateFormat'])->name('change_date_format');    //////////////////////////

});
