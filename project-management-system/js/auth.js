// =============================================
//  auth.js — Login, Register, Forgot Password
//  Now connected to the real PHP backend
// =============================================

/* =========================
   REGISTER
========================= */
async function register() {
    const name      = document.getElementById('regName');
    const email     = document.getElementById('regEmail');
    const password  = document.getElementById('regPassword');
    const terms     = document.getElementById('terms');

    const nameError     = document.getElementById('nameError');
    const emailError    = document.getElementById('regEmailError');
    const passwordError = document.getElementById('regPasswordError');
    const msgBox        = document.getElementById('registerMessage');

    // Reset UI
    [name, email, password].forEach(el => el.classList.remove('input-error', 'input-success', 'shake'));
    [nameError, emailError, passwordError].forEach(el => el.innerText = '');
    msgBox.innerText = '';
    msgBox.style.color = '';

    let hasError = false;
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!name.value.trim()) {
        nameError.innerText = 'Please enter your name';
        name.classList.add('input-error', 'shake');
        setTimeout(() => name.classList.remove('shake'), 300);
        hasError = true;
    } else {
        name.classList.add('input-success');
    }

    if (!email.value.trim()) {
        emailError.innerText = 'Please enter email';
        email.classList.add('input-error', 'shake');
        setTimeout(() => email.classList.remove('shake'), 300);
        hasError = true;
    } else if (!emailPattern.test(email.value)) {
        emailError.innerText = 'Invalid email format';
        email.classList.add('input-error', 'shake');
        setTimeout(() => email.classList.remove('shake'), 300);
        hasError = true;
    } else {
        email.classList.add('input-success');
    }

    if (!password.value.trim()) {
        passwordError.innerText = 'Please enter password';
        password.classList.add('input-error', 'shake');
        setTimeout(() => password.classList.remove('shake'), 300);
        hasError = true;
    } else if (password.value.length < 6) {
        passwordError.innerText = 'Minimum 6 characters required';
        password.classList.add('input-error', 'shake');
        setTimeout(() => password.classList.remove('shake'), 300);
        hasError = true;
    } else {
        password.classList.add('input-success');
    }

    if (terms && !terms.checked) {
        msgBox.style.color = 'red';
        msgBox.innerText = 'You must accept the terms';
        return;
    }

    if (hasError) {
        msgBox.style.color = 'red';
        msgBox.innerText = 'REGISTRATION FAILED ❌';
        return;
    }

    // Disable button to prevent double-submit
    const btn = document.querySelector('button[onclick="register()"]');
    if (btn) btn.disabled = true;

    try {
        await Auth.register({
            full_name: name.value.trim(),
            email:     email.value.trim(),
            password:  password.value.trim(),
        });

        msgBox.style.color = 'green';
        msgBox.innerText = 'REGISTERED SUCCESSFULLY ✅';

        setTimeout(() => { window.location.href = '/project-management-system/pms/auth/login.php'; }, 1000);

    } catch (err) {
        msgBox.style.color = 'red';
        msgBox.innerText = err.message || 'Registration failed ❌';
        if (btn) btn.disabled = false;
    }
}

/* =========================
   LOGIN
========================= */
async function login() {
    const email    = document.getElementById('loginEmail');
    const password = document.getElementById('loginPassword');

    const emailError    = document.getElementById('emailError');
    const passwordError = document.getElementById('passwordError');
    const msgBox        = document.getElementById('loginMessage');

    // Reset UI
    [email, password].forEach(el => el.classList.remove('input-error', 'input-success', 'shake'));
    [emailError, passwordError].forEach(el => el.innerText = '');
    msgBox.innerText = '';
    msgBox.style.color = '';

    let hasError = false;
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const role = document.getElementById('roleSelect')?.value || 'employee';

    if (!email.value.trim()) {
        emailError.innerText = role === 'admin' ? 'Please enter username' : 'Please enter email';
        email.classList.add('input-error', 'shake');
        setTimeout(() => email.classList.remove('shake'), 300);
        hasError = true;
    } else if (role !== 'admin' && !emailPattern.test(email.value.trim())) {
        // Only validate email format for non-admin logins
        emailError.innerText = 'Invalid email format';
        email.classList.add('input-error', 'shake');
        setTimeout(() => email.classList.remove('shake'), 300);
        hasError = true;
    } else {
        email.classList.add('input-success');
    }

    if (!password.value.trim()) {
        passwordError.innerText = 'Please enter password';
        password.classList.add('input-error', 'shake');
        setTimeout(() => password.classList.remove('shake'), 300);
        hasError = true;
    } else {
        password.classList.add('input-success');
    }

    if (hasError) {
        msgBox.style.color = 'red';
        msgBox.innerText = 'LOGIN FAILED ❌';
        return;
    }

    const btn = document.querySelector('button[onclick="login()"]');
    if (btn) btn.disabled = true;

    // role was already read above for validation

    try {
        const res = await Auth.login(email.value.trim(), password.value.trim(), role);

        Session.save(res.user);

        msgBox.style.color = 'green';
        msgBox.innerText = 'LOGIN SUCCESSFUL ✅';

        setTimeout(() => { window.location.href = '/project-management-system/pms/pages/dashboard.php'; }, 1000);

    } catch (err) {
        msgBox.style.color = 'red';
        msgBox.innerText = err.message || 'Wrong email or password ❌';
        email.classList.add('input-error');
        password.classList.add('input-error', 'shake');
        setTimeout(() => password.classList.remove('shake'), 300);
        if (btn) btn.disabled = false;
    }
}

/* =========================
   LOGOUT
========================= */
async function logout() {
    try {
        await Auth.logout();
    } catch (_) {
        // ignore server errors on logout
    }
    Session.clear();
    window.location.href = '/project-management-system/pms/auth/login.php';
}

/* =========================
   FORGOT PASSWORD
========================= */
function sendReset() {
    const email = document.getElementById('forgotEmail');
    const msg   = document.getElementById('forgotMsg');
    const value = email.value.trim();
    const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    msg.innerText = '';
    msg.style.color = '';
    email.classList.remove('input-error', 'input-success', 'shake');

    if (!value) {
        email.classList.add('input-error', 'shake');
        msg.style.color = 'red';
        msg.innerText = 'Please enter your email';
        setTimeout(() => email.classList.remove('shake'), 300);
        return;
    }

    if (!pattern.test(value)) {
        email.classList.add('input-error', 'shake');
        msg.style.color = 'red';
        msg.innerText = 'Invalid email format';
        setTimeout(() => email.classList.remove('shake'), 300);
        return;
    }

    email.classList.add('input-success');
    msg.style.color = 'green';
    msg.innerText = 'RESET LINK SENT SUCCESSFULLY ✅';

    setTimeout(() => {
        email.value = '';
        email.classList.remove('input-success');
        msg.innerText = '';
    }, 1500);
}
