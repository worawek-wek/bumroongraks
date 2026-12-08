{{-- ใบย้ายออก(ผู้เช่าหนี) (บันทึกแล้ว) — PDFController::invoice (type 7, move_out_type 2) — โครงหน้าอยู่ที่ pdf/move-out-sheet --}}
@include('pdf.move-out-sheet', [
    'doc_title'         => 'ใบย้ายออก(ผู้เช่าหนี)',
    'receive_lists'     => [@$receipt_rent_room_not_deducted],
    'deduct_lists'      => [@$receipt_rent_room_deducted, @$receipt_bad_debt_deducted],
    'summary_pos_label' => 'หอพักได้รับเงินประกัน',
    'summary_neg_label' => 'หนี้สูญ',
    'doc_date'          => date('d/m/Y', strtotime($invoice_contract->created_at)),
    'remark'            => (string) @$invoice->receipt[0]->remark,
])
