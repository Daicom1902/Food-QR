<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\Category;

class CategoryController extends BaseController
{
    private Category $categoryModel;

    public function __construct()
    {
        $this->categoryModel = new Category();
    }

    public function index(): void
    {
        $this->requireAdmin();
        $categories = $this->categoryModel->getAllWithMenuCount();

        $data = array_map(function ($category) {
            return [
                'id' => (int)($category['MADM'] ?? 0),
                'name' => $category['TENDM'] ?? '',
                'description' => $category['MOTA'] ?? '',
                'menu_count' => (int)($category['menu_count'] ?? 0),
            ];
        }, $categories ?? []);

        $this->success('Lấy danh sách danh mục thành công', $data);
    }

    public function show($id): void
    {
        $this->requireAdmin();
        $category = $this->categoryModel->find($id);
        if (!$category) {
            $this->error('Không tìm thấy danh mục', 404);
        }

        $data = [
            'id' => (int)($category['MADM'] ?? 0),
            'name' => $category['TENDM'] ?? '',
            'description' => $category['MOTA'] ?? '',
        ];

        $this->success('Lấy thông tin danh mục thành công', $data);
    }

    public function store(): void
    {
        $this->requireAdmin();
        $input = $this->getInput();
        $validation = $this->validate($input, [
            'name' => 'required|min:2|max:50',
        ]);

        if ($validation !== true) {
            $this->json([
                'status' => 'error',
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validation
            ], 422);
        }

        $name = trim($input['name']);
        $description = trim($input['description'] ?? '');

        // Check for duplicate name
        if ($this->categoryModel->nameExists($name)) {
            $this->error('Tên danh mục đã tồn tại', 409);
        }

        $newId = $this->categoryModel->createCategory([
            'TENDM' => $name,
            'MOTA' => $description,
        ]);

        if (!$newId) {
            $this->error('Không thể tạo danh mục', 500);
        }

        $created = $this->categoryModel->find($newId);
        $data = [
            'id' => (int)($created['MADM'] ?? 0),
            'name' => $created['TENDM'] ?? '',
            'description' => $created['MOTA'] ?? '',
        ];

        $this->success('Tạo danh mục mới thành công', $data, 201);
    }

    public function update($id): void
    {
        $this->requireAdmin();
        $category = $this->categoryModel->find($id);
        if (!$category) {
            $this->error('Không tìm thấy danh mục', 404);
        }

        $input = $this->getInput();

        if (isset($input['name'])) {
            $name = trim($input['name']);
            if (empty($name)) {
                $this->error('Tên danh mục không được để trống', 400);
            }

            if (strlen($name) < 2 || strlen($name) > 50) {
                $this->error('Tên danh mục phải từ 2-50 ký tự', 400);
            }

            // Check for duplicate name (excluding current category)
            if ($this->categoryModel->nameExists($name, $id)) {
                $this->error('Tên danh mục đã tồn tại', 409);
            }
        } else {
            $name = $category['TENDM'];
        }

        $description = isset($input['description']) ? trim($input['description']) : ($category['MOTA'] ?? '');

        if (strlen($description) > 100) {
            $this->error('Mô tả không được vượt quá 100 ký tự', 400);
        }

        $updateData = [
            'TENDM' => $name,
            'MOTA' => $description,
        ];

        if (!$this->categoryModel->updateCategory($id, $updateData)) {
            $this->error('Không thể cập nhật danh mục', 500);
        }

        $updated = $this->categoryModel->find($id);
        $data = [
            'id' => (int)($updated['MADM'] ?? 0),
            'name' => $updated['TENDM'] ?? '',
            'description' => $updated['MOTA'] ?? '',
        ];

        $this->success('Cập nhật danh mục thành công', $data);
    }

    public function destroy($id): void
    {
        $this->requireAdmin();
        $category = $this->categoryModel->find($id);
        if (!$category) {
            $this->error('Không tìm thấy danh mục', 404);
        }

        // Check if category has menu items
        $menuCount = $this->categoryModel->getMenuCount($id);
        if ($menuCount > 0) {
            $this->error("Không thể xóa danh mục này vì có {$menuCount} món ăn đang sử dụng", 400);
        }

        if (!$this->categoryModel->deleteCategory($id)) {
            $this->error('Không thể xóa danh mục', 500);
        }

        $this->success('Xóa danh mục thành công');
    }

    public function search(): void
    {
        $this->requireAdmin();
        $keyword = trim($this->getParam('q', ''));

        if ($keyword === '') {
            $this->index();
            return;
        }

        $categories = $this->categoryModel->search($keyword);
        $data = array_map(function ($category) {
            return [
                'id' => (int)($category['MADM'] ?? 0),
                'name' => $category['TENDM'] ?? '',
                'description' => $category['MOTA'] ?? '',
                'menu_count' => (int)($category['menu_count'] ?? 0),
            ];
        }, $categories ?? []);

        $this->success('Tìm kiếm danh mục thành công', $data);
    }
}
