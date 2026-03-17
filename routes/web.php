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
Route::middleware('auth')->group(function() {
    Route::controller(Controller::class)->group(function() {                    //////////////////////////
        Route::get('get-summary-menu', 'get_summary_menu')->name('get-summary-menu');    //////////////////////////
    });
    Route::controller(AnalysisController::class)->group(function() {                    //////////////////////////
        Route::get('analysis/monthly-rent', 'monthly_rent')->name('analysis.monthly-rent');    //////////////////////////
        Route::get('analysis/income-expense', 'income_expense')->name('analysis.income-expense');    //////////////////////////
        Route::get('analysis/income-expense/income', 'income')->name('analysis.income');    //////////////////////////
        Route::get('analysis/income-expense/get-income', 'get_income')->name('analysis.get-income');    //////////////////////////
        Route::get('analysis/income-expense/get-expense', 'get_expense')->name('analysis.get-expense');    //////////////////////////
        Route::get('analysis/water', 'water')->name('analysis.water');    //////////////////////////
        Route::get('analysis/water/calculate-income-expense', 'calculate_water_income_expense')->name('analysis.water.calculate-income-expense');    //////////////////////////
        Route::get('analysis/water/calculate-water-usage', 'calculate_water_usage')->name('analysis.water.calculate-water-usage');    //////////////////////////
        Route::get('analysis/water/calculate-water-profit-loss', 'calculate_water_profit_loss')->name('analysis.water.calculate-water-profit-loss');    //////////////////////////
        Route::get('analysis/water/water-expenses', 'water_expenses')->name('analysis.water.water-expenses');    //////////////////////////
        Route::get('analysis/water/renter-income-baht', 'water_renter_income_baht')->name('analysis.water.renter-income-baht');    //////////////////////////
        Route::get('analysis/water/water-usage-unit', 'water_usage_unit')->name('analysis.water-usage-unit');    //////////////////////////
        Route::get('analysis/elect', 'elect')->name('analysis.elect');    //////////////////////////
        Route::get('analysis/elect/calculate-income-expense', 'calculate_ele_income_expense')->name('analysis.ele.calculate-income-expense');    //////////////////////////
        Route::get('analysis/elect/calculate-ele-usage', 'calculate_ele_usage')->name('analysis.ele.calculate-ele-usage');    //////////////////////////
        Route::get('analysis/elect/calculate-ele-profit-loss', 'calculate_ele_profit_loss')->name('analysis.elect.calculate-ele-profit-loss');    //////////////////////////
        Route::get('analysis/elect/electricity-expenses', 'electricity_expenses')->name('analysis.elect.electricity-expenses');    //////////////////////////
        Route::get('analysis/elect/renter-income-baht', 'renter_income_baht')->name('analysis.elect.renter-income-baht');    //////////////////////////
        Route::get('analysis/elect/electricity-usage-unit', 'electricity_usage_unit')->name('analysis.electricity-usage-unit');    //////////////////////////
        Route::get('analysis/meter', 'meter')->name('analysis.meter');    //////////////////////////
        Route::get('analysis/meter/get-room-floor', 'get_room_floor')->name('analysis.meter.get-room-floor');    //////////////////////////
        Route::get('analysis/tenants', 'tenants')->name('analysis.tenants');    //////////////////////////
        Route::get('analysis/tenants/move-in-out', 'move_in_out')->name('analysis.tenants.move-in-out');    //////////////////////////
    });

    Route::controller(AuditController::class)->group(function() {                   //////////////////////////
        Route::get('audit', 'index')->name('audit');    //////////////////////////
        
        Route::get('audit/invoice/datatable', 'invoice_datatable')->name('audit.invoice-datatable');    //////////////////////////
        Route::get('audit/receipt/datatable', 'receipt_datatable')->name('audit.receipt-datatable');    //////////////////////////
        Route::get('audit/invoice/export/excel', 'invoice_export_excel')->name('audit.current-export-excel');    //////////////////////////
        Route::get('audit/receipt/export/excel', 'receipt_export_excel')->name('audit.receipt-export-excel');    //////////////////////////
        
        ////////////////
    });
    Route::controller(ReportController::class)->group(function() {                    //////////////////////////
        Route::get('report/view-overview', 'view_overview')->name('report.view_overview');    //////////////////////////
        Route::get('report/rent-bill', 'rent_bill')->name('report.rent_bill');    //////////////////////////
        Route::get('report/rent-bill/datatable', 'rent_bill_datatable')->name('report.rent-bill-datatable');    //////////////////////////
        Route::get('report/rent-bill/summary', 'rent_bill_summary')->name('report.rent-bill-summary');    //////////////////////////
        Route::get('report/move-in', 'move_in')->name('report.move_in');    //////////////////////////
        Route::get('report/move-in/datatable', 'move_in_datatable')->name('report.move-in-datatable');    //////////////////////////
        Route::get('report/move-out/datatable', 'move_out_datatable')->name('report.move-out-datatable');    //////////////////////////
        Route::get('report/move-out', 'move_out')->name('report.move_out');    //////////////////////////
        Route::get('report/bad-debt', 'badDebt')->name('report.bad_debt');    //////////////////////////
        Route::get('report/bad-debt/datatable', 'badDebt_datatable')->name('report.bad-debt-datatable');    //////////////////////////
        Route::get('report/bad-debt/export/excel', 'badDebt_export_excel')->name('room.export_excel');    //////////////////////////
        Route::get('report/monthly-booking', 'monthly_booking')->name('report.monthly_booking');    //////////////////////////
        Route::get('report/monthly-booking/datatable', 'monthly_booking_datatable')->name('report.monthly_booking-datatable');    //////////////////////////
        Route::get('report/monthly-booking/excel', 'monthly_booking_excel')->name('report.monthly_booking-excel');    //////////////////////////
        Route::get('report/view-overview/datatable', 'view_overview_datatable')->name('report.view-overview-datatable');    //////////////////////////
        Route::get('report/view-overview/excel', 'view_overview_excel')->name('report.view-overview-excel');    //////////////////////////
        Route::get('report/rent-bill/excel', 'rent_bill_excel')->name('report.rent-bill-excel');    //////////////////////////
        Route::get('report/move-in/excel', 'move_in_excel')->name('report.move-in-excel');    //////////////////////////
    });
    Route::controller(SettingController::class)->group(function() {                    //////////////////////////

        Route::get('setting/fine', 'fine')->name('setting.fine');    //////////////////////////
        Route::get('setting/fine/datatable', 'fine_datatable')->name('setting.fine-datatable');    //////////////////////////
        Route::get('setting/fine/{id}', 'fine_edit')->name('setting.fine-edit');    //////////////////////////
        Route::post('user/insert_user_has_branch', 'insert_user_has_branch')->name('user.insert-user-has-branch');    //////////////////////////
        Route::post('user/insert_user_to_branch', 'insert_user_to_branch')->name('user.insert-user-has-branch');    //////////////////////////
        Route::post('user/change-position/{user_has_branch_id}', 'change_position')->name('user.insert-user-has-branch');    //////////////////////////
        Route::post('user/{user_id}', 'update_user')->name('user.update-user');    //////////////////////////
        Route::delete('setting/user/{id}', 'delete_user_in_branch')->name('registration.delete-user-in-branch');    //////////////////////////
        Route::post('setting/fine/update/{id}', 'fine_update')->name('setting.fine-update');    //////////////////////////

        Route::get('setting/manage-bill', 'manage_bill')->name('setting.manage_bill');    //////////////////////////
        Route::get('setting/rental-contract', 'rental_contract')->name('setting.rental_contract');            
        Route::post('setting/manage-bill', 'manage_billSubmit');    //////////////////////////

        Route::get('setting/rental-contract', 'rental_contract')->name('setting.rental_contract');    //////////////////////////
        Route::post('setting/rental-contract', 'rental_contractSubmit');    //////////////////////////
        Route::get('setting/rental-contract-en', 'rental_contract_en')->name('setting.rental-contract-en');    //////////////////////////

        Route::get('setting/dorm-info', 'dorm_info')->name('setting.dorm_info');    //////////////////////////
        Route::post('setting/dorm-info/update_branch', 'update_branch')->name('setting.update_branch');    //////////////////////////
        Route::get('setting/room-rent', 'room_rent')->name('setting.room_rent');    //////////////////////////
        Route::get('setting/room-rent/datatable', 'room_rent_datatable')->name('setting.room-rent-datatable');    //////////////////////////
        Route::get('setting/room-rent/day/{id}', 'room_rent_day_edit')->name('setting.room-rent-day-edit');    //////////////////////////
        Route::get('setting/room-rent/month/{id}', 'room_rent_month_edit')->name('setting.room-rent-month-edit');    //////////////////////////
        Route::post('setting/room-rent/update/{id}', 'room_rent_update')->name('setting.room-rent-update');    //////////////////////////

        Route::get('setting/room-layout', 'room_layout')->name('setting.room_layout');    //////////////////////////
        Route::post('insert_all', 'insert_all')->name('setting.insert_all');    //////////////////////////
        ////////////////
        Route::get('setting/room-layout/qr-code', 'room_layout_qr_code')->name('setting.room_layout_qr-code');    //////////////////////////
        Route::get('setting/room-layout/building', 'room_layout_building')->name('setting.room_layout_building');    //////////////////////////
        Route::post('setting/room-layout/building', 'room_layout_building_insert')->name('setting.room_layout_building_insert');    //////////////////////////
        Route::post('setting/room-layout/upload_qr_code', 'upload_qr_code')->name('setting.upload_qr_code');    //////////////////////////
        Route::post('setting/room-layout/update_qr_code', 'update_qr_code')->name('setting.update_qr_code');    //////////////////////////
        Route::delete('setting/room-layout/delete_qr_code/{id}', 'delete_qr_code')->name('setting.delete_qr_code');    //////////////////////////
        Route::delete('setting/room-layout/building/{id}', 'room_layout_building_delete')->name('setting.room_layout_building_delete');    //////////////////////////
        Route::get('setting/room-layout/floor/{building_id}', 'room_layout_floor')->name('setting.room_layout_floor');    //////////////////////////
        Route::post('setting/room-layout/floor', 'room_layout_floor_insert')->name('setting.room_layout_floor_insert');    //////////////////////////
        Route::delete('setting/room-layout/floor/{id}', 'room_layout_floor_delete')->name('setting.room_layout_floor_delete');    //////////////////////////
        Route::get('setting/room-layout/room/{floor_id}', 'room_layout_room')->name('setting.room_layout_room');    //////////////////////////
        Route::post('setting/room-layout/room/all', 'room_layout_room_update')->name('setting.room_layout_room_update');    //////////////////////////
        Route::post('setting/room-layout/room', 'room_layout_room_insert')->name('setting.room_layout_room_insert');    //////////////////////////
        Route::delete('setting/room-layout/room/{id}', 'room_layout_room_delete')->name('setting.room_layout_room_delete');    //////////////////////////
        ////////////////
        Route::get('setting/water-electric-bill', 'water_electric_bill')->name('setting.water_electric_bill');    //////////////////////////
        Route::get('setting/water-electric-bill/datatable', 'water_electric_bill_datatable')->name('setting.water_electric_bill-datatable');    //////////////////////////
        Route::get('setting/water-bill/{id}', 'water_bill_edit')->name('setting.water-bill-edit');    //////////////////////////
        Route::post('setting/water-bill/update/{id}', 'water_bill_update')->name('setting.water-bill-update');    //////////////////////////
        Route::get('setting/electric-bill/{id}', 'electric_bill_edit')->name('setting.electric-bill-edit');    //////////////////////////
        Route::post('setting/electric-bill/update/{id}', 'electric_bill_update')->name('setting.water-electric-bill-update');    //////////////////////////

        Route::get('setting/service-discount', 'service_discount')->name('setting.service_discount');    //////////////////////////
        
        Route::get('setting/service/datatable', 'service_datatable')->name('setting.service-datatable');    //////////////////////////
        Route::get('setting/service/get_service', 'get_service')->name('setting.service-get_service');    //////////////////////////
        Route::get('setting/service/delete_service', 'delete_service')->name('setting.service-delete_service');    //////////////////////////
        Route::post('setting/service/insert', 'service_insert')->name('setting.service-insert');    //////////////////////////
        Route::post('setting/service/update/{id}', 'service_update')->name('setting.service-update');    //////////////////////////
        Route::get('setting/service/room/{id}', 'service_room')->name('setting.service-room');    //////////////////////////
        Route::post('setting/service/room/update', 'service_room_update')->name('setting.service-room-update');    //////////////////////////
        Route::delete('setting/service/delete_on_room', 'service_on_room_delete')->name('setting.service-on-room-delete');    //////////////////////////
        Route::delete('setting/service/delete/{id}', 'service_delete')->name('setting.service-delete');    //////////////////////////

        Route::get('setting/discount/datatable', 'discount_datatable')->name('setting.discount-datatable');    //////////////////////////
        Route::get('setting/discount/get_discount', 'get_discount')->name('setting.discount-get_discount');    //////////////////////////
        Route::get('setting/discount/delete_discount', 'delete_discount')->name('setting.discount-delete_discount');    //////////////////////////
        Route::post('setting/discount/insert', 'discount_insert')->name('setting.discount-insert');    //////////////////////////
        Route::post('setting/discount/update/{id}', 'discount_update')->name('setting.discount-update');    //////////////////////////
        Route::get('setting/discount/room/{id}', 'discount_room')->name('setting.discount-room');    //////////////////////////
        Route::post('setting/discount/room/update', 'discount_room_update')->name('setting.discount-room-update');    //////////////////////////
        Route::delete('setting/discount/delete_on_room', 'discount_on_room_delete')->name('setting.discount-on-room-delete');    //////////////////////////
        Route::delete('setting/discount/delete/{id}', 'discount_delete')->name('setting.discount-delete');    //////////////////////////
        ////////////////
        Route::get('setting/equipments', 'equipments')->name('setting.equipments');    //////////////////////////
        Route::get('setting/equipments/datatable', 'equipments_datatable')->name('setting.equipments-datatable');    //////////////////////////
        Route::post('setting/equipments/insert', 'equipments_insert')->name('setting.equipments-insert');    //////////////////////////
        Route::get('setting/equipments/import/{id}', 'get_form_import')->name('setting.equipments-edit');    //////////////////////////
        Route::get('setting/equipments/history/{id}', 'get_history')->name('setting.equipments-history');    //////////////////////////
        Route::get('setting/equipments/{id}', 'equipments_edit')->name('setting.equipments-edit');    //////////////////////////
        Route::post('setting/equipments/update/{id}', 'equipments_update')->name('setting.equipments-update');    //////////////////////////
        Route::post('setting/equipments/update_stock/{id}', 'equipments_update_stock')->name('setting.equipments-update_stock');    //////////////////////////
        Route::delete('setting/equipments/{id}', 'equipments_delete')->name('setting.equipments-delete');    //////////////////////////
        ////////////////
        Route::get('setting/bank', 'bank')->name('setting.bank');    //////////////////////////
        Route::get('setting/bank/datatable', 'bank_datatable')->name('setting.bank-datatable');    //////////////////////////
        Route::post('setting/bank/insert', 'bank_insert')->name('setting.bank-insert');    //////////////////////////
        Route::get('setting/bank/{id}', 'bank_edit')->name('setting.bank-edit');    //////////////////////////
        Route::post('setting/bank/update/{id}', 'bank_update')->name('setting.bank-update');    //////////////////////////
        Route::delete('setting/bank/{id}', 'bank_delete')->name('setting.bank-delete');    //////////////////////////

        ////////////////
        Route::get('setting/asset', 'asset')->name('setting.asset');    //////////////////////////
        Route::get('setting/asset/datatable', 'asset_datatable')->name('setting.asset-datatable');    //////////////////////////
        Route::post('setting/asset/insert', 'asset_insert')->name('setting.asset-insert');    //////////////////////////
        Route::get('setting/asset/{id}', 'asset_edit')->name('setting.asset-edit');    //////////////////////////
        Route::post('setting/asset/update/{id}', 'asset_update')->name('setting.asset-update');    //////////////////////////
        Route::delete('setting/asset/{id}', 'asset_delete')->name('setting.asset-delete');    //////////////////////////
        ////////////////
        Route::get('setting/blacklist', 'blacklist')->name('setting.blacklist');    //////////////////////////
        Route::get('setting/blacklist/datatable', 'blacklist_datatable')->name('setting.blacklist-datatable');    //////////////////////////
        Route::post('setting/blacklist/insert', 'blacklist_insert')->name('setting.blacklist-insert');    //////////////////////////
        Route::get('setting/blacklist/{id}', 'blacklist_edit')->name('setting.blacklist-edit');    //////////////////////////
        Route::post('setting/blacklist/update', 'blacklist_update')->name('setting.blacklist-update');    //////////////////////////
        Route::delete('setting/blacklist/{id}', 'blacklist_delete')->name('setting.blacklist-delete');    //////////////////////////
        ////////////////
        Route::get('setting/company', 'company')->name('setting.company');    //////////////////////////
        Route::get('setting/company/datatable', 'company_datatable')->name('setting.company-datatable');    //////////////////////////
        Route::post('setting/company/insert', 'company_insert')->name('setting.company-insert');    //////////////////////////
        Route::get('setting/company/{id}', 'company_edit')->name('setting.company-edit');    //////////////////////////
        Route::post('setting/company/update/{id}', 'company_update')->name('setting.company-update');    //////////////////////////
        Route::delete('setting/company/{id}', 'company_delete')->name('setting.company-delete');    //////////////////////////
        ////////////////
        Route::post('analysis/elect/insert-electricity-bill', 'insert_electricity_bill')->name('analysis.insert-electricity-bill');    //////////////////////////
        Route::post('analysis/water/insert-water-bill', 'insert_water_bill')->name('analysis.insert-water-bill');    //////////////////////////

        // Route::get('setting/company', 'company')->name('setting.company');    //////////////////////////
        // Route::get('setting/company/datatable', 'company_datatable')->name('setting.company-datatable');    //////////////////////////
        // Route::post('setting/company/insert', 'company_insert')->name('setting.company-insert');    //////////////////////////
        // Route::get('setting/company/{id}', 'company_edit')->name('setting.company-edit');    //////////////////////////
        // Route::post('setting/company/update/{id}', 'company_update')->name('setting.company-update');    //////////////////////////
        // Route::delete('setting/company/{id}', 'company_delete')->name('setting.company-delete');    //////////////////////////
        // ////////////////
    });
    Route::controller(DashboardController::class)->group(function() {                    //////////////////////////
        Route::get('dashboard', 'index')->name('dashboard');    ////////////////////////// 
        Route::get('dashboard/datatable', 'datatable')->name('room.datatable');    //////////////////////////
        Route::get('dashboard/monthly-rent-income', 'monthly_rent_income')->name('room.monthly-rent-income');    //////////////////////////
        Route::get('dashboard/overdue', 'overdue')->name('dashboard.overdue');    //////////////////////////
        Route::get('dashboard/overdue/{id}', 'invoice')->name('dashboard.invoice');    //////////////////////////
        Route::get('dashboard/{branch_id}', 'index')->name('dashboard');    //////////////////////////
        Route::get('dashboard/bill/{id}/{overdue}', 'detail_invoice')->name('dashboard.invoice-overdue');    //////////////////////////
    });
    Route::controller(NotificateController::class)->group(function() {                    //////////////////////////
        Route::get('notificate', 'index')->name('notificate');    ////////////////////////// 
        Route::get('notificate/datatable', 'datatable')->name('notificate.datatable');    //////////////////////////
        Route::post('notificate', 'store')->name('notificate.store');    //////////////////////////
        Route::get('notificate/overdue', 'overdue')->name('notificate.overdue');    //////////////////////////
        Route::get('notificate/overdue/{id}', 'invoice')->name('notificate.invoice');    //////////////////////////
        Route::get('notificate/view/{id}', 'show')->name('notificate.detail');    //////////////////////////
        Route::post('notificate/approve/{id}', 'approve')->name('notificate.approve');    //////////////////////////
        Route::get('notificate/{branch_id}', 'index')->name('notificate');    //////////////////////////
    });
    Route::controller(PDFController::class)->group(function() {                    //////////////////////////
        // Route::get('pdf', 'index')->name('dashboard');    ////////////////////////// 
        Route::get('pdf/receipt_all/{receipt_id}', 'receipt_all')->name('pdf.receipt');    //////////////////////////
        Route::get('pdf/receipt_all_download/{receipt_id}', 'receipt_all_download')->name('pdf.receipt');    //////////////////////////
        Route::get('pdf/invoice_all/{invoice_id}', 'invoice_all')->name('pdf.invoice');    //////////////////////////
        Route::get('pdf/receipt/{receipt_id}', 'receipt')->name('pdf.receipt');    //////////////////////////
        Route::get('pdf/invoice/{invoice_id}', 'invoice')->name('pdf.invoice');    //////////////////////////
        Route::get('pdf/invoice/move-out/not-yet-recorded/{invoice_id}', 'move_out_not_yet_recorded')->name('pdf.invoice');    //////////////////////////
        Route::get('pdf/overdue/invoice/{room_id}', 'overdue_invoice')->name('pdf.overdue_invoice');    //////////////////////////
        Route::get('pdf/invoice-many/{invoice_id}', 'invoice_many')->name('pdf.invoice_many');    //////////////////////////
        Route::get('pdf/invoice-bill-all/{invoice_id}', 'invoice_bill')->name('pdf.invoice_bill');    //////////////////////////
        Route::get('pdf/income-expenses-all/{invoice_id}', 'income_expenses_all')->name('pdf.income_expenses_all');    //////////////////////////
        Route::get('pdf/checkCarPDF/{status}', 'checkCarPDF')->name('pdf.checkCarPDF');
        Route::get('pdf/report/monthly-booking', 'report_monthly_booking')->name('pdf.report-monthly-booking');
        Route::get('pdf/report/view-overview', 'report_view_overview')->name('pdf.report-view-overview');
        Route::get('pdf/report/rent-bill', 'report_rent_bill')->name('pdf.report-rent-bill');
        Route::get('pdf/report/move-in', 'report_move_in')->name('pdf.report-move-in');
        Route::get('pdf/report/bad-debt', 'report_bad_debt')->name('pdf.report-bad-debt');
    });
    Route::controller(RoomController::class)->group(function() {                    //////////////////////////
        Route::get('room', 'index')->name('room');    //////////////////////////
        Route::get('room/get-expires', 'get_expires')->name('get-expires');    //////////////////////////
        Route::get('room/reserve', 'reserve_form')->name('reserve');    //////////////////////////
        Route::get('room/reserve/day', 'reserve_day_form')->name('reserve.day');    //////////////////////////
        Route::get('room/reserve/{room_id}', 'reserve_form')->name('reserve');    //////////////////////////
        Route::get('room/reserve/day/{room_id}', 'reserve_day_form')->name('reserve.day');    //////////////////////////
        Route::get('room/form-room-rental-contract', 'room_rental_contract_form')->name('form-room-rental-contract');    //////////////////////////
        Route::get('room/check-in-detail/{occupancy_id}', 'get_check_in_detail')->name('check-in-detail');    //////////////////////////
        Route::get('room/check-in/{room_id}', 'get_check_in')->name('check-in');    //////////////////////////
        Route::get('room/walk-in-day/{room_id}', 'get_walk_in_day')->name('walk-in-day');    ////////////////////////// 
        Route::post('room/walk-in', 'insert_walk_in')->name('walk-in');    //////////////////////////
        Route::post('room/day-walk-in', 'day_insert_walk_in')->name('day-walk-in');    //////////////////////////
        Route::post('room/day-check-in/{occupancy_id}', 'day_insert_check_in')->name('check-in');    //////////////////////////
        Route::post('room/day-check-out/{occupancy_id}', 'day_insert_check_out')->name('check-out');    //////////////////////////
        Route::post('room/day-reserve', 'day_reserve')->name('day-reserve');    //////////////////////////
        // Route::post('room/contract/day-check-in', 'day_insert_check_in')->name('day-check-in');    //////////////////////////
        // Route::post('room/reserve/chec-user', 'reserve_form_check_user')->name('reserve_form_check_user');    ////////////////////////// 
        
        Route::get('check-date-rent-room/{room_id}', 'check_date_rent_room')->name('check-date-rent-room');    //////////////////////////
        Route::get('room/get-form-add-renter/{room_id}', 'get_form_add_renter')->name('get-form-add-renter');    //////////////////////////
        Route::get('room/get-form-add-renter/{room_id}/{renter_id}', 'get_form_add_renter')->name('get-form-add-renter');    //////////////////////////
        Route::post('room/delete-reserve/{occupancy_id}', 'delete_reserve')->name('delete-reserve');    //////////////////////////
        Route::get('room/get-deposit', 'get_deposit')->name('get-deposit');    //////////////////////////
        Route::get('room/get-reservation', 'get_reservation')->name('get-reservation');    //////////////////////////
        Route::post('room', 'store')->name('insert');    //////////////////////////
        Route::post('room/move-out-submit', 'move_out_submit')->name('move-out-submit');    //////////////////////////
        Route::post('room/save-move-out-receipt', 'save_move_out_receipt')->name('save-move-out-receipt');    //////////////////////////
        Route::post('room/update-deposit-refund', 'update_deposit_refund')->name('update-deposit-refund');    //////////////////////////
        Route::post('room/payment-receipt-move-out-bill', 'payment_receipt_move_out_bill')->name('payment-receipt-move-out-bill');    //////////////////////////
        Route::get('room/get-move-out-detail-receipt/{room_id}', 'get_move_out_detail_receipt')->name('get-move-out-detail-receipt');    //////////////////////////
        Route::get('room/get-move-out-form-receipt/{room_id}', 'get_move_out_form_receipt')->name('get-move-out-form-receipt');    //////////////////////////
        Route::post('room/insert_contract', 'insert_contract')->name('insert_contract');    //////////////////////////
        Route::post('room/receipt', 'insert_receipt')->name('insert-receipt');    //////////////////////////
        Route::post('room/receipt/all', 'insert_receipt_all')->name('insert-receipt-all');    //////////////////////////
        Route::post('room/update_contract/{id}', 'update_contract')->name('update_contract');    //////////////////////////
        Route::get('room/get-room-rental-contract/{id}', 'get_room_rental_contract')->name('get_room_rental_contract');    //////////////////////////
        Route::get('room/get-room-rental-move-out/{id}', 'get_room_rental_move_out')->name('get_room_rental_move_out');    //////////////////////////
        Route::get('room/get-room-rental-reservation/{id}', 'get_room_rental_reservation')->name('get_room_rental_reservation');    //////////////////////////
        Route::get('room/get-room-detail-contract/{id}', 'get_room_detail_contract')->name('get_room_detail_contract');    //////////////////////////
        Route::get('room/get-room-form-contract/{id}', 'get_room_form_contract')->name('get_room_form_contract');    //////////////////////////
        Route::get('room/get-bill/{id}/{month}', 'get_bill')->name('get_bill');    //////////////////////////
        Route::get('room/get-move-out/{id}', 'get_move_out')->name('get-move-out');    //////////////////////////
        Route::get('get-districts/{id}', 'get_districts')->name('get-districts');    //////////////////////////
        Route::get('get-subdistricts/{id}', 'get_subdistricts')->name('get-subdistricts');    //////////////////////////
        Route::get('get-zipcode/{id}', 'get_zipcode')->name('get-zipcode');    //////////////////////////
        Route::get('get-floors/{id}', 'get_floors')->name('get-floors');    //////////////////////////
        Route::get('room/selected', 'selected')->name('room-selected');    //////////////////////////
        Route::get('room/datatable', 'datatable')->name('room.datatable');    //////////////////////////
        Route::get('room/summary', 'room_summary')->name('room.summary');    //////////////////////////
        Route::post('room/change_room/{old}/{new}', 'change_room')->name('room.change_room');    //////////////////////////
        Route::post('room/insert-or-update-renter', 'insert_or_update_renter')->name('room.insert_or_update_renter');    //////////////////////////
        Route::get('room/export/excel', 'export_excel')->name('room.export_excel');    //////////////////////////
        Route::get('room/{id}', 'show')->name('show');    //////////////////////////
        Route::get('room/asset/{room_id}/{asset_id}', 'get_asset')->name('room.get_asset');    ////////////////////////// 
        Route::post('room/asset/update_asset', 'update_asset')->name('room.update_asset');    //////////////////////////
        Route::post('room/asset/asset-upload-image-move-out', 'asset_upload_image_move_out')->name('room.asset-upload-image-move-out');    //////////////////////////
        Route::get('room/set_branch/{branch_id}', 'index')->name('room.set_branch');    //////////////////////////


    });
    Route::controller(MeterController::class)->group(function() {                   //////////////////////////
        Route::get('meter', 'index')->name('meter');    //////////////////////////
        Route::get('meter/unit-rate/{room_id}', 'unit_rate')->name('meter.unit-rate');    //////////////////////////
        Route::get('meter/get-expenses-water-ele/{room_id}', 'get_expenses_water_ele')->name('meter.get-expenses-water-ele');    //////////////////////////
        Route::get('meter/water/datatable', 'water_datatable')->name('meter.water-datatable');    //////////////////////////
        Route::get('meter/get-water-meter-unit/{id}', 'get_water_meter_unit')->name('meter.get-water-meter-unit');    ////////////////////////// 
        Route::get('meter/get-electricity-meter-unit/{id}', 'get_electricity_meter_unit')->name('meter.get-electricity-meter-unit');    ////////////////////////// 
        Route::post('meter/water_unit', 'water_unit_update')->name('meter.water-unit_update');    //////////////////////////
        Route::post('meter/electricity_unit', 'electricity_unit_update')->name('meter.electricity-unit_update');    //////////////////////////
        Route::post('meter/change-meter/water/{id}', 'change_meter')->name('meter.water-change-meter');    //////////////////////////
        Route::get('meter/electricity/datatable', 'electricity_datatable')->name('meter.electricity-datatable');    //////////////////////////
        Route::get('meter/electricity/export/excel', 'electricityExportExcel')->name('meter.electricity-export-excel');    //////////////////////////
        Route::get('meter/water/export/excel', 'waterExportExcel')->name('meter.water-export-excel');    //////////////////////////
        Route::get('meter/all/export/excel', 'allExportExcel')->name('meter.all-export-excel');    //////////////////////////
    });
    Route::controller(RenterController::class)->group(function() {                   //////////////////////////
        Route::get('renter', 'index')->name('renter');    //////////////////////////
        Route::delete('renter/{renter_id}/{room_id}', 'destroy')->name('renter.destroy');    //////////////////////////
        Route::get('renter/current/datatable', 'current_datatable')->name('renter.current-datatable');    //////////////////////////
        Route::get('renter/old/datatable', 'old_datatable')->name('renter.old-datatable');    //////////////////////////
        Route::get('renter/export/excel', 'exportExcel'); 
        Route::get('renter/export/excel-old', 'exportExcelOld'); 
    });
    Route::controller(VehicleController::class)->group(function() {                   //////////////////////////
        Route::get('vehicle', 'index')->name('vehicle');    //////////////////////////
        Route::get('vehicle/current/datatable', 'current_datatable')->name('vehicle.current-datatable');    //////////////////////////
        Route::get('vehicle/old/datatable', 'old_datatable')->name('vehicle.old-datatable');    //////////////////////////
        Route::get('vehicle/current/export/excel', 'current_export_excel')->name('vehicle.current-export-excel');    //////////////////////////
        Route::get('vehicle/old/export/excel', 'old_export_excel')->name('vehicle.old-export-excel');    //////////////////////////
        
    });
    Route::controller(UserController::class)->group(function() {                   //////////////////////////
        Route::get('user', 'index')->name('user');    //////////////////////////
        Route::get('user/datatable', 'datatable')->name('user.datatable');    //////////////////////////
        Route::get('user/check-user/{email}', 'check_user')->name('user.check-user');    //////////////////////////
        Route::get('user/{id}', 'edit')->name('user');    //////////////////////////
        // Route::post('user/{id}', 'update')->name('user.update');    //////////////////////////
        Route::get('user/export/excel', 'exportExcel')->name('pdf.userPdf'); 
    });
    
    Route::controller(DummyController::class)->group(function() {                   //////////////////////////
        ////////////////
        Route::get('dummy', 'index')->name('dummy');    //////////////////////////
        Route::get('dummy/datatable', 'datatable')->name('dummy.datatable');    //////////////////////////
        Route::post('dummy/insert', 'insert')->name('dummy.insert');    //////////////////////////
        Route::get('dummy/{id}', 'edit')->name('dummy.edit');    //////////////////////////
        Route::post('dummy/update/{id}', 'update')->name('dummy.update');    //////////////////////////
        Route::delete('dummy/{id}', 'delete')->name('dummy.delete');    //////////////////////////
        
        ////////////////
    });
    Route::controller(BillController::class)->group(function() {                    //////////////////////////
        Route::get('bill', 'index')->name('bill');    //////////////////////////
        Route::get('bill/summary', 'bill_summary')->name('bill.summary');    //////////////////////////
        Route::get('bill/datatable', 'datatable')->name('bill.datatable');    //////////////////////////
        Route::get('bill/waiting-for-confirmation', 'waiting_for_confirmation')->name('bill.waiting-for-confirmation');    //////////////////////////
        Route::get('bill/export/excel', 'export_excel')->name('bill.export-excel');    //////////////////////////
        Route::get('bill/export/excel-summary', 'export_excel_summary')->name('bill.export-excel-summary');    //////////////////////////
        Route::post('bill/incomplete_update', 'incomplete_update')->name('bill.incomplete_update');    //////////////////////////
        Route::post('bill/payment_bill', 'payment_bill')->name('bill.payment_bill');    //////////////////////////
        Route::post('bill/cancel', 'cancel')->name('bill.cancel');    //////////////////////////
        Route::get('bill/{id}', 'invoice')->name('bill.invoice');    //////////////////////////
        Route::get('bill/{id}/{overdue}', 'invoice')->name('bill.invoice-overdue');    //////////////////////////
        Route::post('bill/change_status_bill/{id}', 'change_status_bill')->name('bill.change-status-bill');    //////////////////////////
        Route::post('bill/delete-receipt/{receipt_id}', 'delete_receipt')->name('bill.delete-receipt');    //////////////////////////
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
        Route::get('income-expenses', 'index')->name('income-expenses');    //////////////////////////
        Route::get('income-expenses/get-form-add', 'get_form_add')->name('income-expenses.get-form-add');    //////////////////////////
        Route::get('income-expenses/summary', 'summary_IE')->name('income-expenses.summary');    //////////////////////////
        Route::post('income-expenses', 'store')->name('income-expenses.insert');    //////////////////////////
        Route::get('income-expenses/datatable', 'datatable')->name('income-expenses.datatable');    //////////////////////////
        Route::get('income-expenses/{id}', 'show')->name('income-expenses.show');    //////////////////////////
        Route::get('income-expenses/export/excel', 'exportExcel'); 
    });
    Route::get('logout', [AuthController::class, 'logout'])->name('logout');

    // Route::post('dashboard/edit_news', [DashboardController::class, 'edit_news'])->name('dashboard.edit_news');    //////////////////////////
    // Route::controller(DashboardController::class)->group(function() {                    //////////////////////////
    //     Route::get('dashboard', 'index')->name('dashboard');    //////////////////////////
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
        Route::get('export-excel/import-excel-user', 'user_detail')->name('export-excel.import_excel_user');    //////////////////////////
        Route::get('export-excel/import-excel-user-leave', 'user_leave')->name('export-excel.import_excel_user_leave');    //////////////////////////
        Route::get('export-excel-page', 'index')->name('export-excel');    //////////////////////////
    });


/////////////// Ajax ////////////////
Route::get('change_date_format/{date}', [UserController::class, 'ChangeDateFormat'])->name('change_date_format');    //////////////////////////

});
