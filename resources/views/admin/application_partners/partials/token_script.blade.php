<script type="module">
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('applicationPartnerForm');
        const tokenInput = document.getElementById('token');
        const btnGenerate = document.getElementById('btnGenerateToken');
        const btnToggle = document.getElementById('btnToggleToken');
        const btnCopy = document.getElementById('btnCopyToken');
        const btnSubmit = document.getElementById('btnSubmitPartner');
        const regeneratedNotice = document.getElementById('token_regenerated_notice');

        if (!form || !tokenInput) {
            return;
        }

        const isEditMode = form.dataset.isEdit === 'true';

        /**
         * Generate a cryptographically secure 64-character alphanumeric token.
         */
        function generateSecureToken(length = 64) {
            const charset = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
            const values = new Uint32Array(length);
            window.crypto.getRandomValues(values);
            let result = '';
            for (let i = 0; i < length; i++) {
                result += charset[values[i] % charset.length];
            }
            return result;
        }

        function setTokenVisibility(visible) {
            tokenInput.type = visible ? 'text' : 'password';
            if (btnToggle) {
                btnToggle.setAttribute('aria-pressed', visible ? 'true' : 'false');
                const icon = btnToggle.querySelector('i');
                if (icon) {
                    icon.className = visible ? 'bi bi-eye-slash' : 'bi bi-eye';
                }
            }
        }

        function applyGeneratedToken() {
            tokenInput.value = generateSecureToken(64);
            tokenInput.setCustomValidity('');
            setTokenVisibility(true);

            if (regeneratedNotice) {
                regeneratedNotice.classList.remove('d-none');
            }

            if (typeof window.showToast === 'function') {
                const msg = isEditMode
                    ? 'สร้าง Token ใหม่แล้ว กรุณาคัดลอกและกด Save Changes เพื่อบันทึก'
                    : 'สร้าง Token ใหม่เรียบร้อยแล้ว';
                window.showToast(isEditMode ? 'warning' : 'success', msg);
            }
        }

        if (btnGenerate) {
            btnGenerate.addEventListener('click', function() {
                if (isEditMode) {
                    window.showConfirmModal({
                        title: 'ยืนยันการ Generate Token ใหม่',
                        message: 'การสร้าง Token ใหม่จะทำให้ Token เดิมไม่สามารถใช้งานได้หลังจากบันทึก ซึ่งอาจส่งผลกระทบต่อ Application ที่นำ Token เดิมไปเชื่อมต่อใช้งานแล้ว คุณต้องการสร้าง Token ใหม่ใช่หรือไม่?',
                        type: 'warning',
                        iconClass: 'bi-exclamation-triangle-fill text-warning',
                        confirmText: 'ยืนยันสร้าง Token ใหม่',
                        cancelText: 'ยกเลิก',
                        onConfirm: function() {
                            applyGeneratedToken();
                        }
                    });
                } else {
                    applyGeneratedToken();
                }
            });
        }

        if (btnToggle) {
            btnToggle.addEventListener('click', function() {
                setTokenVisibility(tokenInput.type === 'password');
            });
        }

        if (btnCopy) {
            btnCopy.addEventListener('click', async function() {
                const value = tokenInput.value.trim();
                if (!value) {
                    if (typeof window.showToast === 'function') {
                        window.showToast('warning', 'ยังไม่มี Token สำหรับคัดลอก');
                    }
                    return;
                }

                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(value);
                    } else {
                        const prevType = tokenInput.type;
                        tokenInput.type = 'text';
                        tokenInput.select();
                        document.execCommand('copy');
                        tokenInput.type = prevType;
                    }

                    if (typeof window.showToast === 'function') {
                        window.showToast('success', 'คัดลอก Token ไปยังคลิปบอร์ดแล้ว');
                    }
                } catch (err) {
                    if (typeof window.showToast === 'function') {
                        window.showToast('danger', 'ไม่สามารถคัดลอก Token ได้ กรุณาคัดลอกด้วยตนเอง');
                    }
                }
            });
        }

        // Prevent double submission after valid form submit
        form.addEventListener('submit', function() {
            if (form.checkValidity() && btnSubmit) {
                btnSubmit.disabled = true;
            }
        });
    });
</script>
