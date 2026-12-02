/**
 * Roots School System - Login Interactions (login.js)
 * Clean, beginner-friendly JavaScript for role switching and demo autofill
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Password Visibility Toggle
    const toggleBtn = document.getElementById('togglePassword');
    const passInput = document.getElementById('password');
    const eyeIcon = document.getElementById('eyeIcon');

    if (toggleBtn && passInput) {
        toggleBtn.addEventListener('click', () => {
            const isPassword = passInput.type === 'password';
            passInput.type = isPassword ? 'text' : 'password';
            eyeIcon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    }

    // 2. Role Selector Tabs
    const roleBtns = document.querySelectorAll('.role-btn');
    const roleInput = document.getElementById('roleInput');
    const identityInput = document.getElementById('identity');

    roleBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            // Remove active from all and set on clicked
            roleBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const role = btn.getAttribute('data-role');
            if (roleInput) {
                roleInput.value = role;
            }

            // Update placeholder to guide user
            if (identityInput) {
                if (role === 'admin') identityInput.placeholder = 'admin or admin@roots.edu';
                else if (role === 'teacher') identityInput.placeholder = 'EMP-2026-001 or faculty email';
                else if (role === 'student') identityInput.placeholder = 'ADM-2026-001 or student email';
                else if (role === 'parent') identityInput.placeholder = 'PAR-2026-001 or guardian email';
            }
        });
    });

    // 3. Demo Credentials Quick Fill Buttons
    const demoBtns = document.querySelectorAll('.demo-cred-btn');
    demoBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const role = btn.getAttribute('data-role');
            const user = btn.getAttribute('data-user');
            const pass = btn.getAttribute('data-pass');

            // Switch to the matching role tab
            const targetRoleBtn = document.querySelector(`.role-btn[data-role="${role}"]`);
            if (targetRoleBtn) targetRoleBtn.click();

            // Populate form fields
            if (identityInput) identityInput.value = user;
            if (passInput) passInput.value = pass;
        });
    });
});
