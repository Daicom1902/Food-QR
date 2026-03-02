<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\Account;

class UserController extends BaseController
{
    private Account $accountModel;

    public function __construct()
    {
        $this->accountModel = new Account();
    }

    public function index(): void
    {
        $this->requireAdmin();
        $accounts = $this->accountModel->getAllAccounts();

        $data = array_map(function ($account) {
            return [
                'id' => (int)($account['MATAIKHOAN'] ?? 0),
                'name' => $account['TENDANGNHAP'] ?? '',
                'role' => $account['CHUCVU'] ?? '',
                'status' => $account['TRANGTHAI'] ?? 'MỞ',
            ];
        }, $accounts ?? []);

        $this->success('Lấy danh sách người dùng thành công', $data);
    }

    public function show($id): void
    {
        $this->requireAdmin();
        $account = $this->accountModel->find($id);
        if (!$account) {
            $this->error('Không tìm thấy người dùng', 404);
        }

        unset($account['MATKHAU']);
        $account['id'] = (int)$account['MATAIKHOAN'];

        $this->success('Lấy thông tin người dùng thành công', $account);
    }

    public function store(): void
    {
        $this->requireAdmin();
        $data = $this->getInput();

        $username = trim($data['name'] ?? '');
        $password = $data['password'] ?? '';
        $role = $data['role'] ?? 'Nhân viên';
        $status = $data['status'] ?? 'MỞ';

        if ($username === '' || $password === '') {
            $this->error('Tên đăng nhập và mật khẩu là bắt buộc', 400);
        }

        if (strlen($password) < 6) {
            $this->error('Mật khẩu phải có ít nhất 6 ký tự', 400);
        }

        if ($this->accountModel->usernameExists($username)) {
            $this->error('Tên đăng nhập đã tồn tại', 409);
        }

        $newId = $this->accountModel->createAccount([
            'TENDANGNHAP' => $username,
            'MATKHAU' => $password,
            'CHUCVU' => $role,
            'TRANGTHAI' => $status,
        ]);

        if (!$newId) {
            $this->error('Không thể tạo người dùng', 500);
        }

        $created = $this->accountModel->find($newId);
        unset($created['MATKHAU']);
        $created['id'] = (int)$created['MATAIKHOAN'];

        $this->success('Tạo người dùng thành công', $created, 201);
    }

    public function update($id): void
    {
        $this->requireAdmin();
        $data = $this->getInput();
        $account = $this->accountModel->find($id);

        if (!$account) {
            $this->error('Không tìm thấy người dùng', 404);
        }

        $updateData = [];

        if (isset($data['name'])) {
            $username = trim($data['name']);
            if ($username === '') {
                $this->error('Tên đăng nhập không hợp lệ', 400);
            }
            if ($this->accountModel->usernameExists($username, $id)) {
                $this->error('Tên đăng nhập đã tồn tại', 409);
            }
            $updateData['TENDANGNHAP'] = $username;
        }

        if (!empty($data['password'])) {
            if (strlen($data['password']) < 6) {
                $this->error('Mật khẩu phải có ít nhất 6 ký tự', 400);
            }
            $updateData['MATKHAU'] = $data['password'];
        }

        if (isset($data['role'])) {
            $updateData['CHUCVU'] = $data['role'];
        }

        if (isset($data['status'])) {
            $updateData['TRANGTHAI'] = $data['status'];
        }

        if (empty($updateData)) {
            $this->error('Không có dữ liệu để cập nhật', 400);
        }

        if (!$this->accountModel->updateAccount($id, $updateData)) {
            $this->error('Không thể cập nhật người dùng', 500);
        }

        $updated = $this->accountModel->find($id);
        unset($updated['MATKHAU']);
        $updated['id'] = (int)$updated['MATAIKHOAN'];

        $this->success('Cập nhật người dùng thành công', $updated);
    }

    public function destroy($id): void
    {
        $this->requireAdmin();
        if (!$this->accountModel->deleteAccount($id)) {
            $this->error('Không thể xóa người dùng', 400);
        }

        $this->success('Xóa người dùng thành công');
    }

    public function changePassword($id): void
    {
        $this->requireAdmin();
        $data = $this->getInput();
        $oldPassword = $data['old_password'] ?? '';
        $newPassword = $data['new_password'] ?? '';

        if ($oldPassword === '' || $newPassword === '') {
            $this->error('Vui lòng cung cấp mật khẩu cũ và mới', 400);
        }

        if (strlen($newPassword) < 6) {
            $this->error('Mật khẩu mới phải có ít nhất 6 ký tự', 400);
        }

        if (!$this->accountModel->changePassword($id, $oldPassword, $newPassword)) {
            $this->error('Đổi mật khẩu thất bại', 400);
        }

        $this->success('Đổi mật khẩu thành công');
    }

    public function search(): void
    {
        $this->requireAdmin();
        $keyword = trim($this->getParam('q', ''));
        $role = $this->getParam('role');

        if ($keyword === '' && !$role) {
            $this->index();
            return;
        }

        $accounts = $this->accountModel->getAllAccounts();
        $filtered = array_filter($accounts, function ($account) use ($keyword, $role) {
            $matchesKeyword = $keyword === '' || stripos($account['TENDANGNHAP'], $keyword) !== false;
            $matchesRole = !$role || ($account['CHUCVU'] ?? '') === $role;
            return $matchesKeyword && $matchesRole;
        });

        $data = array_map(function ($account) {
            return [
                'id' => (int)($account['MATAIKHOAN'] ?? 0),
                'name' => $account['TENDANGNHAP'] ?? '',
                'role' => $account['CHUCVU'] ?? '',
                'status' => $account['TRANGTHAI'] ?? 'MỞ',
            ];
        }, $filtered);

        $this->success('Tìm kiếm người dùng thành công', array_values($data));
    }
}
