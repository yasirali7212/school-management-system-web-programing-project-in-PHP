/**
 * Roots School System - Administrator Scripts (admin.js)
 * Clean, modular frontend helpers for all admin management pages
 */

// 1. User Credential Management Functions
function openEditModal(user) {
    const idInput = document.getElementById('edit_user_id');
    const nameInput = document.getElementById('edit_full_name');
    const userInput = document.getElementById('edit_username');
    const emailInput = document.getElementById('edit_email');
    const passInput = document.getElementById('edit_password');
    const statusInput = document.getElementById('edit_status');

    if (idInput) idInput.value = user.id;
    if (nameInput) nameInput.value = (user.full_name || user.username) + ' (' + user.role + ')';
    if (userInput) userInput.value = user.username;
    if (emailInput) emailInput.value = user.email;
    if (passInput) passInput.value = '';
    if (statusInput) statusInput.value = user.status;

    const modalEl = document.getElementById('editModal');
    if (modalEl && typeof bootstrap !== 'undefined') {
        new bootstrap.Modal(modalEl).show();
    }
}

function handleRoleSwitch(role) {
    const studentFields = document.getElementById('roleFieldsStudent');
    const teacherFields = document.getElementById('roleFieldsTeacher');
    const parentFields = document.getElementById('roleFieldsParent');

    if (studentFields) studentFields.classList.toggle('d-none', role !== 'student');
    if (teacherFields) teacherFields.classList.toggle('d-none', role !== 'teacher');
    if (parentFields) parentFields.classList.toggle('d-none', role !== 'parent');

    autoGenerateId();
}

function autoGenerateId() {
    const roleEl = document.getElementById('prov_role');
    const targetInput = document.getElementById('prov_unique_id');
    if (!roleEl || !targetInput) return;

    const role = roleEl.value;
    const rand = Math.floor(100 + Math.random() * 900);
    const year = new Date().getFullYear();
    let prefix = 'ADM-' + year + '-';
    if (role === 'teacher') prefix = 'EMP-' + year + '-';
    else if (role === 'parent') prefix = 'PAR-' + year + '-';

    targetInput.value = prefix + rand;
}

function generateRandomPass(targetInputId) {
    const chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$';
    let pass = '';
    for (let i = 0; i < 8; i++) {
        pass += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    const input = document.getElementById(targetInputId);
    if (input) input.value = pass;
}

function copyText(txt) {
    if (!txt) return;
    navigator.clipboard.writeText(txt).then(() => {
        alert('Copied to clipboard: ' + txt);
    }).catch(() => {
        prompt('Copy your text below:', txt);
    });
}

function copySlipDetails() {
    const slip = document.getElementById('slipContainer');
    if (!slip) return;
    copyText(slip.innerText.trim());
}

// 2. Class & Section Dynamic Populator
function populateSections(classSelectId, sectionSelectId, preselectedSec = null) {
    const classSelect = document.getElementById(classSelectId);
    const secSelect = document.getElementById(sectionSelectId);
    if (!classSelect || !secSelect || typeof allSectionsData === 'undefined') return;

    const classId = classSelect.value;
    secSelect.innerHTML = '<option value="">-- Select Section --</option>';

    const filtered = allSectionsData.filter(s => s.class_id == classId);
    filtered.forEach(s => {
        const opt = document.createElement('option');
        opt.value = s.id;
        opt.textContent = 'Section ' + s.section_name;
        if (preselectedSec && s.id == preselectedSec) {
            opt.selected = true;
        }
        secSelect.appendChild(opt);
    });
}

// 3. Document Ready Bindings for Admin Desks
document.addEventListener('DOMContentLoaded', () => {
    // Auto-generate ID on user provisioning modal
    if (document.getElementById('prov_role')) {
        autoGenerateId();
    }

    // Attendance Filter Class -> Section dropdown
    const filterClass = document.getElementById('filterClass');
    if (filterClass) {
        filterClass.addEventListener('change', () => populateSections('filterClass', 'filterSection'));
    }

    // Dashboard Charts Initialization (admin/index.php)
    const ctxFee = document.getElementById('feeCollectionChart');
    if (ctxFee && typeof Chart !== 'undefined') {
        const rawLabels = ctxFee.getAttribute('data-labels') || '[]';
        const rawValues = ctxFee.getAttribute('data-values') || '[]';
        try {
            const labels = JSON.parse(rawLabels);
            const values = JSON.parse(rawValues);
            new Chart(ctxFee, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        data: values,
                        backgroundColor: '#1e3a8a',
                        borderRadius: 4,
                        barThickness: 28
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: '#f1f5f9' },
                            ticks: { callback: v => 'PKR ' + Number(v).toLocaleString(), font: { size: 11 } }
                        },
                        x: { grid: { display: false }, ticks: { font: { size: 11 } } }
                    }
                }
            });
        } catch (e) {
            console.warn('Fee chart init error:', e);
        }
    }

    const ctxAtt = document.getElementById('attendanceDoughnutChart');
    if (ctxAtt && typeof Chart !== 'undefined') {
        const p = Number(ctxAtt.getAttribute('data-present') || 0);
        const a = Number(ctxAtt.getAttribute('data-absent') || 0);
        const l = Number(ctxAtt.getAttribute('data-late') || 0);
        const lv = Number(ctxAtt.getAttribute('data-leave') || 0);

        new Chart(ctxAtt, {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Absent', 'Late', 'Leave'],
                datasets: [{
                    data: [p, a, l, lv],
                    backgroundColor: ['#15803d', '#b91c1c', '#b45309', '#0369a1'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } }
                },
                cutout: '72%'
            }
        });
    }

    // Fee Payment Modal Handler (admin/fees.php)
    const payModal = document.getElementById('payModal');
    if (payModal) {
        payModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            if (!button) return;
            const feeId = button.getAttribute('data-fee-id');
            const studentName = button.getAttribute('data-student');
            const feeTitle = button.getAttribute('data-title');
            const balance = button.getAttribute('data-balance');

            const idEl = document.getElementById('payFeeId');
            const nameEl = document.getElementById('payStudentName');
            const titleEl = document.getElementById('payFeeTitle');
            const balEl = document.getElementById('payBalance');
            const amtEl = document.getElementById('payAmountInput');

            if (idEl) idEl.value = feeId || '';
            if (nameEl) nameEl.textContent = studentName || '';
            if (titleEl) titleEl.textContent = feeTitle || '';
            if (balEl) balEl.textContent = parseFloat(balance || 0).toLocaleString();
            if (amtEl) amtEl.value = balance || '';
        });
    }

    // Exam Scheduler Class -> Subject Populator (admin/examinations.php)
    const schedClass = document.getElementById('schedClassSelect');
    const schedSub = document.getElementById('schedSubjectSelect');
    if (schedClass && schedSub && typeof allSubjectsData !== 'undefined') {
        schedClass.addEventListener('change', () => {
            const cId = schedClass.value;
            schedSub.innerHTML = '<option value="">Select Subject</option>';
            allSubjectsData.filter(s => s.class_id == cId).forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.subject_name + ' (' + s.subject_code + ')';
                schedSub.appendChild(opt);
            });
        });
    }

    // Subject & Section Allocator Populator (admin/subjects.php)
    const assignClass = document.getElementById('assignClassSelect');
    const assignSec = document.getElementById('assignSectionSelect');
    const assignSub = document.getElementById('assignSubjectSelect');
    if (assignClass && assignSec && assignSub && typeof allSectionsData !== 'undefined' && typeof allSubjectsData !== 'undefined') {
        assignClass.addEventListener('change', () => {
            const classId = assignClass.value;
            assignSec.innerHTML = '<option value="">Select Section</option>';
            allSectionsData.filter(s => s.class_id == classId).forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = 'Section ' + s.section_name;
                assignSec.appendChild(opt);
            });

            assignSub.innerHTML = '<option value="">Select Subject</option>';
            allSubjectsData.filter(sub => sub.class_id == classId).forEach(sub => {
                const opt = document.createElement('option');
                opt.value = sub.id;
                opt.textContent = sub.subject_name + ' (' + sub.subject_code + ')';
                assignSub.appendChild(opt);
            });
        });
    }

    // Teacher Edit Modal
    const editTeacherBtns = document.querySelectorAll('.edit-teacher-btn');
    editTeacherBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
            setVal('editTeacherId', btn.dataset.id);
            setVal('editTeacherFirst', btn.dataset.first);
            setVal('editTeacherLast', btn.dataset.last);
            setVal('editTeacherGender', btn.dataset.gender);
            setVal('editTeacherPhone', btn.dataset.phone);
            setVal('editTeacherEmail', btn.dataset.email);
            setVal('editTeacherQual', btn.dataset.qual);
            setVal('editTeacherSalary', btn.dataset.salary);
            setVal('editTeacherAddress', btn.dataset.address);

            const m = document.getElementById('editTeacherModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Teacher Delete Modal
    const deleteTeacherBtns = document.querySelectorAll('.delete-teacher-btn');
    deleteTeacherBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const idInput = document.getElementById('deleteTeacherId');
            const nameEl = document.getElementById('deleteTeacherName');
            if (idInput) idInput.value = btn.dataset.id;
            if (nameEl) nameEl.textContent = btn.dataset.name;

            const m = document.getElementById('deleteTeacherModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Student Edit Modal
    const editStudentBtns = document.querySelectorAll('.edit-student-btn');
    editStudentBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val || ''; };
            setVal('editStudentId', btn.dataset.id);
            setVal('editFirstName', btn.dataset.first);
            setVal('editLastName', btn.dataset.last);
            setVal('editGender', btn.dataset.gender);
            setVal('editDob', btn.dataset.dob);
            setVal('editRollNo', btn.dataset.roll);
            setVal('editClassId', btn.dataset.class);
            populateSections('editClassId', 'editSectionId', btn.dataset.section);
            setVal('editParentId', btn.dataset.parent);
            setVal('editPhone', btn.dataset.phone);
            setVal('editAddress', btn.dataset.address);
            setVal('editStatus', btn.dataset.status);

            const m = document.getElementById('editStudentModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Student Delete Modal
    const deleteStudentBtns = document.querySelectorAll('.delete-student-btn');
    deleteStudentBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const idInput = document.getElementById('deleteStudentId');
            const nameEl = document.getElementById('deleteStudentName');
            if (idInput) idInput.value = btn.dataset.id;
            if (nameEl) nameEl.textContent = btn.dataset.name;

            const m = document.getElementById('deleteStudentModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Student Section Populator Triggers
    const modalClass = document.getElementById('modalClassSelect');
    if (modalClass) {
        modalClass.addEventListener('change', () => populateSections('modalClassSelect', 'modalSectionSelect'));
    }
    const editClass = document.getElementById('editClassId');
    if (editClass) {
        editClass.addEventListener('change', () => populateSections('editClassId', 'editSectionId'));
    }

    // 6. Chart.js Initializers for Admin Dashboard (Executive Overview)
    const ctxFee = document.getElementById('feeCollectionChart');
    if (ctxFee && typeof Chart !== 'undefined') {
        let feeLabels = ['Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov'];
        let feeValues = [0, 0, 0, 0, 0, 0];
        try {
            if (ctxFee.dataset.labels) feeLabels = JSON.parse(ctxFee.dataset.labels);
            if (ctxFee.dataset.values) feeValues = JSON.parse(ctxFee.dataset.values);
        } catch (e) {
            console.error('Failed to parse fee chart data', e);
        }

        new Chart(ctxFee, {
            type: 'bar',
            data: {
                labels: feeLabels,
                datasets: [{
                    data: feeValues,
                    backgroundColor: '#1e3a8a',
                    borderRadius: 4,
                    barThickness: 28
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f1f5f9' },
                        ticks: {
                            callback: value => 'PKR ' + Number(value).toLocaleString(),
                            font: { size: 11 }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 11 } }
                    }
                }
            }
        });
    }

    const ctxAtt = document.getElementById('attendanceDoughnutChart');
    if (ctxAtt && typeof Chart !== 'undefined') {
        const p = parseInt(ctxAtt.dataset.present || '0', 10);
        const a = parseInt(ctxAtt.dataset.absent || '0', 10);
        const lt = parseInt(ctxAtt.dataset.late || '0', 10);
        const lv = parseInt(ctxAtt.dataset.leave || '0', 10);

        new Chart(ctxAtt, {
            type: 'doughnut',
            data: {
                labels: ['Present', 'Absent', 'Late', 'Leave'],
                datasets: [{
                    data: [p, a, lt, lv],
                    backgroundColor: ['#15803d', '#b91c1c', '#b45309', '#0369a1'],
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 10, font: { size: 11 } }
                    }
                },
                cutout: '72%'
            }
        });
    }
});
