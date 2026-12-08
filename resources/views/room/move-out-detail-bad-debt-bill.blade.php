@php
    $permission_bill_edit = \App\Models\PermissionGroupHasUserBranch::where('ref_user_id', Auth::id())->where('ref_branch_id', session('branch_id'))->where('ref_permission_id', 32)->where('status', 0)->first();
@endphp
<style>
    .table-detail-bad-debt th,
    .table-detail-bad-debt td {
        border: 1px solid #d9d9d9 !important;
    }
</style>
            <div class="my-3" style="border: 1px solid #dbdade;padding: 15px 2px;">
                <div class="d-flex">
                    <div class="flex-grow-1 ms-3">
                        @include('partials.bill-head', ['doc' => $invoice])
                    </div>
                </div>
            </div>
            <table class="table table-detail-bad-debt">
                <thead>
                    <tr>
                        <th>รายการ</th>
                        <th width="20%" class="text-end">จำนวนเงิน (บาท)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($invoice->payment_list as $payment_list_item)
                        <tr>
                            <td class="{{ $payment_list_item->discount == 1 ? 'text-danger fw-bold' : '' }}">
                                {{ $payment_list_item->title }}
                            </td>
                            <td class="text-end {{ $payment_list_item->discount == 1 ? 'text-danger fw-bold' : '' }}">
                                @if ($payment_list_item->discount == 1)
                                    {{ number_format(0 - $payment_list_item->price) }}
                                @else
                                    {{ number_format($payment_list_item->price) }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th>รวม</th>
                        <th class="text-end mb-0 fw-bold">
                            {{ number_format($invoice->total_amount) }}
                        </th>
                    </tr>
                </tfoot>
            </table>

            @if ($invoice->remark)
                <div class="my-2 mx-2"><b>หมายเหตุ: </b>{{ $invoice->remark }}</div>
            @endif

            <div class="mt-4 col-12 d-flex justify-content-end gap-2"
                @if($permission_bill_edit)
                    style="pointer-events: none; opacity: 0.6; cursor: not-allowed;"
                @endif>
                <button
                    style="padding-right: 14px;padding-left: 14px;"
                    class="btn buttons-collection btn-warning waves-effect waves-light"
                    type="button"
                    onClick="editFormBadDebt()"
                >
                    <i class="ti ti-pencil me-1"></i> แก้ไขรายการหนี้สูญ
                </button>
            </div>

            <h4 class="text-danger mt-4" align="center">รายการหนี้สูญ &nbsp; " {{ number_format($invoice->total_amount) }} บาท "</h4>
