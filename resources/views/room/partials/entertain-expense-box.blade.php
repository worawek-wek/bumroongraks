{{-- ===== ใบเสร็จค่าเอ็นเตอร์เทน (รายจ่ายของห้อง) — ใช้ในฟอร์มจองรายวัน / เข้าพักรายวัน =====
     กดปุ่ม "เพิ่มใบเสร็จค่าเอ็นเตอร์เทน" → แสดงฟอร์มชำระเงิน ; ปิด = ช่องทั้งหมดถูก disabled (ไม่ส่ง/ไม่ validate)
     ใช้ได้เฉพาะเช่ารายวัน "ห้องเดียว" (ฟอร์มนับห้องที่เลือก + server ตรวจใน validateEntertain)
     ส่งไปพร้อมฟอร์มหลัก → RoomController::createEntertainExpense สร้างรายจ่าย (income_expenses type 2) + ใบเสร็จ
     รายการ "ค่าเอ็นเตอร์เทน ห้อง {ชื่อห้อง}" ผูกห้อง entertain_room_id (ห้องของหน้านี้ / ห้องแรกที่เลือก)
     ต้องการ: $bank, $room_id
     สคริปต์เป็น vanilla JS (partial อยู่ก่อน inc_js → $ ยังไม่มี) --}}
@php
    // ห้ามใช้ $room — ฟอร์มมี @foreach ($floor->room as $room) ทับค่าไว้ก่อน include
    $ent_room_name = !empty($room_id) ? optional(\App\Models\Room::find($room_id))->name : null;
@endphp
<div class="m-4 mt-4 entertain-box" style="border: 1px solid #dbdbdb;border-radius: 5px;">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom p-2" style="background-color: #fdf2f8;">
        <h5 class="mb-0">
            <i class="tf-icons ti ti-glass-full" style="font-size: 25px;vertical-align: baseline;color:#db2777;"></i>
            ค่าเอ็นเตอร์เทน <small class="text-muted fs-6">(รายจ่าย)</small>
        </h5>
        <button type="button" class="btn btn-sm entertain-toggle" style="background:#db2777;color:#fff;">
            <i class="ti ti-plus me-1"></i><span>เพิ่มใบเสร็จค่าเอ็นเตอร์เทน</span>
        </button>
    </div>
    {{-- ใช้ได้เฉพาะเช่ารายวัน "ห้องเดียว" — สคริปต์ด้านล่างนับห้องที่เลือก (แถว room[id][rent_room_day] จาก room/selected) --}}
    <div class="entertain-single-note text-muted small px-3 py-2" style="display:none;">
        <i class="ti ti-info-circle me-1"></i>เพิ่มใบเสร็จค่าเอ็นเตอร์เทนได้เฉพาะการเช่ารายวันห้องเดียวเท่านั้น (เลือกห้องให้เหลือ 1 ห้อง)
    </div>

    <div class="entertain-body row g-3 p-4 pt-3" style="display:none;">
        <input type="hidden" name="entertain_enabled" value="1" disabled>
        <input type="hidden" name="entertain_room_id" value="{{ $room_id ?? '' }}" disabled>

        <div class="col-sm-6">
            <label class="form-label">รายการ</label>
            {{-- พิมพ์แก้ได้ → entertain_title (ว่าง = server ใช้ "ค่าเอ็นเตอร์เทน ห้อง {ชื่อห้อง}") --}}
            <input type="text" name="entertain_title" class="form-control" maxlength="255" value="ค่าเอ็นเตอร์เทน{{ $ent_room_name ? ' ห้อง '.$ent_room_name : '' }}" disabled>
        </div>
        <div class="col-sm-3">
            <label class="form-label">จำนวนเงิน (บาท)</label> <small class="text-muted">(ตามค่าเช่าห้อง)</small>
            {{-- แก้ไม่ได้ — ตามค่าเช่าห้องรวม (#grand_total) เสมอ ; ใช้ readonly (ไม่ใช่ disabled) เพื่อให้ยังส่งค่าไป / server ใช้ rent_room_day เป็นหลักอีกชั้น --}}
            <input type="number" name="entertain_amount" class="form-control" step="0.01" placeholder="0.00" readonly tabindex="-1" style="background-color: #fff;" disabled>
        </div>
        <div class="col-sm-3">
            <label class="form-label">วันที่ชำระเงิน</label><span class="text-danger"> *</span>
            <input type="text" name="entertain_payment_date" class="form-control datepicker" autocomplete="off" value="{{ date('d/m/Y') }}" required disabled>
        </div>

        <div class="col-sm-12">
            <label class="form-label d-block">วิธีการชำระเงิน</label>
            <div class="form-check form-check-inline">
                <input name="entertain_payment_channel" class="form-check-input entertain-channel" type="radio" id="entertain_ch1" value="1" checked disabled>
                <label class="form-check-label" for="entertain_ch1">เงินสด</label>
            </div>
            <div class="form-check form-check-inline">
                <input name="entertain_payment_channel" class="form-check-input entertain-channel" type="radio" id="entertain_ch2" value="2" disabled>
                <label class="form-check-label" for="entertain_ch2">โอนเงิน</label>
            </div>
            <div class="form-check form-check-inline">
                <input name="entertain_payment_channel" class="form-check-input entertain-channel" type="radio" id="entertain_ch3" value="3" disabled>
                <label class="form-check-label" for="entertain_ch3">บัตรเครดิต</label>
            </div>
            <div class="form-check form-check-inline">
                <input name="entertain_payment_channel" class="form-check-input entertain-channel" type="radio" id="entertain_ch4" value="4" disabled>
                <label class="form-check-label" for="entertain_ch4">Agoda</label>
            </div>
            <div class="form-check form-check-inline">
                <input name="entertain_payment_channel" class="form-check-input entertain-channel" type="radio" id="entertain_ch5" value="5" disabled>
                <label class="form-check-label" for="entertain_ch5">Expedia</label>
            </div>
            <div class="form-check form-check-inline">
                <input name="entertain_payment_channel" class="form-check-input entertain-channel" type="radio" id="entertain_ch6" value="6" disabled>
                <label class="form-check-label" for="entertain_ch6">Airbnb</label>
            </div>
        </div>

        <div class="col-sm-6 entertain-bank" style="display:none;">
            <label class="form-label">เลือกบัญชีธนาคาร</label>
            <select name="entertain_ref_bank_id" class="form-select" disabled>
                @foreach ($bank ?? [] as $r_bank)
                    <option value="{{ $r_bank->id }}">{{ $r_bank->bank.' '.$r_bank->bank_account_name }}</option>
                @endforeach
            </select>
        </div>
        {{-- ชื่อมี evidence_of_money_transfer → ได้พรีวิวสลิป + บังคับแนบ (โอน/บัตร) จากสคริปต์กลางใน inc_js --}}
        <div class="col-sm-10 entertain-slip" style="display:none;">
            <label class="form-label">แนบหลักฐานการโอน / สลิปบัตรเครดิต<span class="text-danger"> *</span></label>
            <input type="file" name="entertain_evidence_of_money_transfer" class="form-control" accept="image/*" disabled>
        </div>

        <div class="col-sm-12">
            <label class="form-label">หมายเหตุการชำระเงิน</label>
            <textarea name="entertain_remark" class="form-control" rows="2" placeholder="หมายเหตุ" disabled></textarea>
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__entertainBoxBound) { return; }
        window.__entertainBoxBound = true;

        function channelOf(box) {
            var r = box.querySelector('.entertain-channel:checked');
            return r ? r.value : '1';
        }

        // ซ่อน/แสดง ช่องธนาคาร + สลิป ตามช่องทาง (ช่องที่ซ่อน = disabled ไม่ส่งไป)
        function syncChannel(box) {
            var open = box.classList.contains('entertain-open');
            var ch = channelOf(box);
            var bank = box.querySelector('.entertain-bank');
            var slip = box.querySelector('.entertain-slip');
            bank.style.display = open && ch === '2' ? '' : 'none';
            var needSlip = ch === '2' || ch === '3' || ch === '4' || ch === '5' || ch === '6'; // โอนเงิน / บัตรเครดิต / Agoda / Expedia / Airbnb ต้องแนบหลักฐาน
            slip.style.display = open && needSlip ? '' : 'none';
            bank.querySelector('select').disabled = !(open && ch === '2');
            slip.querySelector('input').disabled = !(open && needSlip);
            if (window.syncSlipRequired) { window.syncSlipRequired(); }
        }

        function setOpen(box, open) {
            box.classList.toggle('entertain-open', open);
            box.querySelector('.entertain-body').style.display = open ? '' : 'none';
            box.querySelectorAll('.entertain-body input, .entertain-body textarea, .entertain-body select').forEach(function (el) {
                if (el.readOnly && !el.name) { return; } // ช่องแสดงชื่อรายการ
                el.disabled = !open;
            });
            var btn = box.querySelector('.entertain-toggle');
            btn.querySelector('span').textContent = open ? 'ไม่เพิ่มค่าเอ็นเตอร์เทน' : 'เพิ่มใบเสร็จค่าเอ็นเตอร์เทน';
            btn.querySelector('i').className = (open ? 'ti ti-x' : 'ti ti-plus') + ' me-1';
            btn.style.background = open ? '#6b7280' : '#db2777';
            syncChannel(box);
            if (open) {
                syncDefaultAmount(box);
            }
        }

        // ===== จำนวนเงิน = "ค่าเช่าห้องรวม (บาท)" (#grand_total ของฟอร์มเดียวกัน) เสมอ — ผู้ใช้แก้ไม่ได้ =====
        //   #grand_total ถูกตั้งค่าด้วย .val() ของหน้า (ไม่มี event) → ตรวจซ้ำทุก 500ms ระหว่างฟอร์มเปิดอยู่
        function grandTotalOf(box) {
            var form = box.closest('form');
            var el = (form && form.querySelector('#grand_total')) || document.getElementById('grand_total');
            if (!el) { return null; }
            var num = parseFloat(String(el.value).replace(/,/g, ''));
            return isNaN(num) ? null : num;
        }
        function syncDefaultAmount(box) {
            if (!box.classList.contains('entertain-open')) { return; }
            var amount = box.querySelector('input[name="entertain_amount"]');
            if (!amount) { return; }
            var total = grandTotalOf(box);
            var next = total && total > 0 ? String(total) : '';
            if (amount.value !== next) { amount.value = next; }
        }
        // ===== จำกัดเฉพาะเช่าห้องเดียว: นับห้องที่เลือกจากแถว room[{id}][rent_room_day] (room/selected) ในฟอร์มเดียวกัน =====
        //   ไม่ใช่ 1 ห้อง → ปิดฟอร์มค่าเอ็นเตอร์เทน (ช่องถูก disabled ไม่ส่งไป) + ปุ่มกดไม่ได้ + แสดงหมายเหตุ ; server ตรวจซ้ำใน validateEntertain
        function selectedRoomCount(box) {
            var scope = box.closest('form') || document;
            var ids = {};
            scope.querySelectorAll('input[name^="room["][name$="[rent_room_day]"]').forEach(function (el) {
                var m = el.name.match(/^room\[([^\]]+)\]/);
                if (m) { ids[m[1]] = true; }
            });
            return Object.keys(ids).length;
        }
        function syncSingleRoom(box) {
            var single = selectedRoomCount(box) === 1;
            var btn = box.querySelector('.entertain-toggle');
            if (!single && box.classList.contains('entertain-open')) {
                setOpen(box, false);
            }
            btn.disabled = !single;
            btn.style.opacity = single ? '' : '.5';
            box.querySelector('.entertain-single-note').style.display = single ? 'none' : '';
        }

        setInterval(function () {
            document.querySelectorAll('.entertain-box').forEach(syncSingleRoom);
            document.querySelectorAll('.entertain-box.entertain-open').forEach(syncDefaultAmount);
        }, 500);

        document.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('.entertain-toggle') : null;
            if (!btn) { return; }
            var box = btn.closest('.entertain-box');
            if (!box.classList.contains('entertain-open') && selectedRoomCount(box) !== 1) {
                syncSingleRoom(box);
                return;
            }
            setOpen(box, !box.classList.contains('entertain-open'));
        });
        document.addEventListener('change', function (e) {
            if (!e.target.classList || !e.target.classList.contains('entertain-channel')) { return; }
            syncChannel(e.target.closest('.entertain-box'));
        });
    })();
</script>
