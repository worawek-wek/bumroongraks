<div class="row g-3 justify-content-between mb-4">
    <div class="col-sm-6">
        <div class="card card-border-shadow-success h-100">
            <div
                class="card-body d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <div class="card-icon me-3">
                        <span class="badge bg-label-success rounded p-2">
                            <i class="ti ti-check ti-26px"></i>
                        </span>
                    </div>
                    <h3 class="mb-0 me-2 text-success" id="paid">{{ $paid }}</h3>
                </div>
                <div class="card-title mb-0">
                    <p class="mb-0">ชำระแล้ว</p>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6">
        <div class="card card-border-shadow-danger bg-danger-subtle h-100">
            <div
                class="card-body d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <div class="card-icon me-3">
                        <span class="badge bg-label-danger rounded p-2">
                            <i class="ti ti-x ti-26px"></i>
                        </span>
                    </div>
                    <h3 class="mb-0 me-2 text-danger" id="overdue">{{ $overdue }}</h3>
                </div>
                <div class="card-title mb-0">
                    <p class="mb-0">ยอดค้างชำระ</p>
                </div>
            </div>
        </div>
    </div>
</div>
