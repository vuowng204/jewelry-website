<?php

namespace App\Http\Controllers;

use App\Enum\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\JewelryAdviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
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

        if (Str::contains($normalized, ['don hang', 'dang giao', 'giao hang', 'van chuyen'])) {
            return $this->orderReply($request, $message);
        }

        if (Str::contains($normalized, ['gia', 'bao nhieu', 'bao tien'])) {
            return $this->productReply($message, true);
        }

        if (Str::contains($normalized, ['muon mua', 'can mua', 'sap cuoi', 'dam cuoi', 'qua cuoi', 'lam qua', 'qua tang', 'tang qua', 'di tiec', 'phu hop'])) {
            return response()->json($advice->advise($message) ?? $this->productReply($message, false)->getData(true));
        }

        if (Str::contains($normalized, ['goi y', 'tu van', 'tim san pham', 'mua gi', 'danh sach', 'liet ke', 'xem san pham', 'xem nhan', 'xem vong', 'xem kieng'])) {
            return $this->productReply($message, false);
        }

        if (Str::contains($normalized, ['lien he', 'ho tro', 'cham soc', 'doi tra', 'bao hanh'])) {
            return response()->json(['reply' => 'Mình có thể giúp bạn tra giá, gợi ý trang sức và xem trạng thái đơn hàng. Với đổi trả, bảo hành hoặc vấn đề cần nhân viên hỗ trợ, vui lòng liên hệ cửa hàng và cung cấp mã đơn hàng.']);
        }

        return response()->json($advice->advise($message) ?? [
            'reply' => 'Bạn muốn hỏi giá sản phẩm, nhận gợi ý trang sức hay kiểm tra đơn hàng? Hãy cho mình tên sản phẩm hoặc nhu cầu cụ thể nhé.',
        ]);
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
