@php
    $numericTypes = ['int', 'integer', 'bigint', 'smallint', 'tinyint', 'mediumint', 'double', 'float', 'decimal', 'numeric', 'number'];
    $numericFields = collect($fields)->filter(function ($field) use ($numericTypes) {
        return in_array(strtolower(trim($field->field_type ?? '')), $numericTypes, true);
    });
@endphp

<!-- Custom SUM Modal (Sum Multiple Existing Numeric Data Fields) -->
<div class="modal fade" id="customSumModal" tabindex="-1" aria-labelledby="customSumModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom py-3 px-4 bg-white">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: #d1fae5; color: #059669;">
                        <i class="bi bi-calculator fs-5"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="customSumModalLabel">รวมค่าฟิลด์ตัวเลข (Custom SUM)</h6>
                        <small class="text-muted">เลือกฟิลด์ข้อมูลชนิดตัวเลขเท่านั้น เพื่อนำค่ามาบวกกันและแสดงผลในช่องนี้</small>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Selected Numeric Fields Chain -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-semibold text-dark mb-0" style="font-size: 13px;">
                            <i class="bi bi-plus-slash-minus me-1 text-success"></i> ฟิลด์ตัวเลขที่เลือกนำมาบวกกัน:
                        </label>
                        <button type="button" class="btn btn-link btn-sm text-danger text-decoration-none p-0" id="btnClearCustomSumFields" style="font-size: 12px;">
                            <i class="bi bi-trash3 me-1"></i>ล้างที่เลือก
                        </button>
                    </div>
                    <div id="customSumSelectedChips" class="p-2 border rounded-3 bg-light d-flex flex-wrap align-items-center gap-1" style="min-height: 46px;">
                        <span class="text-muted small px-1">คลิกเลือกฟิลด์ตัวเลขจากรายการด้านล่างเพื่อนำมาบวกกัน (อย่างน้อย 2 ฟิลด์)</span>
                    </div>
                    <div class="mt-2 p-2 rounded-3 border d-none" id="customSumPreviewBox" style="background-color: #ecfdf5; border-color: #a7f3d0 !important; font-size: 12px;">
                        <span class="text-muted fw-semibold me-1">ตัวอย่างผลรวม:</span>
                        <span id="customSumPreviewText" class="fw-bold" style="font-family: 'Courier New', Courier, monospace; color: #065f46;"></span>
                    </div>
                    <div class="text-danger small mt-2 d-none" id="customSumError">
                        <i class="bi bi-exclamation-circle me-1"></i> <span id="customSumErrorText">กรุณาเลือกอย่างน้อย 2 ฟิลด์ตัวเลขเพื่อนำมาบวกกัน</span>
                    </div>
                </div>

                <!-- Available Numeric Fields Picker -->
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-semibold text-dark mb-0" style="font-size: 13px;">เลือกฟิลด์ข้อมูลชนิดตัวเลข ({{ $numericFields->count() }} ฟิลด์):</label>
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" style="font-size: 10.5px;">แสดงเฉพาะฟิลด์ตัวเลข (int / double)</span>
                    </div>
                    <div class="mb-2 position-relative">
                        <input type="text" id="customSumFieldSearch" class="form-control form-control-sm" placeholder="ค้นหาฟิลด์ตัวเลข..." style="padding-left: 30px; font-size: 12.5px; border-radius: 6px;">
                        <i class="bi bi-search position-absolute text-muted" style="left: 10px; top: 50%; transform: translateY(-50%); font-size: 12px;"></i>
                    </div>
                    <div id="customSumFieldList" class="border rounded-3 p-2" style="max-height: 240px; overflow-y: auto; background-color: #ffffff;">
                        @forelse($numericFields as $field)
                            @php
                                $displayLabel = (!empty($field->app_showe) && !empty($field->app_showt))
                                    ? $field->app_showe . ' (' . $field->app_showt . ')'
                                    : ($field->app_showe ?? $field->app_showt ?? $field->field_name);
                            @endphp
                            <div class="custom-sum-field-option p-2 mb-1 border rounded d-flex justify-content-between align-items-center"
                                 data-field="{{ $field->field_name }}"
                                 data-label="{{ $displayLabel }}"
                                 style="cursor: pointer; font-size: 12px; transition: all 0.15s;">
                                <span>
                                    <i class="bi bi-123 me-2 text-success"></i>
                                    {{ $displayLabel }}
                                    <span class="badge bg-light text-secondary border ms-1" style="font-size: 10px;">{{ $field->field_type }}</span>
                                </span>
                                <button type="button" class="btn btn-outline-success btn-sm px-2 py-0 btn-add-sum-field" style="font-size: 11px;">
                                    <i class="bi bi-plus-lg"></i> เพิ่ม
                                </button>
                            </div>
                        @empty
                            <div class="text-center text-muted py-4 small">
                                <i class="bi bi-inbox fs-4 d-block mb-1"></i>
                                ไม่พบฟิลด์ข้อมูลชนิดตัวเลขในระบบ
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-2 px-4 bg-light">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 rounded-pill" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-sm px-4 rounded-pill fw-semibold text-white" id="btnConfirmCustomSum" style="background-color: #059669; border-color: #059669;">
                    <i class="bi bi-check-lg me-1"></i> ตกลง
                </button>
            </div>
        </div>
    </div>
</div>
