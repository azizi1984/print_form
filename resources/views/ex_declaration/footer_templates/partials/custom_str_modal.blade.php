<!-- Custom Str+Str Modal (Concatenate Multiple Existing Data Fields) -->
<div class="modal fade" id="customStrModal" tabindex="-1" aria-labelledby="customStrModalLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom py-3 px-4 bg-white">
                <div class="d-flex align-items-center gap-2">
                    <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background-color: #e0e7ff; color: #4f46e5;">
                        <i class="bi bi-link-45deg fs-5"></i>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0" id="customStrModalLabel">ต่อฟิลด์ข้อมูล (Custom Str+Str)</h6>
                        <small class="text-muted">เลือกฟิลด์ข้อมูลที่มีอยู่หลายฟิลด์เพื่อนำมาต่อกันเป็นฟิลด์เดียวในช่องนี้</small>
                    </div>
                </div>
                <button type="button" class="btn-close shadow-none" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <!-- Selected Fields Chain -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label fw-semibold text-dark mb-0" style="font-size: 13px;">
                            <i class="bi bi-layers me-1 text-primary"></i> ฟิลด์ที่เลือกนำมาต่อกัน (เรียงตามลำดับ):
                        </label>
                        <button type="button" class="btn btn-link btn-sm text-danger text-decoration-none p-0" id="btnClearCustomStrFields" style="font-size: 12px;">
                            <i class="bi bi-trash3 me-1"></i>ล้างที่เลือก
                        </button>
                    </div>
                    <div id="customStrSelectedChips" class="p-2 border rounded-3 bg-light d-flex flex-wrap align-items-center gap-1" style="min-height: 46px;">
                        <span class="text-muted small px-1">คลิกเลือกฟิลด์จากรายการด้านล่างเพื่อนำมาต่อกัน (อย่างน้อย 2 ฟิลด์)</span>
                    </div>
                    <div class="mt-2 p-2 rounded-3 border d-none" id="customStrPreviewBox" style="background-color: #f5f3ff; border-color: #ddd6fe !important; font-size: 12px;">
                        <span class="text-muted fw-semibold me-1">ตัวอย่างผลลัพธ์:</span>
                        <span id="customStrPreviewText" class="fw-bold" style="font-family: 'Courier New', Courier, monospace; color: #312e81;"></span>
                    </div>
                    <div class="text-danger small mt-2 d-none" id="customStrError">
                        <i class="bi bi-exclamation-circle me-1"></i> <span id="customStrErrorText">กรุณาเลือกอย่างน้อย 2 ฟิลด์เพื่อนำมาต่อกัน</span>
                    </div>
                </div>

                <!-- Separator Selection -->
                <div class="mb-3">
                    <label for="customStrSeparator" class="form-label fw-semibold text-dark mb-1" style="font-size: 13px;">ตัวคั่นระหว่างฟิลด์:</label>
                    <select class="form-select form-select-sm" id="customStrSeparator" style="max-width: 260px;">
                        <option value=" " selected>ช่องว่าง (Space)</option>
                        <option value="">ติดกัน (ไม่มีตัวคั่น)</option>
                        <option value=" - ">ขีดกลาง ( - )</option>
                        <option value="/">ทับ ( / )</option>
                        <option value=", ">จุลภาค ( , )</option>
                    </select>
                </div>

                <!-- Available Fields Picker -->
                <div>
                    <label class="form-label fw-semibold text-dark mb-1" style="font-size: 13px;">เลือกฟิลด์ข้อมูลที่มีอยู่เพื่อนำมาต่อ:</label>
                    <div class="mb-2 position-relative">
                        <input type="text" id="customStrFieldSearch" class="form-control form-control-sm" placeholder="ค้นหาฟิลด์..." style="padding-left: 30px; font-size: 12.5px; border-radius: 6px;">
                        <i class="bi bi-search position-absolute text-muted" style="left: 10px; top: 50%; transform: translateY(-50%); font-size: 12px;"></i>
                    </div>
                    <div id="customStrFieldList" class="border rounded-3 p-2" style="max-height: 230px; overflow-y: auto; background-color: #ffffff;">
                        @foreach($fields as $field)
                            @php
                                $displayLabel = (!empty($field->app_showe) && !empty($field->app_showt))
                                    ? $field->app_showe . ' (' . $field->app_showt . ')'
                                    : ($field->app_showe ?? $field->app_showt ?? $field->field_name);
                            @endphp
                            <div class="custom-str-field-option p-2 mb-1 border rounded d-flex justify-content-between align-items-center"
                                 data-field="{{ $field->field_name }}"
                                 data-label="{{ $displayLabel }}"
                                 style="cursor: pointer; font-size: 12px; transition: all 0.15s;">
                                <span>
                                    <i class="bi bi-tag me-2 text-muted"></i>
                                    {{ $displayLabel }}
                                </span>
                                <button type="button" class="btn btn-outline-primary btn-sm px-2 py-0 btn-add-str-field" style="font-size: 11px;">
                                    <i class="bi bi-plus-lg"></i> เพิ่ม
                                </button>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top py-2 px-4 bg-light">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3 rounded-pill" data-bs-dismiss="modal">ยกเลิก</button>
                <button type="button" class="btn btn-sm px-4 rounded-pill fw-semibold text-white" id="btnConfirmCustomStr" style="background-color: #4f46e5; border-color: #4f46e5;">
                    <i class="bi bi-check-lg me-1"></i> ตกลง
                </button>
            </div>
        </div>
    </div>
</div>
