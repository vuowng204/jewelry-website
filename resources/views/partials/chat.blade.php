<div id="jewelry-chat" data-endpoint="{{ route('chat.reply') }}" class="fixed bottom-5 right-5 z-50 sm:bottom-7 sm:right-7">
    <section id="jewelry-chat-panel" aria-label="Trợ lý Luna Jewelry" class="mb-3 hidden h-[min(70vh,34rem)] w-[min(calc(100vw-2.5rem),22rem)] flex-col overflow-hidden rounded-2xl border border-[#e7dbca] bg-white shadow-2xl">
        <div class="flex items-center justify-between bg-[#342821] px-4 py-3 text-white">
            <div><h2 class="font-storefront-heading text-lg">Luna hỗ trợ bạn</h2><p class="text-xs text-[#e1d3c5]">Hỏi về sản phẩm và đơn hàng</p></div>
            <button id="jewelry-chat-close" type="button" aria-label="Đóng trò chuyện" class="rounded p-1 hover:bg-white/10">✕</button>
        </div>
        <div id="jewelry-chat-messages" role="log" aria-live="polite" class="flex-1 space-y-3 overflow-y-auto bg-[#fcfaf7] p-4 text-sm">
            <div class="max-w-[90%] rounded-xl rounded-tl-sm bg-white px-3 py-2 text-[#342821] shadow-sm">Xin chào! Mình có thể giúp bạn xem giá, gợi ý trang sức hoặc kiểm tra đơn hàng.</div>
        </div>
        <div class="flex flex-wrap gap-1.5 border-t border-[#eee4d8] px-3 py-2">
            <button type="button" data-chat-prompt="Giá sản phẩm" class="rounded-full border border-[#cfb78e] px-2.5 py-1 text-xs text-[#6e5132] hover:bg-[#f6eee3]">Hỏi giá</button>
            <button type="button" data-chat-prompt="Gợi ý sản phẩm" class="rounded-full border border-[#cfb78e] px-2.5 py-1 text-xs text-[#6e5132] hover:bg-[#f6eee3]">Gợi ý</button>
            <button type="button" data-chat-prompt="Đơn hàng đang giao" class="rounded-full border border-[#cfb78e] px-2.5 py-1 text-xs text-[#6e5132] hover:bg-[#f6eee3]">Đơn đang giao</button>
        </div>
        <form id="jewelry-chat-form" class="flex gap-2 border-t border-[#eee4d8] p-3">
            <label for="jewelry-chat-input" class="sr-only">Nhập câu hỏi</label>
            <input id="jewelry-chat-input" name="message" maxlength="500" required autocomplete="off" placeholder="Nhập câu hỏi..." class="min-w-0 flex-1 rounded-lg border-[#d7c8b8] text-sm focus:border-[#a88350] focus:ring-[#a88350]">
            <button type="submit" class="rounded-lg bg-[#a88350] px-3 text-sm font-medium text-white hover:bg-[#8c6b3e]">Gửi</button>
        </form>
    </section>
    <button id="jewelry-chat-toggle" type="button" aria-label="Mở trò chuyện" aria-expanded="false" aria-controls="jewelry-chat-panel" class="ml-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#342821] text-white shadow-xl transition hover:bg-[#594537] focus:outline-none focus:ring-4 focus:ring-[#d5b886]">
        <svg class="h-7 w-7 shrink-0 text-[#e2cbb0]" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round" aria-hidden="true">
            <path d="M5 10h22l-11 17L5 10Zm0 0 5-6h12l5 6M10 4l6 23 6-23M5 10h22" />
        </svg>
    </button>
</div>
