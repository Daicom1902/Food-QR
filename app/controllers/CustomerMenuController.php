<?php

namespace App\Controllers;

use App\Core\BaseController;
use App\Models\Menu;

class CustomerMenuController extends BaseController
{
    private Menu $menuModel;

    public function __construct()
    {
        $this->menuModel = new Menu();
    }

    public function index(): void
    {
        $items = $this->menuModel->getAllWithCategory();

        $data = array_map(function ($item) {
            return [
                'MAMON' => (int)($item['MAMON'] ?? 0),
                'TENMON' => $item['TENMON'] ?? '',
                'GIAMON' => (float)($item['GIA'] ?? 0),
                'DANHMUC' => $item['category_name'] ?? 'Món chính',
                'TRANGTHAI' => $item['TRANGTHAI'] ?? '',
                'ANH' => $this->formatImage($item['ANH'] ?? ''),
                'MOTA' => '', // Empty since menu table doesn't have MOTA column
                // Keep old field names for backward compatibility
                'id' => (int)($item['MAMON'] ?? 0),
                'name' => $item['TENMON'] ?? '',
                'price' => (float)($item['GIA'] ?? 0),
                'category' => $item['category_name'] ?? 'Món chính',
                'status' => $item['TRANGTHAI'] ?? '',
                'image' => $this->formatImage($item['ANH'] ?? ''),
                'description' => '', // Empty since menu table doesn't have description
            ];
        }, $items ?? []);

        $this->json([
            'status' => 'success',
            'data' => $data,
            'count' => count($data)
        ]);
    }

    private function formatImage(?string $image): string
    {
        $image = trim((string)$image);

        if ($image === '') {
            return '';
        }

        if (str_starts_with($image, 'http://') || str_starts_with($image, 'https://') || str_starts_with($image, 'data:image')) {
            return $image;
        }

        if (str_starts_with($image, '/')) {
            return $image;
        }

        return '/Quanly/public/img/menu/' . ltrim($image, '/');
    }
}
