<?php

namespace App\Http\Controllers;

use App\Enum\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\JewelryAdviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ChatController extends Controller
{
    public function reply(Request $request, JewelryAdviceService $advice): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:500']]);
        $message = trim($data['message']);
        $normalized = Str::lower(Str::ascii($message));

        if ($this->requestsOtherCustomersData($normalized)) {
            return response()->json(['reply' => 'Mình không thể cung cấp thông tin cá nhân hoặc đơn hàng của khách hàng khác. Nếu cần xem đơn của bạn, hãy đăng nhập và gửi mã đơn hàng.']);
        }

        if ($this->isEnglishQuestion($normalized)) {
            $rateLimitResponse = $this->geminiRateLimitResponse($request, true);
            if ($rateLimitResponse !== null) {
                return $rateLimitResponse;
            }

            return response()->json($advice->advise($message) ?? [
                'reply' => 'I can help with jewelry questions. Please try again shortly.',
            ]);
        }

        if ($this->isUnsupportedJewelryRequest($normalized)) {
            return response()->json(['reply' => 'Yêu cầu này hiện ngoài phạm vi hỗ trợ của chatbot, gồm sửa chữa, làm sạch, chỉnh ni, kiểm định, định giá, giá vàng thị trường và tư vấn phong thủy. Bạn vui lòng liên hệ cửa hàng để được tư vấn trực tiếp.']);
        }

        if (Str::contains($normalized, ['don hang', 'dang giao', 'giao hang', 'van chuyen'])) {
            return $this->orderReply($request, $message);
        }

        if (Str::contains($normalized, ['gia', 'bao nhieu', 'bao tien'])) {
            return $this->productReply($message, true);
        }

        if (Str::contains($normalized, ['goi y', 'tu van', 'tim san pham', 'mua gi', 'danh sach', 'liet ke', 'xem san pham', 'xem nhan', 'xem vong', 'xem kieng'])) {
            return $this->productReply($message, false);
        }

        if (Str::contains($normalized, ['lien he', 'ho tro', 'cham soc', 'doi tra', 'bao hanh'])) {
            return response()->json(['reply' => 'Mình có thể giúp bạn tra giá, gợi ý trang sức và xem trạng thái đơn hàng. Với đổi trả, bảo hành hoặc vấn đề cần nhân viên hỗ trợ, vui lòng liên hệ cửa hàng và cung cấp mã đơn hàng.']);
        }

        if ($this->isPotentialJewelryAdvice($normalized)) {
            $rateLimitResponse = $this->geminiRateLimitResponse($request);
            if ($rateLimitResponse !== null) {
                return $rateLimitResponse;
            }

            $adviceReply = $advice->advise($message);
            if ($adviceReply !== null) {
                return response()->json($adviceReply);
            }

            if (Str::contains($normalized, ['muon mua', 'can mua', 'sap cuoi', 'dam cuoi', 'qua cuoi', 'lam qua', 'qua tang', 'tang qua', 'di tiec', 'phu hop'])) {
                return $this->productReply($message, false);
            }

            return response()->json([
                'reply' => 'Bạn muốn hỏi giá sản phẩm, nhận gợi ý trang sức hay kiểm tra đơn hàng? Hãy cho mình tên sản phẩm hoặc nhu cầu cụ thể nhé.',
            ]);
        }

        if (Str::contains($normalized, ['muon mua', 'can mua', 'mua gi', 'phu hop'])) {
            return response()->json(['reply' => 'Mình hỗ trợ tư vấn trang sức Luna Jewelry. Bạn cho mình biết loại trang sức hoặc dịp bạn đang tìm nhé.']);
        }

        return response()->json(['reply' => 'Mình chỉ hỗ trợ tư vấn trang sức Luna Jewelry, giá sản phẩm và trạng thái đơn hàng.']);
    }

    private function geminiRateLimitResponse(Request $request, bool $isEnglish = false): ?JsonResponse
    {
        $ipAddress = $request->ip() ?? 'unknown';
        $limits = [
            ['key' => "chat-gemini:minute:ip:{$ipAddress}", 'max' => config('services.gemini.max_requests_per_minute'), 'seconds' => 60],
            ['key' => "chat-gemini:day:ip:{$ipAddress}", 'max' => config('services.gemini.max_requests_per_day'), 'seconds' => 86400],
        ];

        if ($request->user() !== null) {
            $limits[] = [
                'key' => 'chat-gemini:day:user:'.$request->user()->getAuthIdentifier(),
                'max' => config('services.gemini.max_requests_per_day'),
                'seconds' => 86400,
            ];
        }

        foreach ($limits as $limit) {
            if (RateLimiter::tooManyAttempts($limit['key'], $limit['max'])) {
                $reply = $isEnglish
                    ? 'You have reached the AI chat limit. Please try again later.'
                    : 'Bạn đã dùng hết lượt tư vấn AI trong thời gian này. Vui lòng thử lại sau.';

                return response()->json(['reply' => $reply], 429)
                    ->header('Retry-After', (string) RateLimiter::availableIn($limit['key']));
            }
        }

        if (is_string(config('services.gemini.key')) && config('services.gemini.key') !== '') {
            foreach ($limits as $limit) {
                RateLimiter::hit($limit['key'], $limit['seconds']);
            }
        }

        return null;
    }

    private function isUnsupportedJewelryRequest(string $normalized): bool
    {
        return $this->containsAnyPhrase($normalized, [
            'sua', 'danh bong', 'lam sach', 've sinh', 'bao duong', 'bao quan', 'thay da', 'han lai', 'sua khoa',
            'chinh size', 'doi size', 'noi size', 'thu nho', 'chinh ni', 'doi ni', 'do ni', 'do size', 'chon size', 'chon ni',
            'khac ten', 'khac chu', 'khac len', 'dat lam', 'thiet ke rieng', 'thiet ke theo yeu cau', 'thiet ke theo anh',
            'kiem dinh', 'that gia', 'phan biet vang that', 'vang that', 'kim cuong that', 'kim cuong gia', 'da that hay gia', 'giay kiem dinh', 'giay chung nhan', 'dinh gia', 'thu mua', 'ban lai',
            'gia vang hom nay', 'gia vang the gioi', 'gia vang thi truong', 'dau tu vang',
            'hop menh', 'phong thuy',
            'repair', 'clean', 'cleaning', 'resize', 'resizing', 'engrave', 'engraving',
            'authenticity', 'authenticate', 'appraise', 'appraisal', 'valuation', 'resell', 'investment', 'feng shui',
        ]);
    }

    private function isPotentialJewelryAdvice(string $normalized): bool
    {
        $categoryTerms = Category::query()->active()->pluck('name')
            ->map(fn (string $name): string => Str::lower(Str::ascii($name)))
            ->filter(fn (string $name): bool => Str::contains($name, ' '))
            ->all();

        return $this->containsAnyPhrase($normalized, array_merge([
            'trang suc', 'nhan cuoi', 'nhan bac', 'nhan vang', 'nhan kim cuong', 'mua nhan', 'tu van nhan', 'chon nhan', 'mau nhan', 'nhan nao',
            'day chuyen', 'vong tay', 'vong co', 'kieng', 'bong tai', 'hoa tai', 'kim cuong', 'ngoc trai',
            'mau vang', 'trang suc vang', 'vang 18k', 'vang 24k', 'vang 14k', 'bac 925', 'sap cuoi', 'dam cuoi', 'qua cuoi',
            'lam qua', 'qua tang', 'tang qua', 'di tiec',
        ], $categoryTerms));
    }

    private function isEnglishQuestion(string $normalized): bool
    {
        return $this->containsAnyPhrase($normalized, [
            'i', 'my', 'you', 'your', 'we', 'the', 'what', 'how', 'where', 'when', 'which', 'who',
            'hello', 'hi', 'thanks', 'thank you', 'please', 'price', 'cost', 'need', 'want', 'buy',
            'looking for', 'recommend', 'suggest', 'show me', 'can you', 'do you', 'is there', 'are there',
            'order', 'shipping', 'track', 'jewelry', 'jewellery', 'ring', 'necklace', 'bracelet', 'earring',
            'gold', 'silver', 'wedding', 'gift',
        ]);
    }

    /** @param list<string> $phrases */
    private function containsAnyPhrase(string $normalized, array $phrases): bool
    {
        $normalized = ' '.trim(preg_replace('/[^a-z0-9]+/', ' ', $normalized) ?? $normalized).' ';

        foreach ($phrases as $phrase) {
            if (Str::contains($normalized, ' '.$phrase.' ')) {
                return true;
            }
        }

        return false;
    }

    private function productReply(string $message, bool $asksPrice): JsonResponse
    {
        $normalized = Str::lower(Str::ascii($message));
        $searchTerms = array_values(array_filter(
            preg_split('/[^a-z0-9]+/', $normalized) ?: [],
            fn (string $term): bool => strlen($term) >= 3
                && ! in_array($term, ['gia', 'bao', 'nhieu', 'tien', 'san', 'pham', 'cho', 'minh', 'hoi', 'cua', 'mot', 'cai', 'trang', 'suc', 'nay', 'nao', 'nhi', 'goi', 'tim', 'mua', 'van', 'danh', 'sach', 'liet', 'xem'], true),
        ));
        $products = Product::query()->active()->where('stock', '>', 0)
            ->whereHas('category', fn ($query) => $query->active())
            ->with('category:id,name,slug')
            ->orderByDesc('is_featured')->orderBy('id')->limit(100)->get();

        if ($products->isEmpty()) {
            return response()->json(['reply' => 'Cửa hàng hiện chưa có sản phẩm đang bán trong hệ thống, nên mình chưa thể báo giá hoặc gợi ý chính xác. Bạn vui lòng quay lại sau nhé.']);
        }

        $matches = $products->filter(function (Product $product) use ($searchTerms): bool {
            $name = Str::lower(Str::ascii($product->name.' '.$product->category->name));
            $nameTerms = preg_split('/[^a-z0-9]+/', $name) ?: [];

            return count(array_intersect($searchTerms, $nameTerms)) > 0;
        })->take(3);

        if ($matches->isEmpty() && $asksPrice) {
            return response()->json(['reply' => $searchTerms === []
                ? 'Bạn muốn hỏi giá sản phẩm nào? Hãy nhập tên hoặc loại trang sức, ví dụ “giá nhẫn”.'
                : 'Mình chưa tìm thấy sản phẩm phù hợp trong cửa hàng. Bạn thử nhập tên hoặc loại trang sức khác nhé.']);
        }

        if ($matches->isEmpty()) {
            $matches = $products->take(3);
        }

        return response()->json([
            'reply' => $asksPrice ? 'Đây là giá sản phẩm hiện tại:' : 'Bạn có thể tham khảo các sản phẩm này:',
            'products' => $matches->map(fn (Product $product): array => [
                'name' => $product->name,
                'price' => number_format($product->display_price, 0, ',', '.').'đ',
                'url' => route('products.show', [$product->category, $product]),
            ])->values()->all(),
        ]);
    }

    private function orderReply(Request $request, string $message): JsonResponse
    {
        if ($request->user() === null) {
            return response()->json(['reply' => 'Bạn vui lòng đăng nhập để mình kiểm tra đơn hàng của bạn.', 'url' => route('login'), 'link_text' => 'Đăng nhập']);
        }

        $query = Order::query()->whereBelongsTo($request->user());
        if (preg_match('/LJ-[A-Z0-9]+/i', $message, $matches) === 1) {
            $query->where('order_code', Str::upper($matches[0]));
        } else {
            $query->where('status', OrderStatus::Shipping->value);
        }

        $order = $query->latest('id')->first();
        if ($order === null) {
            return response()->json(['reply' => 'Mình chưa tìm thấy đơn hàng đang giao của bạn. Nếu có mã đơn, hãy gửi mã để mình kiểm tra chính xác hơn.']);
        }

        $status = OrderStatus::tryFrom($order->status)?->getLabel() ?? $order->status;

        return response()->json(['reply' => "Đơn {$order->order_code} hiện ở trạng thái: {$status}.", 'url' => route('checkout.complete', $order->order_code), 'link_text' => 'Xem đơn hàng']);
    }

    private function requestsOtherCustomersData(string $normalized): bool
    {
        if (Str::contains($normalized, ['ai da mua', 'ai da dat hang', 'danh sach nguoi dung', 'danh sach khach'])) {
            return true;
        }

        $mentionsOthers = Str::contains($normalized, [
            'khach hang', 'khach khac', 'cac khach', 'nguoi dung', 'nguoi mua', 'nguoi dat hang', 'nguoi khac', 'tai khoan khac',
        ]);
        $requestsPrivateData = Str::contains($normalized, [
            'thong tin', 'danh sach', 'liet ke', 'so dien thoai', 'email', 'dia chi', 'du lieu', 'don hang', 'tai khoan',
        ]);

        return $mentionsOthers && $requestsPrivateData;
    }
}
