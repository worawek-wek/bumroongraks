{{-- ใบย้ายออก (ยังไม่กดบันทึกย้ายออก) — PDFController::move_out_not_yet_recorded — โครงหน้าอยู่ที่ pdf/move-out-sheet
     $receipt_bad_debt_* ในไฟล์นี้ = ใบเสร็จย้ายออก type 4 (ชื่อตัวแปรเดิม) --}}
@include('pdf.move-out-sheet', [
    'doc_title'         => 'ใบย้ายออก',
    'receive_lists'     => [@$receipt_rent_room_not_deducted, @$receipt_bad_debt_not_deducted],
    'deduct_lists'      => [@$receipt_rent_room_deducted, @$receipt_bad_debt_deducted],
    'summary_pos_label' => 'ยอดเงินประกันคืนผู้เช่า',
    'summary_neg_label' => 'เก็บเงินผู้เช่าเพิ่ม',
    'doc_date'          => date('d/m/Y'),
    'remark'            => null,
])
