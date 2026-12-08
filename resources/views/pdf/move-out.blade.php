{{-- ใบย้ายออก (บันทึกแล้ว) — PDFController::invoice (type 7, move_out_type 1) — โครงหน้าอยู่ที่ pdf/move-out-sheet --}}
@include('pdf.move-out-sheet', [
    'doc_title'         => 'ใบย้ายออก',
    'receive_lists'     => [@$receipt_rent_room_not_deducted, @$receipt_move_out_not_deducted],
    'deduct_lists'      => [@$receipt_rent_room_deducted, @$receipt_move_out_deducted],
    'summary_pos_label' => 'ยอดเงินประกันคืนผู้เช่า',
    'summary_neg_label' => 'เก็บเงินผู้เช่าเพิ่ม',
    'doc_date'          => date('d/m/Y', strtotime($invoice_contract->created_at)),
    'remark'            => (string) @$invoice->receipt[0]->remark,
])
