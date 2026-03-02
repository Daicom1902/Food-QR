<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\Category;
use App\Models\Menu;

class MenuController extends BaseController
{
    private Menu $menuModel;
    private Category $categoryModel;
    private const UPLOAD_DIR = __DIR__ . '/../../public/img/menu/';
    private const UPLOAD_URI = '/Quanly/public/img/menu/';

    private const STATUS_ALIASES = [
        'available' => 'available',
        'con' => 'available',
        'còn' => 'available',
        'con mon' => 'available',
        'còn món' => 'available',
        'stocking' => 'available',
        '1' => 'available',
        'true' => 'available',
        'yes' => 'available',

        'out_of_stock' => 'out_of_stock',
        'het' => 'out_of_stock',
        'hết' => 'out_of_stock',
        'het mon' => 'out_of_stock',
        'hết món' => 'out_of_stock',
        '0' => 'out_of_stock',
        'false' => 'out_of_stock',
        'no' => 'out_of_stock',

        'discontinued' => 'discontinued',
        'ngung' => 'discontinued',
        'ngừng' => 'discontinued',
        'ngung kinh doanh' => 'discontinued',
        'ngừng kinh doanh' => 'discontinued',
        'ngung ban' => 'discontinued',
        'ngừng bán' => 'discontinued',
        'inactive' => 'discontinued'
    ];

    private const STATUS_DB_MAP = [
        'available' => 'Còn món',
        'out_of_stock' => 'Hết món',
        'discontinued' => 'Ngừng bán',
    ];

    public function __construct()
    {
        $this->menuModel = new Menu();
        $this->categoryModel = new Category();
    }

    public function index(): void
    {
        $items = $this->menuModel->getAllWithCategory();

        $data = array_map(function ($item) {
            return [
                'id' => (int)($item['MAMON'] ?? 0),
                'name' => $item['TENMON'] ?? '',
                'category_id' => (int)($item['MADM'] ?? 0),
                'category' => $item['category_name'] ?? '',
                'price' => (float)($item['GIA'] ?? 0),
                'status' => !empty($item['TRANGTHAI']) ? $item['TRANGTHAI'] : 'Còn món',
                'image' => $this->formatImage($item['ANH'] ?? ''),
            ];
        }, $items ?? []);

        $this->success('Lấy danh sách món thành công', $data);
    }

    public function show($id): void
    {
        $item = $this->menuModel->find($id);

        if (!$item) {
            $this->error('Không tìm thấy món ăn', 404);
        }

        $category = $this->categoryModel->find($item['MADM']);

        $data = [
            'id' => (int)($item['MAMON'] ?? 0),
            'name' => $item['TENMON'] ?? '',
            'category_id' => (int)($item['MADM'] ?? 0),
            'category' => $category['TENDM'] ?? '',
            'price' => (float)($item['GIA'] ?? 0),
            'status' => !empty($item['TRANGTHAI']) ? $item['TRANGTHAI'] : 'Còn món',
            'image' => $this->formatImage($item['ANH'] ?? ''),
        ];

        $this->success('Lấy thông tin món thành công', $data);
    }

    public function store(): void
    {
        $this->requireAdmin();
        $rawInput = $this->getRequestData();
        $input = $this->sanitize($rawInput);
        $validation = $this->validate($input, [
            'name' => 'required|min:2|max:255',
            'category_id' => 'required',
            'price' => 'required',
        ]);

        if ($validation !== true) {
            $this->json([
                'status' => 'error',
                'message' => 'Dữ liệu không hợp lệ',
                'errors' => $validation
            ], 422);
        }

        $name = trim($input['name']);
        $categoryId = (int)($input['category_id'] ?? 0);
        $price = (float)($input['price'] ?? 0);
        $statusForDb = $input['status'] ?? 'Còn món';
        // Validate status value
        if (!in_array($statusForDb, ['Còn món', 'Hết món', 'Ngừng bán'])) {
            $statusForDb = 'Còn món';
        }
        $imageFromFile = $this->handleImageUpload($_FILES['image_file'] ?? null);
        $imageFromUrl = $this->sanitizeImageInput($rawInput['image'] ?? ($input['image'] ?? ''));
        $image = $imageFromFile ?? $imageFromUrl;

        if ($price <= 0) {
            $this->error('Giá món phải lớn hơn 0', 400);
        }

        if (!$this->categoryModel->exists($categoryId)) {
            $this->error('Danh mục không tồn tại', 404);
        }

        if ($this->menuModel->nameExists($name)) {
            $this->error('Tên món đã tồn tại', 409);
        }

        $newId = $this->menuModel->createMenuItem([
            'MADM' => $categoryId,
            'TENMON' => $name,
            'GIA' => $price,
            'ANH' => $image,
            'TRANGTHAI' => $statusForDb,
        ]);

        if (!$newId) {
            $this->error('Không thể tạo món ăn', 500);
        }

        $created = $this->menuModel->find($newId);
        $category = $this->categoryModel->find($created['MADM']);

        $data = [
            'id' => (int)($created['MAMON'] ?? 0),
            'name' => $created['TENMON'] ?? '',
            'category_id' => (int)($created['MADM'] ?? 0),
            'category' => $category['TENDM'] ?? '',
            'price' => (float)($created['GIA'] ?? 0),
            'status' => $created['TRANGTHAI'] ?? 'Còn món',
            'image' => $this->formatImage($created['ANH'] ?? ''),
        ];

        $this->success('Tạo món mới thành công', $data, 201);
    }

    public function update($id): void
    {
        $this->requireAdmin();
        $item = $this->menuModel->find($id);
        if (!$item) {
            $this->error('Không tìm thấy món ăn', 404);
        }

        $rawInput = $this->getRequestData();
        $input = $this->sanitize($rawInput);

        if (isset($input['name'])) {
            $name = trim($input['name']);
            if ($name === '') {
                $this->json([
                    'status' => 'error',
                    'message' => 'Dữ liệu không hợp lệ',
                    'errors' => ['name' => 'Tên món không hợp lệ']
                ], 400);
            }
            if ($this->menuModel->nameExists($name, $id)) {
                $this->error('Tên món đã tồn tại', 409);
            }
        }

        if (isset($input['category_id'])) {
            $categoryId = (int)$input['category_id'];
            if (!$this->categoryModel->exists($categoryId)) {
                $this->error('Danh mục không tồn tại', 404);
            }
        } else {
            $categoryId = (int)($item['MADM'] ?? 0);
        }

        $price = isset($input['price']) ? (float)$input['price'] : (float)($item['GIA'] ?? 0);
        if ($price <= 0) {
            $this->error('Giá món phải lớn hơn 0', 400);
        }

        $statusForDb = $input['status'] ?? ($item['TRANGTHAI'] ?? 'Còn món');
        // Validate status value
        if (!in_array($statusForDb, ['Còn món', 'Hết món', 'Ngừng bán'])) {
            $statusForDb = 'Còn món';
        }
        $imageFromFile = $this->handleImageUpload($_FILES['image_file'] ?? null);
        $imageFromUrl = $this->sanitizeImageInput($rawInput['image'] ?? ($input['image'] ?? ''));
        $imageValue = $imageFromFile ?? $imageFromUrl ?? ($item['ANH'] ?? '');

        $updateData = [
            'MADM' => $categoryId,
            'TENMON' => isset($input['name']) ? trim($input['name']) : ($item['TENMON'] ?? ''),
            'GIA' => $price,
            'ANH' => $imageValue,
            'TRANGTHAI' => $statusForDb,
        ];

        if (!$this->menuModel->updateMenuItem($id, $updateData)) {
            $this->error('Không thể cập nhật món ăn', 500);
        }

        $updated = $this->menuModel->find($id);
        $category = $this->categoryModel->find($updated['MADM']);

        $data = [
            'id' => (int)($updated['MAMON'] ?? 0),
            'name' => $updated['TENMON'] ?? '',
            'category_id' => (int)($updated['MADM'] ?? 0),
            'category' => $category['TENDM'] ?? '',
            'price' => (float)($updated['GIA'] ?? 0),
            'status' => $updated['TRANGTHAI'] ?? 'Còn món',
            'image' => $this->formatImage($updated['ANH'] ?? ''),
        ];

        $this->success('Cập nhật món ăn thành công', $data);
    }

    public function destroy($id): void
    {
        $this->requireAdmin();
        if (!$this->menuModel->deleteMenuItem($id)) {
            $this->error('Không thể xóa món ăn', 400);
        }

        $this->success('Xóa món ăn thành công');
    }

    public function search(): void
    {
        $keyword = trim($this->getParam('q', ''));

        if ($keyword === '') {
            $this->index();
            return;
        }

        $items = $this->menuModel->search($keyword);
        $data = array_map(function ($item) {
            return [
                'id' => (int)($item['MAMON'] ?? 0),
                'name' => $item['TENMON'] ?? '',
                'category_id' => (int)($item['MADM'] ?? 0),
                'category' => $item['category_name'] ?? '',
                'price' => (float)($item['GIA'] ?? 0),
                'status' => $item['TRANGTHAI'] ?? 'Còn món',
                'image' => $this->formatImage($item['ANH'] ?? ''),
            ];
        }, $items ?? []);

        $this->success('Tìm kiếm món ăn thành công', $data);
    }

    public function getStatuses(): void
    {
        $statuses = $this->menuModel->getUniqueStatuses();
        
        // Filter out empty/null values and ensure we have valid statuses
        $validStatuses = array_filter($statuses, function($status) {
            return !empty(trim($status));
        });
        
        // If no statuses found, return default ones
        if (empty($validStatuses)) {
            $validStatuses = ['Còn món', 'Hết món', 'Ngừng bán'];
        }
        
        $this->success('Lấy danh sách trạng thái thành công', $validStatuses);
    }

    private function normalizeStatus(?string $status): string
    {
        $status = strtolower(trim((string)$status));

        if ($status === '') {
            return 'available';
        }

        if (isset(self::STATUS_ALIASES[$status])) {
            return self::STATUS_ALIASES[$status];
        }

        return 'available';
    }

    private function sanitizeImageInput(?string $image): string
    {
        $image = trim((string)$image);

        if ($image === '') {
            return '';
        }

        if (stripos($image, 'data:image') === 0) {
            return preg_replace('/\s+/', '', $image);
        }

        return $image;
    }

    private function formatImage(?string $image): string
    {
        $image = $this->sanitizeImageInput($image);

        if ($image === '') {
            return '';
        }

        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://') || str_starts_with($image, 'data:image')) {
            return $image;
        }

        if (str_starts_with($image, '/')) {
            return $image;
        }

        return self::UPLOAD_URI . ltrim($image, '/');
    }

    private function mapStatusForStorage(string $status): string
    {
        return self::STATUS_DB_MAP[$status] ?? self::STATUS_DB_MAP['available'];
    }

    private function handleImageUpload(?array $file): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $this->error('Tải ảnh lên thất bại', 400);
        }

        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $mime = mime_content_type($file['tmp_name']);

        if (!in_array($mime, $allowedTypes, true)) {
            $this->error('Định dạng ảnh không hợp lệ', 422);
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            $this->error('Kích thước ảnh vượt quá 2MB', 422);
        }

        if (!is_dir(self::UPLOAD_DIR)) {
            mkdir(self::UPLOAD_DIR, 0777, true);
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION) ?: 'jpg';
        $filename = uniqid('menu_', true) . '.' . strtolower($extension);
        $destination = self::UPLOAD_DIR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            $this->error('Không thể lưu ảnh lên máy chủ', 500);
        }

        return self::UPLOAD_URI . $filename;
    }

    private function getRequestData(): array
    {
        $jsonInput = $this->getInput();
        if (!empty($jsonInput)) {
            return $jsonInput;
        }

        if (!empty($_POST)) {
            return $_POST;
        }

        return [];
    }
}
