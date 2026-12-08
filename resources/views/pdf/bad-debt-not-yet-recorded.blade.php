{{-- ใบย้ายออก(ผู้เช่าหนี) (ยังไม่กดบันทึกย้ายออก) — PDFController::bad_debt_not_yet_recorded — โครงหน้าอยู่ที่ pdf/move-out-sheet
     รายการหักเงินประกัน = บิลหนี้สูญ (RentBill type 5) ที่จะถูกคัดลอกเป็นใบเสร็จผู้เช่าหนี (type 5) ตอนกดบันทึก --}}
@include('pdf.move-out-sheet', [
    'doc_title'         => 'ใบย้ายออก(ผู้เช่าหนี)',
    'receive_lists'     => [@$receipt_rent_room_not_deducted],
    'deduct_lists'      => [@$receipt_rent_room_deducted, @$invoice_bad_debt],
    'summary_pos_label' => 'หอพักได้รับเงินประกัน',
    'summary_neg_label' => 'หนี้สูญ',
    'doc_date'          => date('d/m/Y'),
    'remark'            => null,
])
