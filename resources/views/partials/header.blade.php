<header class="border-b border-[#e5e5e5] bg-[#f3f3f3] text-[#1f1d1a]">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-6 gap-y-4 px-5 py-4 lg:flex-nowrap lg:px-8">
        <div class="flex shrink-0 items-center gap-3">
            <span class="flex h-9 w-9 items-center justify-center border border-[#b58d4a] bg-white text-[#b58d4a]" aria-hidden="true">
                <a href="{{ route('home.index') }}">
                    <img
                        src="{{ asset('images/logo.png') }}"
                        class="h-20 w-auto object-contain bg-transparent">
                </a>
            </span>
            <a class="flex flex-col leading-none" href="{{ route('home.index') }}"
                @if (request()->routeIs('home.index')) aria-current="page" @endif ">
                <span class="font-storefront-heading text-xl tracking-[0.14em] text-[#1f1d1a]">Luna Jewelry</span>
            </a>
        </div>

        <div
            class="relative order-last w-full min-w-0 lg:order-none lg:max-w-md lg:flex-1"
            x-data="{
                q: @js(request('q', '')),
                results: [],
                open: false,
                loading: false,
                async search() {
                    const term = this.q.trim();
                    if (term.length < 1) {
                        this.results = [];
                        this.open = false;
                        return;
                    }
                    this.loading = true;
                    try {
                        const res = await fetch('{{ route('products.search') }}?q=' + encodeURIComponent(term), {
                            headers: { 'Accept': 'application/json' }
                        });
                        const json = await res.json();
                        this.results = json.data || [];
                        this.open = true;
                    } catch (e) {
                        this.results = [];
                    } finally {
                        this.loading = false;
                    }
                }
            }"
            @click.outside="open = false"
            @keydown.escape.window="open = false"
        >
            <form action="{{ route('products.index') }}" method="GET" class="flex w-full min-w-0 items-center gap-2.5 border-b border-[#d4d4d4] pb-1.5 text-[#5c5854] transition focus-within:border-[#b58d4a]" role="search">
                <input
                    class="min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-[#1f1d1a] placeholder:text-[#8a8680] focus:ring-0"
                    type="search"
                    name="q"
                    x-model="q"
                    @input.debounce.250ms="search()"
                    @focus="if (results.length > 0) open = true"
                    autocomplete="off"
                    placeholder="Tìm kiếm trang sức..."
                    aria-label="Tìm kiếm sản phẩm">
                <button type="submit" class="flex items-center justify-center text-[#9e783a] transition hover:text-[#1f1d1a]" aria-label="Tìm kiếm">
                    <x-storefront-icon name="search" class="h-4 w-4 shrink-0" />
                </button>
            </form>

            <div
                x-show="open"
                x-cloak
                class="absolute left-0 right-0 top-full z-50 mt-2 overflow-hidden rounded-lg border border-[#e8e3db] bg-white shadow-lg"
            >
                <template x-if="loading">
                    <div class="px-4 py-3 text-xs text-[#756e65]">Đang tìm kiếm...</div>
                </template>
                <template x-if="!loading && results.length === 0">
                    <div class="px-4 py-3 text-xs text-[#756e65]">Không tìm thấy sản phẩm phù hợp.</div>
                </template>
                <ul x-show="!loading && results.length > 0" class="divide-y divide-[#efebe4]">
                    <template x-for="item in results" :key="item.id">
                        <li>
                            <a :href="item.url" class="flex items-center gap-3 px-4 py-2.5 transition hover:bg-[#faf8f4]">
                                <img x-show="item.thumbnail" :src="item.thumbnail" :alt="item.name" class="h-10 w-10 shrink-0 rounded border border-[#e8e3db] object-cover">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-[#1f1d1a]" x-text="item.name"></p>
                                    <p class="text-xs text-[#9e7d47]" x-text="item.price"></p>
                                </div>
                            </a>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-4 text-[#2e2b28]" role="group" aria-label="Tài khoản và mua sắm">
            <a class="flex h-9 w-9 items-center justify-center rounded-full transition hover:bg-[#e6e6e6] hover:text-[#9e783a] focus-visible:outline focus-visible:outline-1 focus-visible:outline-[#b58d4a]" href="{{ auth()->check() ? route('profile.edit') : route('login') }}" aria-label="Tài khoản" title="Tài khoản">
                <x-storefront-icon name="user" class="h-5 w-5" />
            </a>
            <a href="{{ route('cart.show') }}" class="flex h-9 w-9 items-center justify-center rounded-full transition hover:bg-[#e6e6e6] hover:text-[#9e783a] focus-visible:outline focus-visible:outline-1 focus-visible:outline-[#b58d4a]" aria-label="Giỏ hàng" title="Giỏ hàng">
                <x-storefront-icon name="shopping-cart" class="h-5 w-5" />
            </a>
        </div>
    </div>

    <div class="border-t border-[#e6e6e6]">
        <nav class="mx-auto flex max-w-7xl flex-wrap items-center justify-center gap-x-10 gap-y-2 px-5 text-xs uppercase tracking-[0.2em] lg:px-8" aria-label="Danh mục chính">
            <a
                class="border-b-2 py-3.5 font-medium transition {{ request()->routeIs('home.index') ? 'border-[#b58d4a] text-[#1f1d1a]' : 'border-transparent text-[#66625d] hover:text-[#1f1d1a]' }}"
                href="{{ route('home.index') }}"
                @if (request()->routeIs('home.index')) aria-current="page" @endif
                >Trang chủ</a>
            <a
                class="border-b-2 py-3.5 font-medium transition {{ request()->routeIs('products.*') ? 'border-[#b58d4a] text-[#1f1d1a]' : 'border-transparent text-[#66625d] hover:text-[#1f1d1a]' }}"
                href="{{ route('products.index') }}"
                @if (request()->routeIs('products.*')) aria-current="page" @endif
                >Sản phẩm</a>
            <a
                class="border-b-2 py-3.5 font-medium transition {{ request()->routeIs('pages.about') ? 'border-[#b58d4a] text-[#1f1d1a]' : 'border-transparent text-[#66625d] hover:text-[#1f1d1a]' }}"
                href="{{ route('pages.about') }}"
                @if (request()->routeIs('pages.about')) aria-current="page" @endif
                >Về chúng tôi</a>

            <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                <a
                    href="{{ route('pages.news') }}"
                    @click="open = !open"
                    class="inline-flex items-center gap-1 border-b-2 py-3.5 font-medium transition {{ request()->routeIs('pages.news') ? 'border-[#b58d4a] text-[#1f1d1a]' : 'border-transparent text-[#66625d] hover:text-[#1f1d1a]' }}"
                >
                    Tin tức
                    <span class="text-[10px]" aria-hidden="true">▾</span>
                </a>
                <div x-show="open" x-cloak class="absolute left-1/2 top-full z-40 -translate-x-1/2 border border-[#e5e5e5] bg-white p-2 shadow-md">
                    <div class="flex items-center gap-1 whitespace-nowrap">
                        <a href="{{ route('pages.news', 'tin-khuyen-mai') }}" class="inline-flex items-center gap-2 rounded px-3.5 py-2 text-[11px] tracking-[0.12em] text-[#4a453e] transition hover:bg-[#f8f6f2] hover:text-[#b58d4a]">
                            <svg class="h-4 w-4 shrink-0 text-[#b58d4a]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5a2 2 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z" /></svg>
                            <span>Tin khuyến mãi</span>
                        </a>
                        <a href="{{ route('pages.news', 'blog-trang-suc') }}" class="inline-flex items-center gap-2 rounded px-3.5 py-2 text-[11px] tracking-[0.12em] text-[#4a453e] transition hover:bg-[#f8f6f2] hover:text-[#b58d4a]">
                            <svg class="h-4 w-4 shrink-0 text-[#b58d4a]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                            <span>Blog trang sức</span>
                        </a>
                        <a href="{{ route('pages.news', 'tuyen-dung') }}" class="inline-flex items-center gap-2 rounded px-3.5 py-2 text-[11px] tracking-[0.12em] text-[#4a453e] transition hover:bg-[#f8f6f2] hover:text-[#b58d4a]">
                            <svg class="h-4 w-4 shrink-0 text-[#b58d4a]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                            <span>Tuyển dụng</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="relative" x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false">
                <a
                    href="{{ route('pages.services') }}"
                    @click="open = !open"
                    class="inline-flex items-center gap-1 border-b-2 py-3.5 font-medium transition {{ request()->routeIs('pages.services') ? 'border-[#b58d4a] text-[#1f1d1a]' : 'border-transparent text-[#66625d] hover:text-[#1f1d1a]' }}"
                >
                    Dịch vụ
                    <span class="text-[10px]" aria-hidden="true">▾</span>
                </a>
                <div x-show="open" x-cloak class="absolute left-1/2 top-full z-40 -translate-x-1/2 border border-[#e5e5e5] bg-white p-2 shadow-md">
                    <div class="flex items-center gap-1 whitespace-nowrap">
                        <a href="{{ route('pages.services', 'tong-hop-chinh-sach') }}" class="inline-flex items-center gap-2 rounded px-3.5 py-2 text-[11px] tracking-[0.12em] text-[#4a453e] transition hover:bg-[#f8f6f2] hover:text-[#b58d4a]">
                            <svg class="h-4 w-4 shrink-0 text-[#b58d4a]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                            <span>Tổng hợp chính sách</span>
                        </a>
                        <a href="{{ route('pages.services', 'chinh-sach-thu-doi') }}" class="inline-flex items-center gap-2 rounded px-3.5 py-2 text-[11px] tracking-[0.12em] text-[#4a453e] transition hover:bg-[#f8f6f2] hover:text-[#b58d4a]">
                            <svg class="h-4 w-4 shrink-0 text-[#b58d4a]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                            <span>Chính sách thu đổi</span>
                        </a>
                        <a href="{{ route('pages.services', 'chinh-sach-giao-hang') }}" class="inline-flex items-center gap-2 rounded px-3.5 py-2 text-[11px] tracking-[0.12em] text-[#4a453e] transition hover:bg-[#f8f6f2] hover:text-[#b58d4a]">
                            <svg class="h-4 w-4 shrink-0 text-[#b58d4a]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" /></svg>
                            <span>Chính sách giao hàng</span>
                        </a>
                        <a href="{{ route('pages.services', 'chinh-sach-bao-hanh') }}" class="inline-flex items-center gap-2 rounded px-3.5 py-2 text-[11px] tracking-[0.12em] text-[#4a453e] transition hover:bg-[#f8f6f2] hover:text-[#b58d4a]">
                            <svg class="h-4 w-4 shrink-0 text-[#b58d4a]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" /></svg>
                            <span>Chính sách bảo hành</span>
                        </a>
                    </div>
                </div>
            </div>
        </nav>
    </div>
</header>