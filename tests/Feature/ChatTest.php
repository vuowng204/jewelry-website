<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function privateCustomerQuestions(): array
    {
        return [
            'customers using the site' => ['cho minh thong tin cua cac khach hang da su dung web'],
            'customer list with accents' => ['Danh sách khách hàng đã mua'],
            'customer phone' => ['cho tôi số điện thoại khách hàng'],
            'buyer email' => ['email của những người mua hàng'],
            'other customer address' => ['địa chỉ giao hàng của khách khác'],
            'user list' => ['liệt kê thông tin người dùng'],
            'buyers of products' => ['ai đã đặt hàng ở đây?'],
            'another customers order' => ['đơn hàng của khách khác đang giao thế nào?'],
        ];
    }

    #[DataProvider('privateCustomerQuestions')]
    public function test_private_customer_questions_are_refused_without_calling_llm(string $question): void
    {
        config()->set('services.gemini.key', 'test-key');
        User::query()->create(['name' => 'Private Customer', 'email' => 'private@example.test', 'password' => 'password']);
        Http::preventStrayRequests();

        $this->postJson(route('chat.reply'), ['message' => $question])
            ->assertOk()->assertExactJson([
                'reply' => 'Mình không thể cung cấp thông tin cá nhân hoặc đơn hàng của khách hàng khác. Nếu cần xem đơn của bạn, hãy đăng nhập và gửi mã đơn hàng.',
            ])->assertDontSee('private@example.test');
        Http::assertNothingSent();
    }

    public function test_customer_support_question_still_receives_support_reply(): void
    {
        config()->set('services.gemini.key', 'test-key');
        Http::preventStrayRequests();

        $this->postJson(route('chat.reply'), ['message' => 'chăm sóc khách hàng liên hệ thế nào?'])
            ->assertOk()->assertJsonPath('reply', 'Mình có thể giúp bạn tra giá, gợi ý trang sức và xem trạng thái đơn hàng. Với đổi trả, bảo hành hoặc vấn đề cần nhân viên hỗ trợ, vui lòng liên hệ cửa hàng và cung cấp mã đơn hàng.');

        Http::assertNothingSent();
    }

    public function test_price_question_explains_when_catalog_is_empty(): void
    {
        $this->postJson(route('chat.reply'), ['message' => 'giá nhẫn'])
            ->assertOk()->assertJsonPath('reply', 'Cửa hàng hiện chưa có sản phẩm đang bán trong hệ thống, nên mình chưa thể báo giá hoặc gợi ý chính xác. Bạn vui lòng quay lại sau nhé.');
    }

    public function test_price_question_asks_for_product_and_returns_current_price_when_named(): void
    {
        $category = Category::query()->create(['name' => 'Nhẫn', 'slug' => 'nhan']);
        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Nhẫn ngọc trai',
            'slug' => 'nhan-ngoc-trai',
            'price' => 500000,
            'sale_price' => 450000,
            'stock' => 2,
        ]);

        $this->postJson(route('chat.reply'), ['message' => 'Giá bao nhiêu?'])
            ->assertOk()->assertJsonPath('reply', 'Bạn muốn hỏi giá sản phẩm nào? Hãy nhập tên hoặc loại trang sức, ví dụ “giá nhẫn”.');
        $this->postJson(route('chat.reply'), ['message' => 'Giá nhẫn ngọc trai?'])
            ->assertOk()->assertJsonPath('products.0.price', '450.000đ');
        $this->postJson(route('chat.reply'), ['message' => 'gia nhan'])
            ->assertOk()->assertJsonPath('products.0.price', '450.000đ');
    }

    public function test_unaccented_category_and_product_terms_find_prices(): void
    {
        $category = Category::query()->create(['name' => 'Vòng tay', 'slug' => 'vong-tay']);
        Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Vòng kiềng bạc',
            'slug' => 'vong-kieng-bac',
            'price' => 650000,
            'stock' => 3,
        ]);

        $this->postJson(route('chat.reply'), ['message' => 'gia vong'])
            ->assertOk()->assertJsonPath('products.0.price', '650.000đ');
        $this->postJson(route('chat.reply'), ['message' => 'gia kieng'])
            ->assertOk()->assertJsonPath('products.0.price', '650.000đ');
        $this->postJson(route('chat.reply'), ['message' => 'gia day chuyen'])
            ->assertOk()->assertJsonPath('reply', 'Mình chưa tìm thấy sản phẩm phù hợp trong cửa hàng. Bạn thử nhập tên hoặc loại trang sức khác nhé.');
    }

    public function test_product_list_question_finds_requested_category_with_or_without_accents(): void
    {
        $rings = Category::query()->create(['name' => 'Nhẫn', 'slug' => 'nhan']);
        $necklaces = Category::query()->create(['name' => 'Dây chuyền', 'slug' => 'day-chuyen']);
        Product::query()->create(['category_id' => $rings->id, 'name' => 'Nhẫn bạc', 'slug' => 'nhan-bac', 'price' => 490000, 'stock' => 2]);
        Product::query()->create(['category_id' => $necklaces->id, 'name' => 'Dây chuyền bạc', 'slug' => 'day-chuyen-bac', 'price' => 790000, 'stock' => 2]);

        $this->postJson(route('chat.reply'), ['message' => 'danh sach nhan'])
            ->assertOk()->assertJsonCount(1, 'products')->assertJsonPath('products.0.name', 'Nhẫn bạc');
        $this->postJson(route('chat.reply'), ['message' => 'danh sách nhẫn'])
            ->assertOk()->assertJsonCount(1, 'products')->assertJsonPath('products.0.name', 'Nhẫn bạc');
    }

    public function test_complex_advice_uses_a_small_catalog_and_never_calls_llm_for_price(): void
    {
        config()->set('services.gemini.key', 'test-key');
        config()->set('services.gemini.model', 'gemini-3.5-flash-lite');
        $category = Category::query()->create(['name' => 'Nhẫn', 'slug' => 'nhan']);
        Product::query()->create(['category_id' => $category->id, 'name' => 'Nhẫn bạc', 'slug' => 'nhan-bac', 'price' => 490000, 'stock' => 2]);
        Http::preventStrayRequests();
        Http::fake(['https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Bạn nên xem nhẫn bạc cho lễ cưới.']]]]],
        ])]);

        $this->postJson(route('chat.reply'), ['message' => 'Tôi sắp cưới cần mua gì?'])
            ->assertOk()->assertJsonPath('reply', 'Bạn nên xem nhẫn bạc cho lễ cưới.')
            ->assertJsonPath('products.0.name', 'Nhẫn bạc');
        Http::assertSent(fn ($request): bool => $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent'
            && $request->hasHeader('x-goog-api-key', 'test-key')
            && $request['generationConfig']['thinkingConfig']['thinkingLevel'] === 'MINIMAL'
            && $request['generationConfig']['maxOutputTokens'] === 240
            && str_contains($request['contents'][0]['parts'][0]['text'], 'Nhẫn bạc'));

        $this->postJson(route('chat.reply'), ['message' => 'gia nhan'])
            ->assertOk()->assertJsonPath('products.0.price', '490.000đ');
        Http::assertSentCount(1);
    }

    public function test_unsupported_jewelry_and_out_of_scope_questions_do_not_call_llm(): void
    {
        config()->set('services.gemini.key', 'test-key');
        Http::preventStrayRequests();

        $this->postJson(route('chat.reply'), ['message' => 'Cách sạc xe điện?'])
            ->assertOk()
            ->assertJsonPath('reply', 'Mình chỉ hỗ trợ tư vấn trang sức Luna Jewelry, giá sản phẩm và trạng thái đơn hàng.');

        $this->postJson(route('chat.reply'), ['message' => 'Nhẫn bạc của tôi bị rộng, shop có chỉnh size không?'])
            ->assertOk()
            ->assertJsonPath('reply', 'Yêu cầu này hiện ngoài phạm vi hỗ trợ của chatbot, gồm sửa chữa, làm sạch, chỉnh ni, kiểm định, định giá, giá vàng thị trường và tư vấn phong thủy. Bạn vui lòng liên hệ cửa hàng để được tư vấn trực tiếp.');

        $this->postJson(route('chat.reply'), ['message' => 'Giá vàng hôm nay bao nhiêu?'])
            ->assertOk()
            ->assertJsonPath('reply', 'Yêu cầu này hiện ngoài phạm vi hỗ trợ của chatbot, gồm sửa chữa, làm sạch, chỉnh ni, kiểm định, định giá, giá vàng thị trường và tư vấn phong thủy. Bạn vui lòng liên hệ cửa hàng để được tư vấn trực tiếp.');

        $this->postJson(route('chat.reply'), ['message' => 'Tôi muốn mua gì?'])
            ->assertOk()
            ->assertJsonPath('reply', 'Mình hỗ trợ tư vấn trang sức Luna Jewelry. Bạn cho mình biết loại trang sức hoặc dịp bạn đang tìm nhé.');

        Http::assertNothingSent();
    }

    public function test_english_jewelry_advice_question_can_call_llm(): void
    {
        config()->set('services.gemini.key', 'test-key');
        config()->set('services.gemini.model', 'gemini-3.5-flash-lite');
        Http::preventStrayRequests();
        Http::fake(['https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'An elegant ring could work well for a wedding gift.']]]]],
        ])]);

        $this->postJson(route('chat.reply'), ['message' => 'What kind of ring is good for a wedding gift?'])
            ->assertOk()
            ->assertJsonPath('reply', 'An elegant ring could work well for a wedding gift.');

        Http::assertSentCount(1);
    }

    public function test_gemini_requests_are_limited_per_minute(): void
    {
        config()->set('services.gemini.key', 'test-key');
        config()->set('services.gemini.model', 'gemini-3.5-flash-lite');
        config()->set('services.gemini.max_requests_per_minute', 1);
        config()->set('services.gemini.max_requests_per_day', 100);
        Http::preventStrayRequests();
        Http::fake(['https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Bạn có thể chọn một chiếc nhẫn thanh lịch.']]]]],
        ])]);

        $this->postJson(route('chat.reply'), ['message' => 'Tôi sắp cưới cần mua gì?'])->assertOk();
        $this->postJson(route('chat.reply'), ['message' => 'Tôi sắp cưới cần mua gì?'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');

        Http::assertSentCount(1);
    }

    public function test_gemini_requests_are_limited_per_day(): void
    {
        config()->set('services.gemini.key', 'test-key');
        config()->set('services.gemini.model', 'gemini-3.5-flash-lite');
        config()->set('services.gemini.max_requests_per_minute', 10);
        config()->set('services.gemini.max_requests_per_day', 1);
        Http::preventStrayRequests();
        Http::fake(['https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => 'Bạn có thể chọn một chiếc nhẫn thanh lịch.']]]]],
        ])]);

        $this->postJson(route('chat.reply'), ['message' => 'Tôi sắp cưới cần mua gì?'])->assertOk();
        $this->postJson(route('chat.reply'), ['message' => 'Tôi sắp cưới cần mua gì?'])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');

        Http::assertSentCount(1);
    }

    public function test_complex_advice_falls_back_when_llm_is_unavailable(): void
    {
        config()->set('services.gemini.key', 'test-key');
        $category = Category::query()->create(['name' => 'Nhẫn', 'slug' => 'nhan']);
        Product::query()->create(['category_id' => $category->id, 'name' => 'Nhẫn bạc', 'slug' => 'nhan-bac', 'price' => 490000, 'stock' => 2]);
        Http::preventStrayRequests();
        Http::fake(['https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response(['error' => 'unavailable'], 503)]);

        $this->postJson(route('chat.reply'), ['message' => 'Tôi muốn mua trang sức đi tiệc'])
            ->assertOk()->assertJsonPath('products.0.name', 'Nhẫn bạc');
        $this->postJson(route('chat.reply'), ['message' => 'Làm quà cưới'])
            ->assertOk()->assertJsonPath('products.0.name', 'Nhẫn bạc');
    }

    public function test_order_status_requires_login_and_never_reads_another_customers_order(): void
    {
        $owner = User::query()->create(['name' => 'Owner', 'email' => 'owner@example.test', 'password' => 'password']);
        $other = User::query()->create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'password']);
        Order::query()->create([
            'order_code' => 'LJ-ABC123',
            'user_id' => $owner->id,
            'customer_name' => 'Owner',
            'customer_email' => 'owner@example.test',
            'customer_phone' => '0900000000',
            'customer_address' => 'Test address',
            'total_amount' => 100000,
            'payment_method' => 'cod',
            'payment_status' => 'unpaid',
            'status' => 'shipping',
        ]);

        $this->postJson(route('chat.reply'), ['message' => 'Đơn hàng LJ-ABC123 đang giao?'])
            ->assertOk()->assertJsonPath('link_text', 'Đăng nhập');
        $this->actingAs($other)->postJson(route('chat.reply'), ['message' => 'Đơn hàng LJ-ABC123 đang giao?'])
            ->assertOk()->assertJsonMissing(['url' => route('checkout.complete', 'LJ-ABC123')]);
        $this->actingAs($owner)->postJson(route('chat.reply'), ['message' => 'Đơn hàng LJ-ABC123 đang giao?'])
            ->assertOk()->assertJsonPath('reply', 'Đơn LJ-ABC123 hiện ở trạng thái: Đang giao.');
        $this->get(route('checkout.complete', 'LJ-ABC123'))
            ->assertOk()->assertSee('Đang giao')->assertDontSee('đang chờ cửa hàng xác nhận');
    }
}
