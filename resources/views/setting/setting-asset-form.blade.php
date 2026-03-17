<div class="modal-body">
    <div class="row g-3">
        <div class="col-sm-6">
            <label for="exampleFormControlInput1" class="form-label">ชื่อรายการทรัพย์สิน</label>
            <input type="text" class="form-control" name="name" id="exampleFormControlInput1" placeholder="" value="{{ @$asset['name'] }}" />
        </div>
        <div class="col-sm-12">
            <label for="exampleFormControlInput1" class="form-label">ค่าปรับ</label>
            <input type="number" class="form-control" name="fine" id="exampleFormControlInput1" placeholder="" value="{{ @$asset['fine'] }}"/>
        </div>
    </div>
</div>
<div class="modal-footer rounded-0 justify-content-center">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
    <button type="submit" class="btn btn-main">บันทึก</button>
</div>