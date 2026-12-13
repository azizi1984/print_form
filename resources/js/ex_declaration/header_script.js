import jQuery from 'jquery';
import 'datatables.net-bs5';

// Assign jQuery to window globally only if not already set
if (!window.jQuery) {
    window.$ = window.jQuery = jQuery;
}

const initHeaderTemplatePage = ($) => {
    const tableEl = $('#header_declaration');

    if (tableEl.length > 0 && !$.fn.DataTable.isDataTable(tableEl)) {
        tableEl.DataTable({
            pageLength: 10,
            lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
            searching: true,
            order: [], // ป้องกัน DataTable auto sort คอลัมน์แรก เพื่อให้ข้อมูลส่วนกลางแสดงเป็น record แรกเสมอ
            pagingType: 'full_numbers',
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

    const notifyToast = (type, message) => {
        if (typeof window.showToast === 'function') {
            window.showToast(type, message);
        }
    };

    // จัดการ Event เมื่อเปิด Modal Create / Edit
    const createOrEditModal = document.getElementById('createOrEditModal');
    if (createOrEditModal && !createOrEditModal.dataset.bound) {
        createOrEditModal.dataset.bound = 'true';

        const formEl = document.getElementById('createOrEditForm');
        const btnSave = document.getElementById('btnSavecreateOrEdit');
        const defaultSaveBtnHtml = btnSave ? btnSave.innerHTML : '';

        const resetModalState = () => {
            if (formEl) formEl.reset();
            const errorAlert = document.getElementById('modalErrorAlert');
            const errorMessageEl = document.getElementById('modalErrorMessage');
            if (errorAlert) {
                errorAlert.classList.add('d-none');
            }
            if (errorMessageEl) {
                errorMessageEl.textContent = '';
            }
            if (btnSave) {
                btnSave.disabled = false;
                btnSave.innerHTML = defaultSaveBtnHtml;
            }
        };

        createOrEditModal.addEventListener('show.bs.modal', function (event) {
            const rawTarget = event.relatedTarget;
            const button = rawTarget
                ? (rawTarget.closest('[data-bs-toggle="modal"]') || rawTarget)
                : null;
            const errorAlert = document.getElementById('modalErrorAlert');
            const errorMessageEl = document.getElementById('modalErrorMessage');
            if (errorAlert) {
                errorAlert.classList.add('d-none');
                if (errorMessageEl) errorMessageEl.textContent = '';
            }
            if (btnSave) {
                btnSave.disabled = false;
                btnSave.innerHTML = defaultSaveBtnHtml;
            }

            if (button) {
                const id = button.getAttribute('data-id');
                const name = button.getAttribute('data-name');
                const desc = button.getAttribute('data-desc');
                const status = button.getAttribute('data-status');
                const date = button.getAttribute('data-date');

                document.getElementById('create_or_edit_header_template_id').value = id || '';
                document.getElementById('create_or_edit_header_template_name').value = name || '';
                document.getElementById('create_or_edit_description').value = desc || '';
                document.getElementById('create_or_edit_status').value = (status !== null && status !== undefined && status !== '') ? status : '1';
                document.getElementById('create_or_edit_created_at').value = date || '';

                const labelEl = document.getElementById('editModalLabel');
                const subtitleEl = document.getElementById('editModalSubtitle');

                if (id) {
                    // โหมด Edit
                    document.getElementById('action_mode').value = 'edit';
                    if (labelEl) labelEl.innerHTML = '<i class="bi bi-pencil-square me-2 text-warning"></i>Edit Header Template';
                    if (subtitleEl) subtitleEl.textContent = 'แก้ไขข้อมูลและสถานะเทมเพลตส่วนหัวเอกสารใบขนสินค้า';
                    document.getElementById('wrapper_created_at').style.display = 'block';
                } else {
                    // โหมด Create
                    document.getElementById('action_mode').value = 'create';
                    if (labelEl) labelEl.innerHTML = '<i class="bi bi-layout-text-window me-2 text-primary"></i>Create Header Template';
                    if (subtitleEl) subtitleEl.textContent = 'กำหนดชื่อและรายละเอียดเทมเพลตส่วนหัวเอกสาร (Header Template) สำหรับใบขนสินค้าขาออก';
                    document.getElementById('wrapper_created_at').style.display = 'none';
                    if (formEl) formEl.reset();
                    document.getElementById('create_or_edit_header_template_id').value = '';
                    document.getElementById('create_or_edit_status').value = '1';
                }
            }
        });

        createOrEditModal.addEventListener('hidden.bs.modal', resetModalState);

        const btnCancel = document.getElementById('btnCancelcreateOrEdit');
        if (btnCancel) {
            btnCancel.addEventListener('click', resetModalState);
        }

        const handleSave = () => {
            if (!btnSave || btnSave.disabled) return;

            const mode = document.getElementById('action_mode').value;
            const id = document.getElementById('create_or_edit_header_template_id').value;
            const name = document.getElementById('create_or_edit_header_template_name').value;
            const desc = document.getElementById('create_or_edit_description').value;
            const status = document.getElementById('create_or_edit_status').value;

            const errorAlert = document.getElementById('modalErrorAlert');
            const errorMessageEl = document.getElementById('modalErrorMessage');

            if (!name.trim()) {
                if (errorAlert && errorMessageEl) {
                    errorMessageEl.textContent = 'กรุณากรอกชื่อ Header Template Name';
                    errorAlert.classList.remove('d-none');
                } else {
                    notifyToast('danger', 'กรุณากรอกชื่อ Header Template Name');
                }
                document.getElementById('create_or_edit_header_template_name').focus();
                return;
            }

            let url = '/ex-declaration/header-template';
            let method = 'POST';

            if (mode === 'edit' && id) {
                url = `/ex-declaration/header-template/${id}`;
                method = 'PUT';
            }

            btnSave.disabled = true;
            btnSave.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> กำลังบันทึก...';

            if (errorAlert) {
                errorAlert.classList.add('d-none');
            }

            $.ajax({
                url: url,
                type: "POST",
                data: {
                    _method: method,
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    header_template_name: name.trim(),
                    description: desc,
                    status: status
                },
                success: function (res) {
                    notifyToast('success', res.message || 'บันทึกข้อมูลเรียบร้อยแล้ว');
                    const modalInstance = window.bootstrap
                        ? window.bootstrap.Modal.getInstance(createOrEditModal)
                        : null;
                    if (modalInstance) modalInstance.hide();
                    setTimeout(() => location.reload(), 600);
                },
                error: function (xhr) {
                    let msg = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง';
                    if (xhr.responseJSON) {
                        if (xhr.responseJSON.errors) {
                            const keys = Object.keys(xhr.responseJSON.errors);
                            if (keys.length > 0) {
                                msg = xhr.responseJSON.errors[keys[0]][0];
                            }
                        } else if (xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                    }

                    if (errorAlert && errorMessageEl) {
                        errorMessageEl.textContent = msg;
                        errorAlert.classList.remove('d-none');
                    } else {
                        notifyToast('danger', msg);
                    }

                    console.error(xhr.responseText);
                    btnSave.disabled = false;
                    btnSave.innerHTML = defaultSaveBtnHtml;
                }
            });
        };

        if (btnSave) {
            btnSave.addEventListener('click', handleSave);
        }

        if (formEl) {
            formEl.addEventListener('submit', function (e) {
                e.preventDefault();
                handleSave();
            });
        }
    }

    // จัดการ Event เมื่อกดปุ่ม Copy (ใช้ Bootstrap Confirm Modal)
    $('#header_declaration tbody').off('click.headerCopy').on('click.headerCopy', '.copy-btn', function (e) {
        e.preventDefault();
        const id = $(this).attr('data-id');

        if (!id) return;

        window.showConfirmModal({
            title: 'ยืนยันการคัดลอกเทมเพลต',
            message: 'คุณต้องการคัดลอก Header Template นี้เพื่อสร้างเทมเพลตใหม่ใช่หรือไม่?',
            type: 'success',
            iconClass: 'bi-copy text-success',
            confirmText: 'คัดลอก',
            onConfirm: function () {
                notifyToast('primary', 'กำลังคัดลอก Header Template...');

                $.ajax({
                    url: `/ex-declaration/header-template/${id}/copy`,
                    type: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (res) {
                        if (res.success !== false) {
                            notifyToast('success', res.message || 'คัดลอก Header Template สำเร็จ');
                            setTimeout(() => location.reload(), 600);
                        } else {
                            notifyToast('danger', res.message || 'เกิดข้อผิดพลาดในการคัดลอกข้อมูล กรุณาลองใหม่อีกครั้ง');
                        }
                    },
                    error: function (xhr) {
                        const errMsg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'เกิดข้อผิดพลาดในการคัดลอกข้อมูล กรุณาลองใหม่อีกครั้ง';
                        notifyToast('danger', errMsg);
                        console.error(xhr.responseText);
                    }
                });
            }
        });
    });

    // จัดการ Event เมื่อกดปุ่ม Delete (ใช้ Bootstrap Confirm Modal)
    $('#header_declaration tbody').off('click.headerDelete').on('click.headerDelete', '.delete-btn', function (e) {
        e.preventDefault();
        const id = $(this).attr('data-id');

        if (!id) return;

        window.showConfirmModal({
            title: 'ยืนยันการลบเทมเพลต',
            message: 'คุณแน่ใจหรือไม่ว่าต้องการลบ Header Template นี้? (สามารถกู้คืนได้ผ่านระบบ Soft Delete)',
            type: 'danger',
            iconClass: 'bi-trash-fill text-danger',
            confirmText: 'ลบข้อมูล',
            onConfirm: function () {
                notifyToast('primary', 'กำลังลบ Header Template...');

                $.ajax({
                    url: `/ex-declaration/header-template/${id}`,
                    type: 'POST',
                    data: {
                        _method: 'DELETE',
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (res) {
                        if (res.success !== false) {
                            notifyToast('success', res.message || 'ลบ Header Template สำเร็จ');
                            setTimeout(() => location.reload(), 600);
                        } else {
                            notifyToast('danger', res.message || 'เกิดข้อผิดพลาดในการลบข้อมูล กรุณาลองใหม่อีกครั้ง');
                        }
                    },
                    error: function (xhr) {
                        const errMsg = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'เกิดข้อผิดพลาดในการลบข้อมูล กรุณาลองใหม่อีกครั้ง';
                        if ((xhr.status === 409 || xhr.status === 403) && typeof window.showAlertModal === 'function') {
                            window.showAlertModal({
                                title: 'ไม่สามารถลบเทมเพลตได้',
                                message: errMsg,
                                type: 'warning'
                            });
                        } else {
                            notifyToast('danger', errMsg);
                        }
                        console.error(xhr.responseText);
                    }
                });
            }
        });
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initHeaderTemplatePage(jQuery));
} else {
    initHeaderTemplatePage(jQuery);
}
