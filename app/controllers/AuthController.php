<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\Account;

/**
 * AuthController
 * Xử lý đăng nhập/đăng xuất dựa trên bảng taikhoan
 */
class AuthController extends BaseController
{
    private Account $accountModel;

    public function __construct()
    {
        $this->accountModel = new Account();
    }

    /**
     * Đăng nhập
     * POST /api/auth/login
     */
    public function login(): void
    {
        try {
            $data = $this->getInput();

            $username = trim($data['username'] ?? $data['tendangnhap'] ?? '');
            $password = $data['password'] ?? '';

            if ($username === '' || $password === '') {
                $this->error('Tên đăng nhập và mật khẩu là bắt buộc', 400);
            }

            $account = $this->accountModel->findByUsername($username);

            if (!$account) {
                $this->error('Tên đăng nhập hoặc mật khẩu không đúng', 401);
            }

            if (strcasecmp($account['TRANGTHAI'], 'Khóa') === 0) {
                $this->error('Tài khoản đã bị khóa', 403);
            }

            if ($account['MATKHAU'] !== $password) {
                $this->error('Tên đăng nhập hoặc mật khẩu không đúng', 401);
            }

            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }

            $_SESSION['user_id'] = $account['MATAIKHOAN'];
            $_SESSION['username'] = $account['TENDANGNHAP'];
            $_SESSION['role'] = $account['CHUCVU'];

            $permissions = $this->accountModel->getPermissions((int)$account['MATAIKHOAN']);
            if (empty($permissions) && !empty($account['CHUCVU'])) {
                $permissions = [$account['CHUCVU']];
            }

            $_SESSION['permissions'] = array_values(array_filter($permissions));
            $_SESSION['permission_slugs'] = array_values(array_unique(array_map([$this, 'normalizePermissionSlug'], $_SESSION['permissions'])));

            unset($account['MATKHAU']);

            $this->success('Đăng nhập thành công', [
                'user' => [
                    'id' => $_SESSION['user_id'],
                    'username' => $_SESSION['username'],
                    'role' => $_SESSION['role'],
                    'status' => $account['TRANGTHAI'] ?? null,
                ],
            ]);
        } catch (\Throwable $e) {
            $this->error('Lỗi khi đăng nhập: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Đăng xuất
     */
    public function logout(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        session_unset();
        session_destroy();

        $this->success('Đăng xuất thành công');
    }

    /**
     * Lấy thông tin người dùng hiện tại
     */
    public function me(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['user_id'])) {
            $this->error('Chưa đăng nhập', 401);
        }

        $this->success('Thông tin người dùng', [
            'user' => [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'] ?? null,
                'role' => $_SESSION['role'] ?? null,
                'permissions' => $_SESSION['permissions'] ?? [],
            ],
        ]);
    }

    /**
     * Tắt tính năng đăng ký qua API công khai
     */
    public function register(): void
    {
        $this->error('Chức năng đăng ký tạm thời không khả dụng', 403);
    }

    private function normalizePermissionSlug(?string $permission): string
    {
        $value = trim(mb_strtolower((string)$permission));
        
        // Vietnamese character mapping
        $vietnamese = [
            'à','á','ạ','ả','ã','â','ầ','ấ','ậ','ẩ','ẫ','ă','ằ','ắ','ặ','ẳ','ẵ',
            'è','é','ẹ','ẻ','ẽ','ê','ề','ế','ệ','ể','ễ',
            'ì','í','ị','ỉ','ĩ',
            'ò','ó','ọ','ỏ','õ','ô','ồ','ố','ộ','ổ','ỗ','ơ','ờ','ớ','ợ','ở','ỡ',
            'ù','ú','ụ','ủ','ũ','ư','ừ','ứ','ự','ử','ữ',
            'ỳ','ý','ỵ','ỷ','ỹ',
            'đ'
        ];
        $ascii = [
            'a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a',
            'e','e','e','e','e','e','e','e','e','e','e',
            'i','i','i','i','i',
            'o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o',
            'u','u','u','u','u','u','u','u','u','u','u',
            'y','y','y','y','y',
            'd'
        ];
        
        $value = str_replace($vietnamese, $ascii, $value);
        return preg_replace('/[^a-z0-9]/', '', $value);
    }
}
