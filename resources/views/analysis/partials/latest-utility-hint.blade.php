{{-- รายการชำระค่าน้ำ/ไฟล่าสุดของเดือนที่เลือก (AnalysisController::latestUtilityPayment) — ฟอร์มเติมเลขชุดนี้ไว้ให้ แก้ไขได้
     เปลี่ยนเดือน → loadLatestUtility() ดึงของเดือนใหม่มาเติมแทน (เดือนนั้นไม่มีรายการ = ฟอร์มว่าง) --}}
<div class="alert alert-secondary py-2 px-3 small mb-4 latest-utility-hint" @if(empty($latest)) style="display:none" @endif>
    <i class="ti ti-history me-1"></i>รายการล่าสุดของเดือนนี้:
    <span class="latest-date">{{ !empty($latest) ? \Carbon\Carbon::parse($latest->payment_date)->format('d/m/Y') : '' }}</span>
    · <span class="latest-unit">{{ !empty($latest) ? number_format((float) $latest->use_unit) : '' }}</span> หน่วย
    · <span class="latest-amount">{{ !empty($latest) ? number_format((float) $latest->amount, 2) : '' }}</span> บาท
    <span class="text-muted">(เติมในฟอร์มให้แล้ว แก้ไขได้)</span>
</div>
<script>
    // เติมฟอร์ม (หน่วย / ยอดเงิน) + แถบ "รายการล่าสุด" ตามรายการล่าสุดของเดือนที่เลือก (input name="month")
    window.loadLatestUtility = function (url, formSelector) {
        var $form = $(formSelector);
        var $hint = $form.find('.latest-utility-hint');
        $.get(url, { month: $('input[name="month"]').val() }, function (row) {
            if (!row || !row.payment_date) row = null; // เดือนนั้นไม่มีรายการ (server ส่ง {} มา)
            $form.find('[name=use_unit]').val(row ? row.use_unit : '');
            $form.find('[name=amount]').val(row ? row.amount : '');
            if (!row) { $hint.hide(); return; }
            $hint.find('.latest-date').text(row.payment_date);
            $hint.find('.latest-unit').text(Number(row.use_unit || 0).toLocaleString());
            $hint.find('.latest-amount').text(Number(row.amount || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            $hint.show();
        });
    };
    // หลังบันทึกสำเร็จ: ล้างฟอร์ม แต่คงเลขที่เพิ่งบันทึก (กลายเป็นรายการล่าสุด) ไว้ในฟอร์มและแถบ "รายการล่าสุด"
    window.keepLatestUtility = function (formSelector) {
        var $form = $(formSelector);
        var unit = $form.find('[name=use_unit]').val();
        var amount = $form.find('[name=amount]').val();
        var date = $form.find('[name=payment_date]').val();
        $form[0].reset();
        $form.find('[name=use_unit]').val(unit);
        $form.find('[name=amount]').val(amount);
        var $hint = $form.find('.latest-utility-hint');
        $hint.find('.latest-date').text(date);
        $hint.find('.latest-unit').text(Number(String(unit).replace(/,/g, '') || 0).toLocaleString());
        $hint.find('.latest-amount').text(Number(String(amount).replace(/,/g, '') || 0).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $hint.show();
    };
</script>
