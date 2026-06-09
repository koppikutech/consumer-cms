<?php

namespace App\Http\Controllers;

use App\Services\ZeoniqService;
use Exception;

class ProductController extends Controller
{
    protected $zeoniqService;

    public function __construct(ZeoniqService $zeoniqService)
    {
        $this->zeoniqService = $zeoniqService;
    }

    public function index()
    {
        try {
            // Example usage with filters
            $filters = [
                ZeoniqService::buildFilter('CreatedDate', 'gte', '1900-12-01'),
                ZeoniqService::buildFilter('CatgCode', 'eq', 'CATEGORY001')
            ];

            $products = $this->zeoniqService->getProductItems(
                locCode: 'LOC001',
                filter: $filters,
                includeProductItemImage: true
            );

            return response()->json($products);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}