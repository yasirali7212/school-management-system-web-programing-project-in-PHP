/**
 * Roots School System - Main Global JavaScript (main.js)
 * Clean, modular frontend helpers for all dashboard portals
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Mobile Sidebar Navigation Toggle & Backdrop
    const sidebar = document.getElementById('appSidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    const backdrop = document.getElementById('sidebarBackdrop');

    if (toggleBtn && sidebar && backdrop) {
        toggleBtn.addEventListener('click', () => {
            sidebar.classList.toggle('show');
            backdrop.classList.toggle('show');
        });

        backdrop.addEventListener('click', () => {
            sidebar.classList.remove('show');
            backdrop.classList.remove('show');
        });
    }

    // 2. Auto-dismiss Bootstrap alert messages after 6 seconds
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(alert => {
        setTimeout(() => {
            if (typeof bootstrap !== 'undefined' && bootstrap.Alert) {
                const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
                if (bsAlert) bsAlert.close();
            }
        }, 6000);
    });

    // 3. Confirmation Dialog for Destructive (Delete) Buttons
    const deleteButtons = document.querySelectorAll('.btn-confirm-delete');
    deleteButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            const message = btn.getAttribute('data-confirm') || 'Are you sure you want to delete this record?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // 4. Mark All Present Button (Used on Attendance Sheets)
    const markAllBtn = document.getElementById('markAllPresentBtn');
    if (markAllBtn) {
        markAllBtn.addEventListener('click', () => {
            document.querySelectorAll('input[type="radio"][value="Present"]').forEach(r => r.checked = true);
        });
    }

    // 5. Student Homework Submission Modal Handler
    const submitHwModal = document.getElementById('submitHwModal');
    if (submitHwModal) {
        submitHwModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            if (!button) return;
            const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
            const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val || ''; };

            setVal('modalHwId', button.getAttribute('data-hw-id'));
            setText('modalHwTitle', button.getAttribute('data-hw-title'));
            setText('modalHwDesc', button.getAttribute('data-hw-desc'));
            setText('modalHwDue', button.getAttribute('data-hw-due'));
            setVal('modalHwText', button.getAttribute('data-prev-text'));
        });
    }

    // 6. Teacher Homework Review & Grading Modal Handler
    const gradeModal = document.getElementById('gradeModal');
    if (gradeModal) {
        gradeModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            if (!button) return;
            const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
            const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val || ''; };

            setVal('modalSubId', button.getAttribute('data-sub-id'));
            setText('modalStudentName', button.getAttribute('data-student'));
            setVal('modalGradeInput', button.getAttribute('data-grade'));
            setVal('modalFeedbackInput', button.getAttribute('data-feedback'));
        });
    }

    // 7. Exam Marks: Absent Checkbox Toggle Listener
    document.querySelectorAll('.absent-toggle').forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            const studentId = this.getAttribute('data-student-id');
            const markInput = document.querySelector('.mark-input[data-student-id="' + studentId + '"]');
            const gradeBadge = document.querySelector('.grade-badge-' + studentId);
            if (markInput) {
                if (this.checked) {
                    markInput.value = '0';
                    markInput.disabled = true;
                    if (gradeBadge) {
                        gradeBadge.textContent = 'ABS';
                        gradeBadge.className = 'badge bg-danger-subtle text-danger px-2 py-1 fs-6 grade-badge-' + studentId;
                    }
                } else {
                    markInput.disabled = false;
                }
            }
        });
    });
});

/**
 * Universal Password Visibility Toggle Function
 * Used across change password and form inputs
 */
function togglePass(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) {
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        }
    } else {
        input.type = 'password';
        if (icon) {
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    }
}

/**
 * Bulk Attendance Marker Helper
 */
function markAll(status) {
    document.querySelectorAll('.att-radio, input[type="radio"]').forEach(function(radio) {
        if (radio.value === status) {
            radio.checked = true;
        }
    });
}
