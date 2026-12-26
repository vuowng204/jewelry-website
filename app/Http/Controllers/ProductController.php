<?php

namespace App\Http\Controllers;

use App\Http\Requests\FilterProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\CategoryService;
use App\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        public ProductService $productService,
        public CategoryService $categoryService,
    ) {}

    public function index(FilterProductRequest $request): View
    {
        $filters = $request->filters();
        $categories = $this->categoryService->listActive();

        $activeCategory = $filters['category'] !== ''
            ? $categories->firstWhere('slug', $filters['category'])
            : null;

        $products = $this->productService->list($filters, $activeCategory, $categories);
        $materials = $this->productService->materials($categories);

        $hasActiveFilters = $filters['category'] !== ''
            || $filters['price'] !== []
            || $filters['material'] !== []
            || $filters['q'] !== '';

        return view('products.index', [
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'categorySlug' => $filters['category'],
            'products' => $products,
            'materials' => $materials,
            'priceRanges' => ProductService::PRICE_RANGES,
            'sortOptions' => ProductService::SORT_OPTIONS,
            'selectedPrices' => $filters['price'],
            'selectedMaterials' => $filters['material'],
            'search' => $filters['q'],
            'sort' => $filters['sort'],
            'hasActiveFilters' => $hasActiveFilters,
        ]);
    }

    public function show(Category $category, Product $product): View
    {
        $product = $this->productService->detail($category, $product);
        $relatedProducts = $this->productService->related($category, $product);

        return view('products.show', [
            'category' => $category,
            'product' => $product,
            'images' => $product->galleryUrls(),
            'relatedProducts' => $relatedProducts,
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 1) {
            return response()->json(['data' => []]);
        }

        $products = Product::query()
            ->with('category')
            ->where('is_active', true)
            ->where(function ($q) use ($query): void {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('material', 'like', "%{$query}%");
            })
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->limit(6)
            ->get()
            ->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'price' => number_format((float) $product->display_price, 0, ',', '.').'đ',
                'thumbnail' => $product->thumbnail ? asset('storage/'.$product->thumbnail) : null,
                'url' => route('products.show', [$product->category->slug, $product->slug]),
            ]);

        return response()->json(['data' => $products]);
    }
}
