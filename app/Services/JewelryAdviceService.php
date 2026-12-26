<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class JewelryAdviceService
{
    /**
     * @return array{reply: string, products: list<array{name: string, price: string, url: string}>}|null
     */
    public function advise(string $question): ?array
    {
        $apiKey = config('services.gemini.key');
        if (! is_string($apiKey) || $apiKey === '') {
            return null;
        }

        $products = $this->relevantProducts($question);
        $catalog = $products->map(fn (Product $product): string => implode(' | ', [
            $product->name,
            $product->category->name,
            $product->material ?: 'không rõ chất liệu',
            number_format($product->display_price, 0, ',', '.').'đ',
        ]))->implode("\n");

        try {
            $model = config('services.gemini.model');
            $response = Http::withHeaders(['x-goog-api-key' => $apiKey])->acceptJson()->connectTimeout(3)->timeout(10)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                    'systemInstruction' => ['parts' => [['text' => 'Bạn là tư vấn viên Luna Jewelry. Chỉ trả lời câu hỏi về trang sức, tư vấn chọn trang sức, sản phẩm và nhu cầu mua/tặng trang sức. Nếu câu hỏi ngoài phạm vi hoặc yêu cầu sửa chữa, làm sạch, chỉnh ni, kiểm định, xác thực, định giá, mua bán lại, giá vàng thị trường hoặc tư vấn phong thủy, hãy từ chối ngắn gọn và hướng khách liên hệ cửa hàng. Trả lời ngắn bằng cùng ngôn ngữ với khách (tiếng Việt hoặc tiếng Anh), tối đa 3 câu. Chỉ giới thiệu sản phẩm trong danh sách được cung cấp; không tự tạo giá, khuyến mãi, tồn kho hay chính sách. Giữ nguyên nhãn “mẫu demo” khi nhắc đến sản phẩm mẫu và nói rõ giá chỉ để thử nghiệm. Nếu nhu cầu chưa rõ, hỏi đúng một câu để làm rõ. Không xử lý thông tin đơn hàng hoặc dữ liệu khách hàng.']]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => "Câu hỏi: {$question}\nSản phẩm đang bán:\n".($catalog ?: 'Chưa có sản phẩm.')]]]],
                    'generationConfig' => [
                        'candidateCount' => 1,
                        'maxOutputTokens' => 240,
                        'thinkingConfig' => ['thinkingLevel' => 'MINIMAL'],
                    ],
                ]);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $text = trim(collect($response->json('candidates.0.content.parts', []))
            ->pluck('text')->filter()->implode("\n"));
        if ($text === '') {
            return null;
        }

        return [
            'reply' => $text,
            'products' => $products->map(fn (Product $product): array => [
                'name' => $product->name,
                'price' => number_format($product->display_price, 0, ',', '.').'đ',
                'url' => route('products.show', [$product->category, $product]),
            ])->values()->all(),
        ];
    }

    /** @return Collection<int, Product> */
    private function relevantProducts(string $question): Collection
    {
        $normalized = Str::lower(Str::ascii($question));
        $terms = array_values(array_filter(
            preg_split('/[^a-z0-9]+/', $normalized) ?: [],
            fn (string $term): bool => strlen($term) >= 4
                && ! in_array($term, ['muon', 'mua', 'giup', 'minh', 'hang', 'trang', 'phu', 'hop', 'nhung', 'loai', 'nao'], true),
        ));

        return Product::query()->active()->where('stock', '>', 0)
            ->whereHas('category', fn ($query) => $query->active())
            ->with('category:id,name,slug')->orderByDesc('is_featured')->orderBy('id')
            ->limit(100)->get()
            ->sortByDesc(function (Product $product) use ($terms, $normalized): int {
                $name = Str::lower(Str::ascii($product->name.' '.$product->category->name.' '.$product->material));
                $score = count(array_filter($terms, fn (string $term): bool => Str::contains($name, $term)));

                return $score + (Str::contains($normalized, 'cuoi') && Str::contains($name, 'nhan') ? 2 : 0);
            })->take(3)->values();
    }
}
