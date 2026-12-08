<link rel="stylesheet" href="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.css" />

<script src="assets/vendor/libs/bootstrap-datepicker/bootstrap-datepicker.js"></script>

<style>
    /* .select2-container--open {
        z-index: 9999;
    } */
    .swal2-container {
        z-index: 9999 !important;
    }
    .nav-pills .nav-link.active {
        border: 2px solid #007bff;
        border-width: 1px;
        border-style: solid;
    }
    .nav-item .nav-link {
        border: none; /* ป้องกันไม่ให้มีเส้นโดยตรงบน .nav-link */
    }
    .dam {
        color: rgb(23, 23, 23);
        font-weight: 500;
        font-size: medium;
    }
    .dam-l {
        font-size: unset;
        color: rgb(23, 23, 23);
        font-weight: 410;
    }
    .nav-pills {
        --bs-nav-pills-link-active-bg: #ffffff;
    }
</style>
<div class="modal-content rounded-0">
    <div class="modal-header rounded-0">
        <span class="modal-title">
            <span class="h5" style="color: white;">&nbsp;อื่น ๆ&nbsp;</span>
        </span>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <div class="col-md-12" style="padding-right: unset !important;">
        <div class="card shadow-none bg-transparent mb-3">
            <div class="card-body">
                <table class="datatables-basic table dataTable no-footer dtr-column"
                    id="DataTables_Table_0" aria-describedby="DataTables_Table_0_info">
                    <thead class="border-top">
                        <tr class=" table-info">
                            <th class="control sorting_disabled dtr-hidden" rowspan="1"
                                colspan="1" style="width: 0px; display: none;"
                                aria-label=""></th>
                            <th class="sorting_disabled dt-checkboxes-cell dt-checkboxes-select-all"
                                rowspan="1" colspan="1" style="width: 18px;"
                                data-col="1" aria-label="">
                            #
                            </th>
                            <th class="text-center">รายการ</th>
                            <th class="text-center">ประเภท</th>
                            <th class="text-end">
                                ราคา
                            </th>
                            <th class="text-center">หมายเหตุ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary as $key => $row)
                            <tr class="odd">
                                <td class="text-center">
                                    {{ $key+1 }}
                                </td>
                                <td>
                                    {{ $row->title }}
                                    @if (in_array($row->ref_type_id, [2,6]))
                                        {{ $row->room_name }}
                                    @endif
                                    @if (in_array($row->ref_type_id, [7]) & $row->title == "เงินประกันห้อง")
                                        {{ $row->room_name }}
                                    @endif
                                </td>
                                <td class="text-center">
                                    {{ $row->type_name }}
                                </td>
                                <td class="text-end">
                                    {{ number_format($row->total_price, 2) }}
                                </td>
                                <td class="text-start">{{ $row->remark }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <th></th>

                            <th colspan="2" class="text-center">
                                รวมทั้งหมด
                            </th>

                            <th class="text-end">
                                {{ number_format($summary->sum('total_price'), 2) }}
                            </th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
