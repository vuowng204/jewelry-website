@extends('layouts.layoutmaster')

@section('title', 'Về chúng tôi | Luna Jewelry')

@section('content')
    <div class="border-b border-[#efebe4] bg-[#f8f6f2] px-5 py-10 text-center sm:py-14">
        <p class="text-xs font-medium uppercase tracking-[0.2em] text-[#9e783a]">Thương hiệu</p>
        <h1 class="mt-2 font-storefront-heading text-3xl font-medium text-[#1c1714] sm:text-4xl">Về Luna Jewelry</h1>
        <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-[#6e675e]">
            Tinh tế trong từng đường nét chế tác, Luna Jewelry mang đến những thiết kế trang sức thanh lịch, bền vững và giàu dấu ấn cá nhân.
        </p>
    </div>

    <div class="bg-white">
        <div class="mx-auto max-w-5xl space-y-10 px-5 py-12 lg:px-8">
            <section class="grid gap-6 rounded-xl border border-[#e8e3db] bg-[#faf8f4] p-6 sm:grid-cols-3 sm:p-8">
                <div>
                    <h2 class="font-storefront-heading text-lg text-[#1f1d1a]">Giá trị cốt lõi</h2>
                    <p class="mt-2 text-sm leading-relaxed text-[#6e675e]">
                        Chất liệu tuyển chọn, kiểm định minh bạch và hoàn thiện tỉ mỉ bởi đội ngũ nghệ nhân kim hoàn giàu kinh nghiệm.
                    </p>
                </div>
                <div>
                    <h2 class="font-storefront-heading text-lg text-[#1f1d1a]">Thiết kế vượt thời gian</h2>
                    <p class="mt-2 text-sm leading-relaxed text-[#6e675e]">
                        Phong cách tối giản hiện đại, dễ dàng phối hợp hàng ngày hoặc làm quà tặng ý nghĩa trong những dịp đặc biệt.
                    </p>
                </div>
                <div>
                    <h2 class="font-storefront-heading text-lg text-[#1f1d1a]">Đồng hành trọn đời</h2>
                    <p class="mt-2 text-sm leading-relaxed text-[#6e675e]">
                        Cam kết bảo hành, làm sạch và thu đổi rõ ràng để mỗi món trang sức luôn giữ trọn vẻ đẹp ban đầu.
                    </p>
                </div>
            </section>

            <section class="rounded-xl border border-[#e8e3db] bg-white p-6 sm:p-8">
                <h2 class="font-storefront-heading text-2xl text-[#1f1d1a]">Câu chuyện thương hiệu</h2>
                <p class="mt-3 text-sm leading-relaxed text-[#4a453e]">
                    Luna Jewelry được thành lập với mong muốn biến trang sức trở thành người bạn đồng hành nhẹ nhàng nhưng đầy tự tin của mỗi khách hàng. Từ nhẫn, dây chuyền, bông tai đến lắc tay, từng sản phẩm đều được chăm chút từ khâu phác thảo, chọn đá đến đánh bóng hoàn thiện.
                </p>
                <div class="mt-6">
                    <a href="{{ route('products.index') }}" class="inline-flex items-center rounded-md bg-[#23201d] px-5 py-2.5 text-xs font-medium uppercase tracking-[0.14em] text-[#faf9f7] transition hover:bg-[#b89762]">
                        Khám phá bộ sưu tập →
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
