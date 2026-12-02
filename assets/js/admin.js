/**
 * Roots School System - Administrator Scripts (admin.js)
 * Modular frontend helpers for all admin management pages
 */

// 1. User Credential Management Functions
function openEditModal(user) {
    const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val ?? ''; };
    setVal('edit_user_id', user.id);
    setVal('edit_full_name', (user.full_name || user.username) + ' (' + user.role + ')');
    setVal('edit_username', user.username);
    setVal('edit_email', user.email);
    setVal('edit_password', '');
    setVal('edit_status', user.status);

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
function populateSections(classSelectId, sectionSelectId, preselectedSec = null, autoSelectFirst = false) {
    const classSelect = document.getElementById(classSelectId);
    const secSelect = document.getElementById(sectionSelectId);
    if (!classSelect || !secSelect || typeof allSectionsData === 'undefined') return;

    const classId = classSelect.value;
    secSelect.innerHTML = autoSelectFirst ? '' : '<option value="">-- Select Section --</option>';

    const filtered = allSectionsData.filter(s => s.class_id == classId);
    filtered.forEach((s, index) => {
        const opt = document.createElement('option');
        opt.value = s.id;
        opt.textContent = 'Section ' + s.section_name;
        if ((preselectedSec && s.id == preselectedSec) || (autoSelectFirst && !preselectedSec && index === 0)) {
            opt.selected = true;
        }
        secSelect.appendChild(opt);
    });

    if (autoSelectFirst && filtered.length === 0) {
        secSelect.innerHTML = '<option value="">No sections available</option>';
    }
}

function populateSubjects(classSelectId, subjectSelectId, preselectedSub = null) {
    const classSelect = document.getElementById(classSelectId);
    const subSelect = document.getElementById(subjectSelectId);
    if (!classSelect || !subSelect || typeof allSubjectsData === 'undefined') return;

    const classId = classSelect.value;
    subSelect.innerHTML = '<option value="">-- Choose Subject --</option>';

    allSubjectsData.filter(sub => sub.class_id == classId).forEach(sub => {
        const opt = document.createElement('option');
        opt.value = sub.id;
        opt.textContent = sub.subject_name + ' (' + sub.subject_code + ')';
        if (preselectedSub && sub.id == preselectedSub) {
            opt.selected = true;
        }
        subSelect.appendChild(opt);
    });
}

// 3. Document Ready Bindings for Admin Desks
document.addEventListener('DOMContentLoaded', () => {
    const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val ?? ''; };
    const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val ?? ''; };

    // Auto-generate ID on user provisioning modal
    if (document.getElementById('prov_role')) {
        autoGenerateId();
    }

    // Attendance Filter Class -> Section dropdown (auto-picks first section)
    const filterClass = document.getElementById('filterClass');
    if (filterClass) {
        filterClass.addEventListener('change', () => populateSections('filterClass', 'filterSection', null, true));
    }

    // Student Directory Filter Class -> Section dropdown
    const filterClassSelect = document.getElementById('filterClassSelect');
    const filterSectionSelect = document.getElementById('filterSectionSelect');
    if (filterClassSelect && filterSectionSelect && typeof allSectionsData !== 'undefined') {
        filterClassSelect.addEventListener('change', () => {
            const classId = filterClassSelect.value;
            const currentValue = filterSectionSelect.value;
            filterSectionSelect.innerHTML = '<option value="">All Sections</option>';
            allSectionsData.forEach(s => {
                if (!classId || s.class_id == classId) {
                    const opt = document.createElement('option');
                    opt.value = s.id;
                    opt.textContent = classId ? ('Section ' + s.section_name) : ((s.class_name || '') + ' - Sec ' + s.section_name);
                    if (s.id == currentValue) opt.selected = true;
                    filterSectionSelect.appendChild(opt);
                }
            });
        });
    }

    // Dashboard Charts Initialization (admin/index.php)
    const ctxFee = document.getElementById('feeCollectionChart');
    if (ctxFee && typeof Chart !== 'undefined') {
        try {
            const labels = JSON.parse(ctxFee.getAttribute('data-labels') || '[]');
            const values = JSON.parse(ctxFee.getAttribute('data-values') || '[]');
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

            setVal('payFeeId', feeId);
            setText('payStudentName', studentName);
            setText('payFeeTitle', feeTitle);
            setText('payBalance', parseFloat(balance || 0).toLocaleString());
            setVal('payAmountInput', balance);
        });
    }

    // Fee Structure Edit Modal (admin/fees.php)
    document.querySelectorAll('.edit-structure-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('editStructId', btn.dataset.id);
            setVal('editStructClass', btn.dataset.class);
            setVal('editStructTitle', btn.dataset.title);
            setVal('editStructAmount', btn.dataset.amount);
            const m = document.getElementById('editStructureModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Fee Invoice Edit Modal (admin/fees.php)
    document.querySelectorAll('.edit-invoice-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('editInvId', btn.dataset.id);
            setVal('editInvTitle', btn.dataset.title);
            setVal('editInvAmount', btn.dataset.amount);
            setVal('editInvDiscount', btn.dataset.discount);
            setVal('editInvFine', btn.dataset.fine);
            setVal('editInvDueDate', btn.dataset.duedate);
            const m = document.getElementById('editInvoiceModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Exam Scheduler Class -> Subject Populator (admin/examinations.php)
    const schedClass = document.getElementById('schedClassSelect');
    if (schedClass) {
        schedClass.addEventListener('change', () => populateSubjects('schedClassSelect', 'schedSubjectSelect'));
    }

    // Edit Exam Modal (admin/examinations.php)
    document.querySelectorAll('.edit-exam-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('editExamId', btn.dataset.id);
            setVal('editExamName', btn.dataset.name);
            setVal('editExamType', btn.dataset.type);
            setVal('editExamSession', btn.dataset.session);
            setVal('editExamStart', btn.dataset.start);
            setVal('editExamEnd', btn.dataset.end);
            const m = document.getElementById('editExamModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Subject & Section Allocator Populator (admin/subjects.php)
    const assignClass = document.getElementById('assignClassSelect');
    if (assignClass) {
        assignClass.addEventListener('change', () => {
            populateSections('assignClassSelect', 'assignSectionSelect');
            populateSubjects('assignClassSelect', 'assignSubjectSelect');
        });
    }

    // Edit Subject Modal (admin/subjects.php)
    document.querySelectorAll('.edit-subject-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('editSubjectId', btn.dataset.id);
            setVal('editSubjectName', btn.dataset.name);
            setVal('editSubjectCode', btn.dataset.code);
            setVal('editSubjectClass', btn.dataset.class);
            const m = document.getElementById('editSubjectModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // View Teacher Profile Modal (admin/teachers.php)
    document.querySelectorAll('.view-teacher-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setText('viewTeacherName', btn.dataset.name);
            setText('viewTeacherEmpId', btn.dataset.empid);
            setText('viewTeacherStatus', btn.dataset.status);
            setText('viewTeacherSalary', btn.dataset.salary);
            setText('viewTeacherQual', btn.dataset.qual);
            setText('viewTeacherSpec', btn.dataset.spec);
            setText('viewTeacherGender', btn.dataset.gender);
            setText('viewTeacherPhone', btn.dataset.phone);
            setText('viewTeacherJoining', btn.dataset.joining);
            setText('viewTeacherEmail', btn.dataset.email);
            setText('viewTeacherClassTeacher', btn.dataset.classteacher);
            setText('viewTeacherAddress', btn.dataset.address);
            setText('viewTeacherSubjects', btn.dataset.subjects);
            setText('viewTeacherClasses', btn.dataset.classes);
            const m = document.getElementById('viewTeacherModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Teacher Edit Modal (admin/teachers.php)
    document.querySelectorAll('.edit-teacher-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('editTeacherId', btn.dataset.id);
            setVal('editTeacherEmpId', btn.dataset.empid);
            setVal('editTeacherFirst', btn.dataset.first);
            setVal('editTeacherLast', btn.dataset.last);
            setVal('editTeacherGender', btn.dataset.gender);
            setVal('editTeacherPhone', btn.dataset.phone);
            setVal('editTeacherEmail', btn.dataset.email);
            setVal('editTeacherQual', btn.dataset.qual);
            setVal('editTeacherSpec', btn.dataset.spec);
            setVal('editTeacherJoining', btn.dataset.joining);
            setVal('editTeacherSalary', btn.dataset.salary);
            setVal('editTeacherStatus', btn.dataset.status);
            setVal('editTeacherAddress', btn.dataset.address);

            const m = document.getElementById('editTeacherModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Teacher Delete Modal (admin/teachers.php)
    document.querySelectorAll('.delete-teacher-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('deleteTeacherId', btn.dataset.id);
            setText('deleteTeacherName', btn.dataset.name);
            const m = document.getElementById('deleteTeacherModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Student Edit Modal (admin/students.php)
    document.querySelectorAll('.edit-student-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('editStudentId', btn.dataset.id);
            setVal('editAdmissionNo', btn.dataset.adm);
            setVal('editFirstName', btn.dataset.first);
            setVal('editLastName', btn.dataset.last);
            setVal('editFatherName', btn.dataset.father);
            setVal('editGender', btn.dataset.gender);
            setVal('editDob', btn.dataset.dob);
            setVal('editAdmissionDate', btn.dataset.admdate);
            setVal('editRollNo', btn.dataset.roll);
            setVal('editClassId', btn.dataset.class);
            populateSections('editClassId', 'editSectionId', btn.dataset.section, false);
            setVal('editParentId', btn.dataset.parent);
            setVal('editPhone', btn.dataset.phone);
            setVal('editGuardianPhone', btn.dataset.gphone);
            setVal('editEmail', btn.dataset.email);
            setVal('editAddress', btn.dataset.address);
            setVal('editPrevSchool', btn.dataset.prevschool);
            setVal('editStatus', btn.dataset.status);

            const m = document.getElementById('editStudentModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Student Delete Modal (admin/students.php)
    document.querySelectorAll('.delete-student-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('deleteStudentId', btn.dataset.id);
            setText('deleteStudentName', btn.dataset.name);
            const m = document.getElementById('deleteStudentModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Auto-open Add / Edit student modal when navigated via URL action
    if (typeof autoOpenStudentAction !== 'undefined' && autoOpenStudentAction) {
        if (autoOpenStudentAction === 'new') {
            const m = document.getElementById('addStudentModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        } else {
            const targetBtn = document.querySelector(`.edit-student-btn[data-id="${autoOpenStudentAction}"]`);
            if (targetBtn) targetBtn.click();
        }
    }

    // Student Section Populator Triggers
    const modalClass = document.getElementById('modalClassSelect');
    if (modalClass) {
        modalClass.addEventListener('change', () => populateSections('modalClassSelect', 'modalSectionSelect'));
    }
    const editClass = document.getElementById('editClassId');
    if (editClass) {
        editClass.addEventListener('change', () => populateSections('editClassId', 'editSectionId'));
    }

    // Edit Class Modal (admin/classes.php)
    document.querySelectorAll('.edit-class-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('editClassId', btn.dataset.id);
            setVal('editClassName', btn.dataset.name);
            setVal('editClassLevel', btn.dataset.level);
            const m = document.getElementById('editClassModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Edit Section Modal (admin/classes.php)
    document.querySelectorAll('.edit-section-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('editSectionId', btn.dataset.id);
            setVal('editSectionClass', btn.dataset.class);
            setVal('editSectionName', btn.dataset.name);
            setVal('editSectionRoom', btn.dataset.room);
            setVal('editSectionCapacity', btn.dataset.capacity);
            setVal('editSectionTeacher', btn.dataset.teacher);
            const m = document.getElementById('editSectionModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Timetable Add/Edit Modal Cascade & Edit Period Modal (admin/timetables.php)
    const ttAddClass = document.getElementById('ttAddClassSelect');
    if (ttAddClass) {
        ttAddClass.addEventListener('change', () => {
            populateSections('ttAddClassSelect', 'ttAddSectionSelect', null, true);
            populateSubjects('ttAddClassSelect', 'ttAddSubjectSelect');
        });
    }
    const ttEditClass = document.getElementById('ttEditClassSelect');
    if (ttEditClass) {
        ttEditClass.addEventListener('change', () => {
            populateSections('ttEditClassSelect', 'ttEditSectionSelect', null, true);
            populateSubjects('ttEditClassSelect', 'ttEditSubjectSelect');
        });
    }
    document.querySelectorAll('.edit-period-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('editPeriodId', btn.dataset.id);
            setVal('ttEditClassSelect', btn.dataset.class);
            populateSections('ttEditClassSelect', 'ttEditSectionSelect', btn.dataset.section, false);
            populateSubjects('ttEditClassSelect', 'ttEditSubjectSelect', btn.dataset.subject);
            setVal('ttEditTeacherSelect', btn.dataset.teacher);
            setVal('ttEditDaySelect', btn.dataset.day);
            setVal('ttEditStartInput', btn.dataset.start);
            setVal('ttEditEndInput', btn.dataset.end);
            setVal('ttEditRoomInput', btn.dataset.room);
            const m = document.getElementById('editPeriodModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });

    // Edit Announcement Modal (admin/announcements.php)
    document.querySelectorAll('.edit-notice-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            setVal('editNoticeId', btn.dataset.id);
            setVal('editNoticeTitle', btn.dataset.title);
            setVal('editNoticeContent', btn.dataset.content);
            setVal('editNoticeRole', btn.dataset.role);
            setVal('editNoticeStart', btn.dataset.start);
            setVal('editNoticeExpiry', btn.dataset.expiry);
            const m = document.getElementById('editNoticeModal');
            if (m && typeof bootstrap !== 'undefined') new bootstrap.Modal(m).show();
        });
    });
});
