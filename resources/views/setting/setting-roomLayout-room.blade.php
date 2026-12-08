
<style>
    /* แถวที่แก้ชื่อแล้วแต่ยังไม่กด "บันทึกการแก้ไข" */
    .room-layout-table tr.room-unsaved > td {
        background-color: #ffe8cc !important;
        transition: background-color .2s;
    }
    .room-layout-table tr.room-unsaved input {
        border-color: #ff9f43;
    }
    .room-layout-table .room-unsaved-badge {
        display: none;
    }
    .room-layout-table tr.room-unsaved .room-unsaved-badge {
        display: inline-block;
    }
</style>
                <table class="table table-bordered room-layout-table">
                    <thead>
                        <tr class="table-warning text-center">
                            <th>ชื่อห้อง</th>
                            <th>ชื่อห้องที่ต้องการแก้ไข</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- เรียงตามชื่อห้องแบบ natural (101, 102, ..., 110) — ใช้ทั้งโหลดแรก (relation) และโหลดซ้ำด้วย AJAX --}}
                        @foreach (collect($floor['room'])->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values() as $key => $room)
                            <tr class="text-center" id="roomRow{{ $room->id }}">
                                <td>
                                    <span id="roomName{{ $room->id }}">{{ $room->name }}</span>
                                    <span class="badge bg-label-warning ms-1 room-unsaved-badge">ยังไม่บันทึก</span>
                                </td>
                                <td>
                                    <input type="text" name="id_room[]" id="room{{ $room->id }}" class="form-control room-name-input"
                                        value="{{ $room->name }}" data-room-id="{{ $room->id }}" data-original="{{ $room->name }}"
                                        onkeydown="handleInput(event, this)" oninput="editRoom(this)">
                                </td>
                                <td>
                                    <button type="button" class="btn btn-danger" onclick="deleteRoom('{{ $room->id }}','{{ $room->ref_floor_id }}')">
                                        <i class="ti-xs ti ti-minus me-2"></i>ลบ
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
<script>
    // partial นี้ถูก include ซ้ำทุกชั้น และโหลดซ้ำด้วย AJAX → ประกาศเป็น window.* (ห้ามใช้ let/const ระดับบนสุด จะ redeclare error)

    // เทียบค่าที่พิมพ์กับชื่อที่บันทึกล่าสุด → แถวไหนยังไม่บันทึกให้เปลี่ยนสีพื้น
    window.editRoom = function (input) {
        var $input = $(input);
        var changed = $.trim($input.val()) !== String($input.data('original'));
        $input.closest('tr').toggleClass('room-unsaved', changed);
    };

    // Enter = เลื่อนไปช่องถัดไปในตารางเดียวกัน
    window.handleInput = function (event, input) {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        var $inputs = $(input).closest('tbody').find('.room-name-input');
        var next = $inputs.get($inputs.index(input) + 1);
        if (next) {
            next.focus();
            next.setSelectionRange(next.value.length, next.value.length);
        }
    };

    window.updateRoom = function () {
        var rooms = [];
        $('input.room-name-input').each(function () {
            rooms.push({
                id: $(this).data('room-id'),
                value: $(this).val()
            });
        });
        if (!rooms.length) return;

        $.ajax({
            url: '/setting/room-layout/room/all',
            type: 'POST',
            data: {
                _token: "{{ csrf_token() }}",
                room: rooms,
            },
            success: function (response) {
                // ปรับชื่อห้องบนหน้าจอให้เป็นค่าปัจจุบันจาก DB + ล้างสถานะ "ยังไม่บันทึก"
                (response && response.rooms ? response.rooms : []).forEach(function (r) {
                    $('#roomName' + r.id).text(r.name);
                    var $input = $('#room' + r.id);
                    $input.val(r.name).data('original', r.name).attr('data-original', r.name);
                    $('#roomRow' + r.id).removeClass('room-unsaved');
                });
                Swal.fire({
                    title: 'แก้ไข ชื่อห้อง เรียบร้อยแล้ว',
                    icon: 'success',
                    timer: 1500,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    customClass: {
                        title: 'custom-title',
                    },
                });
            },
            error: function (error) {
                // 422 = ชื่อห้องซ้ำในสาขาเดียวกัน (SettingController::room_layout_room_update)
                var msg = (error.responseJSON && error.responseJSON.message) || '';
                Swal.fire(msg ? 'แก้ไขชื่อห้องไม่ได้' : 'เกิดข้อผิดพลาด', msg, 'error');
                console.error('เกิดข้อผิดพลาด:', error);
            }
        });
    };

    window.deleteRoom = function (idRoom, idFloor) {
        floor = idFloor;
        // แสดงชื่อห้องที่บันทึกล่าสุด (ไม่ใช่ค่าที่พิมพ์ค้างในช่องแก้ไข) กันกดลบผิดห้อง — escape กัน XSS เพราะ Swal render เป็น HTML
        var roomName = $('<div>').text($.trim($('#roomName' + idRoom).text())).html();
        Swal.fire({
            title: 'ลบห้อง ' + roomName + ' ?',
            html: 'คุณต้องการลบห้อง <b class="text-danger">' + roomName + '</b> หรือไม่?'
                + '<div class="small text-muted mt-2">ประวัติบิล/ใบเสร็จ/สัญญาของห้องนี้ยังถูกเก็บไว้</div>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ตกลง',
            cancelButtonText: 'ยกเลิก',
            showDenyButton: false,
            didOpen: () => {
                Swal.getConfirmButton().focus();
            }
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/setting/room-layout/room/' + idRoom,
                    type: 'DELETE',
                    data: {
                        _token: "{{ csrf_token() }}"
                    },
                    success: function (response) {
                        if (response && response.status === false) {
                            // ห้องมีประวัติการใช้งาน → server ไม่ยอมลบ
                            Swal.fire('ลบไม่ได้', response.message, 'warning');
                        } else if (response == true) {
                            loadRoomData();
                            Swal.fire('ลบห้องเรียบร้อยแล้ว', '', 'success');
                        }
                    },
                    error: function (error) {
                        Swal.fire('เกิดข้อผิดพลาด', '', 'error');
                        console.error('เกิดข้อผิดพลาด:', error);
                    }
                });
            }
        });
    };
</script>
