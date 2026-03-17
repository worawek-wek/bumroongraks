<div class="row g-3">

    @foreach ($list_data as $row)

    <div class="col-sm-4">
        <div class="card card-action">
            <div class="card-header">
                <h5 class="card-action-title mb-0"></h5>
                <div class="card-action-element">
                    <ul class="list-inline mb-0">
                        <li class="list-inline-item">
                            <a href="javascript:void(0);"
                                class="card-collapsible text-warning" data-bs-toggle="modal"
                                data-bs-target="#editModal"><i
                                    class="tf-icons ti ti-edit ti-sm" onclick="view({{ $row->id }})"></i></a>
                        </li>
                        <li class="list-inline-item">
                            <a href="javascript:void(0);" class="card-reload text-danger" onclick="deleteBank('{{ $row->id }}')"><i
                                    class="tf-icons ti ti-trash ti-sm"></i></a>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="card-body">
                <div class="d-flex align-items-center gap-4">
                    <div>
                        <h2 class="mb-0 text-black mb-2"><b>{{ $row->name }}</b></h2>
                        <h5 class="mb-0 text-danger">ค่าปรับ &nbsp;{{ number_format($row->fine) }} บาท</h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @endforeach
</div>
