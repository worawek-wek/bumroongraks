<div class="modal-body">
    <div class="row g-3">
        <div class="col-sm-12">
            <label for="exampleFormControlInput1" class="form-label">เลือกบัญชีธนาคาร</label>
            <select class="select2 form-select" name="bank" id="exampleFormControlSelect1"
                aria-label="Default select example">
                @php
                    $bank_options = [
                        'พร้อมเพย์',
                        'ธนาคารกรุงเทพ',
                        'ธนาคารกสิกรไทย',
                        'ธนาคารกรุงไทย',
                        'ธนาคารทหารไทยธนชาต',
                        'ธนาคารไทยพาณิชย์',
                        'ธนาคารกรุงศรีอยุธยา',
                        'ธนาคารออมสิน',
                        'ธนาคารอาคารสงเคราะห์',
                        'ธนาคารเพื่อการเกษตรและสหกรณ์การเกษตร',
                        'ธนาคารยูโอบี',
                        'ธนาคารซีไอเอ็มบี ไทย',
                        'ธนาคารเกียรตินาคินภัทร',
                        'ธนาคารทิสโก้',
                        'ธนาคารแลนด์ แอนด์ เฮ้าส์',
                        'ธนาคารไทยเครดิต',
                        'ธนาคารไอซีบีซี (ไทย)',
                        'ธนาคารอิสลามแห่งประเทศไทย',
                    ];
                    // ธนาคารที่บันทึกไว้แล้วแต่ชื่อไม่อยู่ในรายการ (เช่น ชื่อเก่า) → ใส่ไว้ด้วย ตอนแก้ไขจะได้ไม่เด้งไปเป็นธนาคารอื่น
                    $current_bank = @$bank['bank'];
                    if ($current_bank && !in_array($current_bank, $bank_options, true)) $bank_options[] = $current_bank;
                @endphp
                @foreach ($bank_options as $bank_name)
                    <option value="{{ $bank_name }}" @if ($current_bank == $bank_name) selected @endif>{{ $bank_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6">
            <label for="exampleFormControlInput1" class="form-label">สาขา</label>
            <input type="text" class="form-control" name="branch" id="exampleFormControlInput1" placeholder="" value="{{ @$bank['branch'] }}" />
        </div>
        <div class="col-sm-6">
            <label for="exampleFormControlInput1" class="form-label">ชื่อบัญชี</label>
            <input type="text" class="form-control" name="bank_account_name" id="exampleFormControlInput1" placeholder="" value="{{ @$bank['bank_account_name'] }}" />
        </div>
        <div class="col-sm-12">
            <label for="exampleFormControlInput1" class="form-label">เลขที่บัญชี</label>
            <input type="text" class="form-control" name="bank_account_number" id="exampleFormControlInput1" placeholder="" value="{{ @$bank['bank_account_number'] }}" inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')"/>
        </div>
        <div class="col-sm-12">
            <label for="exampleFormControlInput1" class="form-label">หมายเหตุ</label>
            <input type="text" class="form-control" name="remark" id="exampleFormControlInput1" placeholder="" value="{{ @$bank['remark'] }}"/>
        </div>
    </div>
</div>
<div class="modal-footer rounded-0 justify-content-center">
    <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">ปิด</button>
    <button type="submit" class="btn btn-main">บันทึก</button>
</div>