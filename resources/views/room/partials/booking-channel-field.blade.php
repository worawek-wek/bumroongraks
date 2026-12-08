@php
    // รายการช่องทางการจอง (แยกตามสาขา) — ดึงจาก DB, มี fallback query เผื่อ controller ไม่ได้ส่งมา
    $bc_list = (isset($booking_channels) && $booking_channels !== null)
        ? $booking_channels
        : \App\Models\BookingChannel::where('ref_branch_id', session('branch_id'))->orderBy('id')->get();
    $bc_selected = $selected_channel ?? 'จองโดยตรงกับที่พัก';
    $bc_names = $bc_list->pluck('name')->toArray();
@endphp

<select name="booking_channel" id="booking_channel" class="form-control" required>
    {{-- เผื่อค่าที่บันทึกไว้เดิมไม่มีในรายการปัจจุบัน จะได้ไม่หาย --}}
    @if (!empty($bc_selected) && !in_array($bc_selected, $bc_names))
        <option value="{{ $bc_selected }}" selected>{{ $bc_selected }}</option>
    @endif
    @foreach ($bc_list as $bc)
        <option value="{{ $bc->name }}" {{ $bc_selected == $bc->name ? 'selected' : '' }}>{{ $bc->name }}</option>
    @endforeach
</select>
<a href="javascript:void(0)" class="d-inline-block mt-1 text-primary" style="font-size: 0.85rem;"
   data-bs-toggle="modal" data-bs-target="#bookingChannelModal">
    <i class="ti ti-edit"></i> ตั้งค่ารายการช่องทางการจอง
</a>

{{-- Modal จัดการรายการช่องทางการจอง --}}
<div class="modal fade" id="bookingChannelModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content rounded-0">
            <div class="modal-header rounded-0">
                <h5 class="modal-title">ตั้งค่ารายการช่องทางการจอง</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <b class="text-black">รายการช่องทางการจอง</b>
                    <button type="button" class="btn btn-sm btn-primary" id="bcAddBtn">
                        <i class="ti ti-plus"></i> เพิ่มรายการ
                    </button>
                </div>

                {{-- แถวเพิ่มรายการ (ซ่อนไว้จนกดปุ่มเพิ่ม) --}}
                <div id="bcAddRow" class="d-none mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <input type="text" id="bcNewName" class="form-control" placeholder="กรอกชื่อรายการ" maxlength="225" autocomplete="off">
                        <button type="button" class="btn btn-outline-secondary" id="bcCancelBtn">ยกเลิก</button>
                        <button type="button" class="btn btn-warning text-white" id="bcSaveBtn">บันทึก</button>
                    </div>
                    <div class="text-danger small mt-1 d-none" id="bcAddError"></div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered mb-0">
                        <thead>
                            <tr class="text-center" style="background-color:#f5f5f5;">
                                <th>รายการ</th>
                                <th style="width:120px;">การกระทำ</th>
                            </tr>
                        </thead>
                        <tbody id="bcTableBody">
                            <tr><td colspan="2" class="text-center text-muted py-4">กำลังโหลด...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function initBookingChannelManager() {
    // partial นี้ถูก include ก่อน inc_js — ต้องรอ window.jQuery ก่อน bind (ดู memory: partial-script-before-jquery)
    if (!window.jQuery) { return setTimeout(initBookingChannelManager, 50); }
    var $ = window.jQuery;

    var BC_TOKEN   = '{{ csrf_token() }}';
    var BC_LIST    = '{{ route('booking-channel.list') }}';
    var BC_STORE   = '{{ route('booking-channel.store') }}';
    var BC_DELETE  = '{{ url('room/booking-channel/delete') }}';

    function bcEscape(s) {
        return $('<div>').text(s == null ? '' : s).html();
    }

    // สร้าง <option> ของ select ใหม่จากรายการล่าสุด โดยพยายามคงค่าที่เลือกไว้เดิม
    function bcRebuildSelect(channels) {
        var $sel = $('#booking_channel');
        var current = $sel.val();
        var names = channels.map(function (c) { return c.name; });
        $sel.empty();
        if (current && names.indexOf(current) === -1) {
            $sel.append($('<option>').val(current).text(current).prop('selected', true));
        }
        channels.forEach(function (c) {
            var $opt = $('<option>').val(c.name).text(c.name);
            if (c.name === current) { $opt.prop('selected', true); }
            $sel.append($opt);
        });
    }

    function bcRenderTable(channels) {
        var $body = $('#bcTableBody');
        $body.empty();
        if (!channels.length) {
            $body.append('<tr><td colspan="2" class="text-center text-muted py-4">ไม่มีข้อมูลรายการ</td></tr>');
            return;
        }
        channels.forEach(function (c) {
            var $tr = $('<tr>');
            $tr.append($('<td>').text(c.name));
            var $act = $('<td class="text-center">');
            var $del = $('<button type="button" class="btn btn-sm btn-outline-danger">')
                        .html('<i class="ti ti-trash"></i>')
                        .attr('data-id', c.id)
                        .attr('data-name', c.name);
            $act.append($del);
            $tr.append($act);
            $body.append($tr);
        });
    }

    function bcLoad() {
        return $.getJSON(BC_LIST).done(function (channels) {
            bcRenderTable(channels);
            bcRebuildSelect(channels);
        });
    }

    $(function () {
        // ย้าย modal ไปไว้ท้าย <body> เลี่ยงปัญหา backdrop/z-index จากการที่ modal ซ้อนอยู่ในฟอร์ม
        var $modal = $('#bookingChannelModal');
        if ($modal.length && !$modal.data('bc-relocated')) {
            $modal.data('bc-relocated', true).appendTo(document.body);
        }

        // โหลดรายการทุกครั้งที่เปิด modal
        $('#bookingChannelModal').on('shown.bs.modal', function () {
            $('#bcAddRow').addClass('d-none');
            $('#bcAddError').addClass('d-none').text('');
            bcLoad();
        });

        $('#bcAddBtn').on('click', function () {
            $('#bcAddRow').removeClass('d-none');
            $('#bcNewName').val('').focus();
            $('#bcAddError').addClass('d-none').text('');
        });

        $('#bcCancelBtn').on('click', function () {
            $('#bcAddRow').addClass('d-none');
            $('#bcNewName').val('');
            $('#bcAddError').addClass('d-none').text('');
        });

        function bcSave() {
            var name = $.trim($('#bcNewName').val());
            if (!name) {
                $('#bcAddError').removeClass('d-none').text('กรุณากรอกชื่อรายการ');
                return;
            }
            $('#bcSaveBtn').prop('disabled', true);
            $.ajax({
                url: BC_STORE,
                method: 'POST',
                data: { _token: BC_TOKEN, name: name },
                dataType: 'json'
            }).done(function () {
                $('#bcNewName').val('');
                $('#bcAddRow').addClass('d-none');
                bcLoad();
            }).fail(function (xhr) {
                var msg = 'บันทึกไม่สำเร็จ';
                if (xhr.responseJSON && xhr.responseJSON.message) { msg = xhr.responseJSON.message; }
                $('#bcAddError').removeClass('d-none').text(msg);
            }).always(function () {
                $('#bcSaveBtn').prop('disabled', false);
            });
        }

        $('#bcSaveBtn').on('click', bcSave);
        $('#bcNewName').on('keypress', function (e) {
            if (e.which === 13) { e.preventDefault(); bcSave(); }
        });

        // ลบรายการ (delegated เพราะแถวถูกสร้างแบบ dynamic)
        $('#bcTableBody').on('click', 'button[data-id]', function () {
            var id = $(this).data('id');
            var name = $(this).data('name');
            Swal.fire({
                title: 'ยืนยันการลบ?',
                text: 'คุณต้องการลบ "' + name + '" หรือไม่?',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก',
                showDenyButton: false
            }).then(function (result) {
                if (!result.isConfirmed) { return; }
                $.ajax({
                    url: BC_DELETE + '/' + id,
                    method: 'POST',
                    data: { _token: BC_TOKEN },
                    dataType: 'json'
                }).done(function () {
                    bcLoad();
                }).fail(function () {
                    Swal.fire({ title: 'ลบไม่สำเร็จ', icon: 'error', confirmButtonText: 'ตกลง' });
                });
            });
        });
    });
})();
</script>
