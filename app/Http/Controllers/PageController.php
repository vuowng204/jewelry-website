<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('pages.about');
    }

    public function news(?string $slug = null): View
    {
        $topics = [
            'tin-khuyen-mai' => [
                'title' => 'Tin khuyến mãi',
                'summary' => 'Cập nhật các chương trình ưu đãi, quà tặng và sự kiện tri ân khách hàng mới nhất từ Luna Jewelry.',
                'items' => [
                    ['title' => 'Ưu đãi mùa lễ hội — Giảm đến 15% bộ sưu tập Nhẫn & Dây chuyền', 'date' => '20/12/2026', 'desc' => 'Áp dụng cho toàn bộ đơn hàng trực tuyến và tại cửa hàng khi mua từ 2 sản phẩm trở lên.'],
                    ['title' => 'Tặng hộp đựng trang sức cao cấp cho đơn hàng từ 3.000.000đ', 'date' => '10/12/2026', 'desc' => 'Số lượng quà tặng có hạn, áp dụng đồng thời với chính sách miễn phí giao hàng toàn quốc.'],
                ],
            ],
            'blog-trang-suc' => [
                'title' => 'Blog trang sức',
                'summary' => 'Chia sẻ kiến thức bảo quản, phối đồ và câu chuyện chế tác đằng sau từng thiết kế trang sức.',
                'items' => [
                    ['title' => 'Cách bảo quản trang sức bạc và vàng luôn sáng bóng tại nhà', 'date' => '15/12/2026', 'desc' => 'Hướng dẫn vệ sinh nhẹ nhàng bằng khăn chuyên dụng và tránh tiếp xúc hóa chất tẩy rửa.'],
                    ['title' => 'Bí quyết chọn nhẫn và dây chuyền phù hợp với từng dáng cổ & bàn tay', 'date' => '05/12/2026', 'desc' => 'Gợi ý phối hợp các thiết kế tối giản giúp tôn lên nét thanh lịch hàng ngày.'],
                ],
            ],
            'tuyen-dung' => [
                'title' => 'Tuyển dụng',
                'summary' => 'Gia nhập đội ngũ Luna Jewelry để cùng kiến tạo trải nghiệm mua sắm trang sức tinh tế.',
                'items' => [
                    ['title' => 'Chuyên viên Tư vấn Trang sức (Full-time / Part-time)', 'date' => 'Đang tuyển', 'desc' => 'Tư vấn khách hàng tại showroom và trực tuyến, yêu thích thời trang & trang sức.'],
                    ['title' => 'Nhân viên Chăm sóc Khách hàng & Vận hành Đơn hàng', 'date' => 'Đang tuyển', 'desc' => 'Hỗ trợ xử lý đơn hàng, theo dõi giao nhận và giải đáp thắc mắc sau bán hàng.'],
                ],
            ],
        ];

        $activeTopic = $slug && isset($topics[$slug]) ? $slug : 'tin-khuyen-mai';

        return view('pages.news', [
            'topics' => $topics,
            'activeTopic' => $activeTopic,
            'current' => $topics[$activeTopic],
        ]);
    }

    public function services(?string $slug = null): View
    {
        $policies = [
            'tong-hop-chinh-sach' => [
                'title' => 'Tổng hợp chính sách',
                'summary' => 'Toàn bộ quy định về bảo hành, thu đổi và giao nhận tại Luna Jewelry nhằm đảm bảo quyền lợi tối đa cho khách hàng.',
                'points' => [
                    'Cam kết 100% sản phẩm đúng chất liệu, trọng lượng và thông số công bố.',
                    'Hỗ trợ làm sạch, đánh bóng trang sức định kỳ miễn phí trọn đời.',
                    'Minh bạch hóa đơn, chứng từ và hỗ trợ khách hàng nhanh chóng qua hotline.',
                ],
            ],
            'chinh-sach-thu-doi' => [
                'title' => 'Chính sách thu đổi',
                'summary' => 'Hỗ trợ đổi mẫu hoặc thu mua lại sản phẩm trang sức Luna Jewelry với mức giá ưu đãi.',
                'points' => [
                    'Đổi size miễn phí trong vòng 7 ngày kể từ ngày nhận hàng (sản phẩm còn nguyên vẹn, chưa qua chỉnh sửa).',
                    'Hỗ trợ đổi sang mẫu khác có giá trị tương đương hoặc cao hơn trong 15 ngày.',
                    'Thu đổi nâng cấp sản phẩm vàng/bạc theo bảng giá niêm yết tại thời điểm giao dịch.',
                ],
            ],
            'chinh-sach-giao-hang' => [
                'title' => 'Chính sách giao hàng',
                'summary' => 'Giao hàng toàn quốc an toàn, đóng gói bảo mật và kiểm tra hàng trước khi thanh toán.',
                'points' => [
                    'Nội thành: giao nhanh trong 24–48 giờ làm việc.',
                    'Tỉnh thành khác: giao tiêu chuẩn từ 2–4 ngày làm việc qua đơn vị vận chuyển uy tín.',
                    'Khách hàng được quyền kiểm tra ngoại quan và đúng mẫu mã trước khi nhận hàng.',
                ],
            ],
            'chinh-sach-bao-hanh' => [
                'title' => 'Chính sách bảo hành',
                'summary' => 'Bảo hành kỹ thuật và làm mới trang sức để sản phẩm luôn bền đẹp theo thời gian.',
                'points' => [
                    'Bảo hành miễn phí 12 tháng đối với lỗi kỹ thuật, bung chấu, đứt móc khóa.',
                    'Miễn phí siêu âm làm sạch và đánh bóng bề mặt trọn đời sản phẩm.',
                    'Hỗ trợ gắn lại đá tấm rơi rớt với chi phí ưu đãi sau thời gian bảo hành.',
                ],
            ],
        ];

        $activePolicy = $slug && isset($policies[$slug]) ? $slug : 'tong-hop-chinh-sach';

        return view('pages.services', [
            'policies' => $policies,
            'activePolicy' => $activePolicy,
            'current' => $policies[$activePolicy],
        ]);
    }
}
