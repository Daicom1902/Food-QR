// Login functionality for MVC

async function handleLogin(event) {
    event.preventDefault();
    
    const tendangnhap = document.getElementById('tendangnhap').value.trim();
    const password = document.getElementById('password').value;
    const errorDiv = document.getElementById('loginError');
    const btnText = document.getElementById('loginBtnText');
    const spinner = document.getElementById('loginSpinner');

    // Validation
    if (!tendangnhap || !password) {
        errorDiv.style.display = 'block';
        errorDiv.textContent = 'Vui lòng nhập đầy đủ thông tin';
        return;
    }

    // Show loading
    btnText.classList.add('d-none');
    spinner.classList.remove('d-none');
    errorDiv.style.display = 'none';

    const payload = {
        username: tendangnhap,
        password: password
    };

    try {
        const response = await fetch('/Quanly/public/api/auth/login', {
            method: 'POST',
            headers: { 
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        console.log('Response status:', response.status);
        console.log('Response headers:', response.headers);
        
        const responseText = await response.text();
        console.log('Response text:', responseText);
        
        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('JSON parse error:', parseError);
            console.error('Raw response:', responseText);
            errorDiv.style.display = 'block';
            errorDiv.textContent = 'Lỗi: Server trả về dữ liệu không hợp lệ';
            return;
        }

        if (data.status === 'success') {
            // Redirect to dashboard
            window.location.href = '/Quanly/public/admin/dashboard';
        } else {
            console.error('Login failed:', data);
            errorDiv.style.display = 'block';
            errorDiv.textContent = data.message || 'Đăng nhập thất bại';
        }
    } catch (error) {
        console.error('Login error:', error);
        console.error('Error stack:', error.stack);
        errorDiv.style.display = 'block';
        errorDiv.textContent = 'Lỗi kết nối: ' + error.message;
    } finally {
        // Hide loading
        btnText.classList.remove('d-none');
        spinner.classList.add('d-none');
    }
}

// Auto-focus on username field
document.addEventListener('DOMContentLoaded', () => {
    const usernameInput = document.getElementById('tendangnhap');
    if (usernameInput) {
        usernameInput.focus();
    }
});
