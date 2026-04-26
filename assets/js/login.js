// ============================================================
//  assets/js/login.js
//  Login Page JavaScript — Duty Roster Management System
// ============================================================

// -------------------------------------------------------
//  Switch Role Tab
// -------------------------------------------------------
function switchRole(role, el) {
    // Update active tab
    document.querySelectorAll('.role-tab').forEach(t => t.classList.remove('active'));
    el.classList.add('active');

    // Show hint for student leader
    const hint = document.getElementById('hint-text');
    hint.classList.toggle('show', role === 'leader');

    // Update username placeholder
    const input = document.getElementById('username');
    const placeholders = {
        headmaster: 'Enter your employee number',
        teacher:    'Enter your employee number',
        leader:     'Example: SG/001/2026'
    };
    input.placeholder = placeholders[role] || 'Enter your username';
    input.focus();
}

// -------------------------------------------------------
//  Toggle Password Visibility
// -------------------------------------------------------
function togglePassword() {
    const pw   = document.getElementById('password');
    const icon = document.getElementById('pw-icon');

    if (pw.type === 'password') {
        pw.type        = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        pw.type        = 'password';
        icon.className = 'bi bi-eye';
    }
}

// -------------------------------------------------------
//  Handle Form Submit — Show Loading State
// -------------------------------------------------------
function handleSubmit(form) {
    const username = document.getElementById('username').value.trim();
    const password = document.getElementById('password').value.trim();

    // Basic client-side check
    if (!username || !password) {
        return false;
    }

    const btn = document.getElementById('loginBtn');
    btn.classList.add('loading');
    btn.disabled = true;

    // Safety timeout — re-enable after 8s in case of server delay
    setTimeout(() => {
        btn.classList.remove('loading');
        btn.disabled = false;
    }, 8000);

    return true;
}