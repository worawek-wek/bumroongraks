
<div class="modal-header rounded-0">
    <h5 class="modal-title" id="e_exampleModalLabel1">&nbsp;รายละเอียด การแจ้ง ห้อง <span class="notificate-name-text">{{ $notificate->room->name }}</span></h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
</div>
<div class="modal-body">
    <div class="row g-3 p-4">
        <div class="form-check mt-3">
        <input
            name="type"
            class="form-check-input"
            type="radio"
            value="1"
            id="e_defaultRadio1"
            @if ($notificate->type == 1)
                checked
            @endif
             style="pointer-events:none;"
            />
        <label class="form-check-label" for="e_defaultRadio1"> การแจ้งซ่อม </label>
        </div>
        <div class="form-check">
        <input
            name="type"
            class="form-check-input"
            type="radio"
            value="2"
            id="e_defaultRadio2"
            @if ($notificate->type == 2)
                checked
            @endif
             style="pointer-events:none;"
            />
        <label class="form-check-label" for="e_defaultRadio2"> อื่น ๆ </label>
        </div>
        <input type="hidden" name="ref_room_id" id="e_notificate-id">
        <div class="col-sm-4">
            <label for="e_" class="form-label">เลือกห้อง</label>
            <input type="text" name="name" class="form-control notificate-name" value="{{ $notificate->room->name }}" readonly>
        </div>
        <div class="col-sm-5">
            <label for="e_" class="form-label">เลือกอุปกรณ์</label>
            <select name="ref_equipment_id" class="form-select" data-allow-clear="true" style="pointer-events:none;">
                @foreach ($equipments as $ro)
                    <option @if ($ro->id == $notificate->ref_equipment_id) selected @endif value="{{$ro->id}}">{{$ro->name}}</option>
                @endforeach
            </select>
        </div>
        
        <div class="col-sm-3">
            <label for="e_" class="form-label">จำนวน</label>
            <input name="qty" type="number" class="form-control" value="{{ $notificate->qty }}" readonly>
        </div>
        
        <div class="col-sm-12">
            <label for="e_" class="form-label">เรื่องที่แจ้ง</label>
            <input name="title" class="form-control" value="{{ $notificate->title }}" readonly>
        </div>

        <div class="col-sm-12">
            <label for="e_" class="form-label">รายละเอียด</label>
            <textarea name="detail" class="form-control" readonly>{{ $notificate->detail }}</textarea>
        </div>
        @if (!empty($notificate->image))
            <div class="col-sm-10 mt-3">
                <label for="e_image_notificate">แนบรูปภาพ</label>
                <div class="preview-container">
                    <img id="e_preview_image_notificate" src="/upload/notificate/{{ $notificate->image }}" alt="Preview 1" style="width:50%">
                </div>
            </div>
        @endif
        <div class="modal-footer rounded-0 justify-content-center pb-0">
            @if ($notificate->approve == 1)
                <b>
                    <span class="text-success" style="font-size: x-large;">
                        <i class="fa fa-check me-1 mt-2"></i>
                        อนุมัติแล้ว
                    </span>
                </b>
            @else
                @if (Auth::user()->permission_group_has_user_branch(69)->first('status')->status == 1) {{-- permission_id 69 = อนุมัติการแจ้งซ่อม --}}
                    <button class="btn btn-warning waves-effect waves-light mt-3 m-auto" onclick="approve({{$notificate->id}})" >
                        <i class="fas fa-pencil me-2"></i>
                        อนุมัติ
                    </button>
                @else
                    <span class="text-warning" style="vertical-align: bottom;">
                        <i class="fas fa-hourglass-half"></i>
                        รออนุมัติ
                    </span>
                @endif
            @endif
        </div>
    </div>
</div>