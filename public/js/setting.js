function loadSettings() {
    showLoader();
    fetch(API_URL + 'restaurant_settings.php')
        .then(response => response.json())
        .then(data => {
            hideLoader();
            if (data.status === 'success') {
                const settings = data.data;
                document.getElementById('restaurantName').value = settings.restaurant_name;
                document.getElementById('restaurantAddress').value = settings.address;
                document.getElementById('restaurantPhone').value = settings.phone;
                document.getElementById('taxRate').value = settings.tax_rate;
                document.getElementById('serviceFee').value = settings.service_fee;
                if (settings.logo) {
                    document.getElementById('logoPreview').src = settings.logo;
                    document.getElementById('logoPreview').classList.remove('d-none');
                }
            }
        });
}

function saveRestaurantSettings() {
    const restaurant_name = document.getElementById('restaurantName').value;
    const address = document.getElementById('restaurantAddress').value;
    const phone = document.getElementById('restaurantPhone').value;
	const tax_rate = parseFloat(document.getElementById('taxRate').value || '0');
	const service_fee = parseFloat(document.getElementById('serviceFee').value || '0');
    const file = document.getElementById('restaurantLogo').files[0];
	const logoPreviewEl = document.getElementById('logoPreview');
	let logo;
	if (logoPreviewEl && !logoPreviewEl.classList.contains('d-none') && logoPreviewEl.src) {
		logo = logoPreviewEl.src;
	}

    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            logo = e.target.result;
            saveSettingsToDB(restaurant_name, address, phone, logo, tax_rate, service_fee);
        };
        reader.readAsDataURL(file);
    } else {
		saveSettingsToDB(restaurant_name, address, phone, logo, tax_rate, service_fee);
    }
}

function saveSettingsToDB(restaurant_name, address, phone, logo, tax_rate, service_fee) {
    showLoader();
	const payload = { restaurant_name, address, phone, tax_rate, service_fee, currency: 'VNĐ' };
	if (logo !== undefined) {
		payload.logo = logo;
	}
	fetch(API_URL + 'restaurant_settings.php', {
        method: 'PUT',
		headers: { 'Content-Type': 'application/json' },
		body: JSON.stringify(payload)
    })
        .then(response => response.json())
        .then(data => {
            hideLoader();
            showToast(data.message, data.status);
			if (data.status === 'success') {
				loadSettings();
			}
        });
}

function logout() {
    if (confirm('Bạn có muốn đăng xuất?')) {
        window.location.href = '/Quanly/login&reg&forgot/login/login.php'; // Adjust based on your login page
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    // Do not call showSection globally in multi-page app. Attach only
    // element-specific listeners if the elements exist on the page.

    // Attach menu image preview if element exists
    const menuImageEl = document.getElementById('menuImage');
    if (menuImageEl) {
        menuImageEl.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(ev) {
                    const preview = document.getElementById('menuImagePreview');
                    if (preview) {
                        preview.src = ev.target.result;
                        preview.classList.remove('d-none');
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Attach restaurant logo preview if element exists
    const logoEl = document.getElementById('restaurantLogo');
    if (logoEl) {
        logoEl.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(ev) {
                    const preview = document.getElementById('logoPreview');
                    if (preview) {
                        preview.src = ev.target.result;
                        preview.classList.remove('d-none');
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }

	// Auto-load settings data when on settings page
	const restaurantFormEl = document.getElementById('restaurantForm');
	if (restaurantFormEl) {
		loadSettings();
	}
});