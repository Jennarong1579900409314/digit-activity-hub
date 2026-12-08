const GOOGLE_SCRIPT_URL = 'api/index.php';
window.currentStudent = null;

// Helper API Call (with automatic CSRF token refresh & retry for Campus Wi-Fi sessions)
window.apiCall = async function(action, params = {}, _retried = false) {
    try {
        const formData = new FormData();
        formData.append('action', action);
        
        // Inject CSRF Token
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        if (csrfMeta) {
            formData.append('csrf_token', csrfMeta.content);
        }

        for (const key in params) {
            formData.append(key, params[key]);
        }
        const response = await fetch(GOOGLE_SCRIPT_URL, {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        if (data && data.csrf_error && data.csrf_token && !_retried) {
            if (csrfMeta) csrfMeta.setAttribute('content', data.csrf_token);
            return await window.apiCall(action, params, true);
        }
        return data;
    } catch (e) {
        console.error("API Error:", e);
        return { success: false, message: 'การเชื่อมต่อขัดข้อง กรุณาตรวจสอบสัญญาณอินเทอร์เน็ตแล้วลองใหม่อีกครั้ง' };
    }
};

window.checkStudentSession = function() {
    const studentData = sessionStorage.getItem('digit_student');
    if (studentData && studentData !== 'null') {
        try {
            const parsed = JSON.parse(studentData);
            if (parsed && typeof parsed === 'object' && parsed.id) {
                window.currentStudent = parsed;
                return true;
            }
        } catch(e) {}
        sessionStorage.removeItem('digit_student');
    }
    return false;
};

window.handleStudentLogin = async function(e) {
    e.preventDefault();
    const btn = document.getElementById('btn-student-login');
    const idInput = document.getElementById('student-id');
    const errorMsg = document.getElementById('login-error-msg');
    
    if(!btn || !idInput) return;
    
    const id = idInput.value.trim();
    
    if(!id) {
        errorMsg.textContent = 'กรุณากรอกรหัสนักศึกษา';
        errorMsg.classList.remove('hidden');
        return;
    }
    
    btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin"></i> กำลังตรวจสอบ...';
    btn.disabled = true;
    errorMsg.classList.add('hidden');
    
    try {
        const pwInput = document.getElementById('student-password');
        const password = pwInput ? pwInput.value : '';
        const res = await window.apiCall('loginStudent', { student_id: id, password });
        if(res.success && res.data) {
            sessionStorage.setItem('digit_student', JSON.stringify(res.data));
            window.location.reload();
        } else {
            Swal.fire({
                icon: 'error',
                title: 'เข้าสู่ระบบไม่สำเร็จ',
                text: res.message || 'รหัสนักศึกษาไม่ถูกต้อง',
                confirmButtonColor: '#2563eb'
            });
            btn.innerHTML = 'เข้าสู่ระบบ';
            btn.disabled = false;
        }
    } catch(e) {
        Swal.fire({
            icon: 'error',
            title: 'ข้อผิดพลาดเครือข่าย',
            text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้',
            confirmButtonColor: '#2563eb'
        });
        btn.innerHTML = 'เข้าสู่ระบบ';
        btn.disabled = false;
    }
};

window.handleStudentLogout = function() {
    sessionStorage.removeItem('digit_student');
    window.location.reload();
};
