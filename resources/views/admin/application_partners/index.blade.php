@extends('layouts.app')

@section('page-title', 'Application Partners - Print Form')

@section('content')
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 fw-bold text-dark d-flex align-items-center">
                <i class="bi bi-plug-fill me-2 text-primary"></i> Application Partners (จัดการพันธมิตรแอปพลิเคชัน)
            </h5>
            <small class="text-muted">รายการแอปพลิเคชันพันธมิตรทั้งหมดที่เชื่อมต่อ API กับระบบ</small>
        </div>
        @can('CreateApplicationPartner')
        <a href="{{ route('application-partners.create') }}" class="btn btn-primary btn-sm px-3 shadow-sm rounded-pill">
            <i class="bi bi-plus-circle me-1"></i> Create Application Partner
        </a>
        @endcan
    </div>
    <div class="card-body">
        @if ($message = Session::get('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i>{{ $message }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($message = Session::get('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $message }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="table-responsive">
            <table id="application_partners_table" class="table table-hover align-middle mb-0" style="width:100%">
                <thead>
                    <tr>
                        <th class="text-center" style="width: 5%;">No.</th>
                        <th class="text-center" style="width: 11%;">Application ID</th>
                        <th style="width: 22%;">Application Name</th>
                        <th class="text-center" style="width: 14%;">Application Code</th>
                        <th class="text-center" style="width: 13%;">Token</th>
                        <th class="text-center" style="width: 9%;">Status</th>
                        <th class="text-center" style="width: 10%;">Created Date</th>
                        <th class="text-center" style="width: 10%;">Updated Date</th>
                        <th class="text-center" style="width: 6%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Data populated dynamically via Server-Side DataTables AJAX -->
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="module">
    document.addEventListener('DOMContentLoaded', function() {
        @if ($message = Session::get('success'))
            if (typeof window.showToast === 'function') {
                window.showToast('success', @json($message));
            }
        @endif

        @if ($message = Session::get('error'))
            if (typeof window.showToast === 'function') {
                window.showToast('danger', @json($message));
            }
        @endif

        const initTable = () => {
            if (typeof $ !== 'undefined' && $.fn && $.fn.DataTable) {
                if ($.fn.DataTable.isDataTable('#application_partners_table')) {
                    return;
                }

                $('#application_partners_table').DataTable({
                    processing: true,
                    serverSide: true,
                    pagingType: 'full_numbers',
                    pageLength: 10,
                    lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
                    ajax: {
                        url: "{{ route('application-partners.index') }}",
                        type: "GET",
                        error: function(xhr, error) {
                            console.error("DataTables Server-Side error: ", error);
                        }
                    },
                    columns: [
                        { data: 'no', name: 'application_id', className: 'text-center fw-semibold text-muted', orderable: false, searchable: false },
                        { data: 'application_id', name: 'application_id', className: 'text-center', orderable: true, searchable: true },
                        { data: 'application_name', name: 'application_name', orderable: true, searchable: true },
                        { data: 'application_code', name: 'application_code', className: 'text-center', orderable: true, searchable: true },
                        { data: 'token', name: 'token', className: 'text-center', orderable: false, searchable: false },
                        { data: 'status', name: 'status', className: 'text-center', orderable: true, searchable: true },
                        { data: 'created_at', name: 'created_at', className: 'text-center', orderable: true, searchable: false },
                        { data: 'updated_at', name: 'updated_at', className: 'text-center', orderable: true, searchable: false },
                        { data: 'action', name: 'action', className: 'text-center', orderable: false, searchable: false }
                    ],
                    order: [[1, 'asc']],
                    language: {
                        lengthMenu: "แสดง _MENU_ รายการ",
                        search: "ค้นหา:",
                        info: "แสดงข้อมูล _START_ ถึง _END_ จากทั้งหมด _TOTAL_ รายการ",
                        infoEmpty: "แสดงข้อมูล 0 ถึง 0 จากทั้งหมด 0 รายการ",
                        infoFiltered: "(กรองจากทั้งหมด _MAX_ รายการ)",
                        zeroRecords: "ไม่พบข้อมูลที่ค้นหา",
                        processing: '<div class="spinner-border text-primary spinner-border-sm me-2" role="status"></div>กำลังโหลดข้อมูล...',
                        paginate: {
                            first: "«",
                            last: "»",
                            next: "›",
                            previous: "‹"
                        }
                    }
                });
            }
        };

        initTable();
    });
</script>
@endpush
