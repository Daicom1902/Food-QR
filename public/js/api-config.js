/**
 * API Configuration
 * Cấu hình API endpoints cho MVC architecture
 */

// Base API URL
const API_BASE_URL = '/Quanly/public/api/';

// API Endpoints
const API = {
    // Authentication
    AUTH: {
        LOGIN: API_BASE_URL + 'auth/login',
        REGISTER: API_BASE_URL + 'auth/register',
        LOGOUT: API_BASE_URL + 'auth/logout',
        ME: API_BASE_URL + 'auth/me'
    },

    // Menu
    MENU: {
        LIST: API_BASE_URL + 'menu',
        CREATE: API_BASE_URL + 'menu',
        UPDATE: (id) => API_BASE_URL + 'menu/' + id,
        DELETE: (id) => API_BASE_URL + 'menu/' + id,
        SHOW: (id) => API_BASE_URL + 'menu/' + id,
        SEARCH: API_BASE_URL + 'menu/search'
    },

    // Categories
    CATEGORIES: {
        LIST: API_BASE_URL + 'categories',
        CREATE: API_BASE_URL + 'categories',
        UPDATE: (id) => API_BASE_URL + 'categories/' + id,
        DELETE: (id) => API_BASE_URL + 'categories/' + id,
        SHOW: (id) => API_BASE_URL + 'categories/' + id
    },

    // Tables
    TABLES: {
        LIST: API_BASE_URL + 'tables',
        CREATE: API_BASE_URL + 'tables',
        UPDATE: (id) => API_BASE_URL + 'tables/' + id,
        DELETE: (id) => API_BASE_URL + 'tables/' + id
    },

    // Orders
    ORDERS: {
        LIST: API_BASE_URL + 'orders',
        CREATE: API_BASE_URL + 'orders',
        UPDATE: (id) => API_BASE_URL + 'orders/' + id,
        DELETE: (id) => API_BASE_URL + 'orders/' + id,
        SHOW: (id) => API_BASE_URL + 'orders/' + id,
        REPORT: API_BASE_URL + 'orders/report',
        TOP_SELLING: API_BASE_URL + 'orders/top-selling'
    },

    // Users
    USERS: {
        LIST: API_BASE_URL + 'users',
        CREATE: API_BASE_URL + 'users',
        UPDATE: (id) => API_BASE_URL + 'users/' + id,
        DELETE: (id) => API_BASE_URL + 'users/' + id,
        SHOW: (id) => API_BASE_URL + 'users/' + id,
        SEARCH: API_BASE_URL + 'users/search',
        CHANGE_PASSWORD: (id) => API_BASE_URL + 'users/' + id + '/change-password'
    },

    // Settings
    SETTINGS: {
        GET: API_BASE_URL + 'settings',
        UPDATE: API_BASE_URL + 'settings',
        RESET: API_BASE_URL + 'settings/reset'
    }
};

// Helper function để gọi API
class APIClient {
    static async request(url, options = {}) {
        const defaultOptions = {
            headers: {
                'Content-Type': 'application/json',
            }
        };

        const config = { ...defaultOptions, ...options };
        const isFormData = config.body instanceof FormData;

        if (isFormData) {
            delete config.headers['Content-Type'];
        }

        try {
            const response = await fetch(url, config);
            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Request failed');
            }

            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    static async get(url) {
        return this.request(url, { method: 'GET' });
    }

    static async post(url, body) {
        if (body instanceof FormData) {
            return this.request(url, {
                method: 'POST',
                body
            });
        }

        return this.request(url, {
            method: 'POST',
            body: JSON.stringify(body)
        });
    }

    static async put(url, body) {
        if (body instanceof FormData) {
            body.append('_method', 'PUT');
            return this.request(url, {
                method: 'POST',
                body
            });
        }

        return this.request(url, {
            method: 'PUT',
            body: JSON.stringify(body)
        });
    }

    static async delete(url) {
        return this.request(url, { method: 'DELETE' });
    }
}

// Export cho sử dụng global
window.API = API;
window.APIClient = APIClient;
window.API_BASE_URL = API_BASE_URL;
