export function initializeChat() {
    const widget = document.getElementById('jewelry-chat');
    if (!widget) return;

    const panel = document.getElementById('jewelry-chat-panel');
    const toggle = document.getElementById('jewelry-chat-toggle');
    const close = document.getElementById('jewelry-chat-close');
    const form = document.getElementById('jewelry-chat-form');
    const input = document.getElementById('jewelry-chat-input');
    const messages = document.getElementById('jewelry-chat-messages');

    function setOpen(open) {
        panel.classList.toggle('hidden', !open);
        panel.classList.toggle('flex', open);
        toggle.setAttribute('aria-expanded', String(open));
        if (open) input.focus();
    }

    function addMessage(text, fromUser, links = []) {
        const bubble = document.createElement('div');
        bubble.className = fromUser
            ? 'ml-auto max-w-[90%] rounded-xl rounded-tr-sm bg-[#a88350] px-3 py-2 text-white'
            : 'max-w-[90%] rounded-xl rounded-tl-sm bg-white px-3 py-2 text-[#342821] shadow-sm';
        bubble.textContent = text;
        for (const link of links) {
            const item = document.createElement('a');
            item.href = link.url;
            item.textContent = link.text;
            item.className = 'mt-1 block font-medium text-[#76532b] underline underline-offset-2';
            bubble.append(item);
        }
        messages.append(bubble);
        messages.scrollTop = messages.scrollHeight;
        return bubble;
    }

    async function send(message) {
        addMessage(message, true);
        const pending = addMessage('Đang tìm thông tin...', false);
        input.disabled = true;
        try {
            const response = await fetch(widget.dataset.endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ message }),
            });
            if (!response.ok) throw new Error('Chat request failed');
            const result = await response.json();
            pending.remove();
            const links = (result.products || []).map(product => ({ text: `${product.name} — ${product.price}`, url: product.url }));
            if (result.url) links.push({ text: result.link_text, url: result.url });
            addMessage(result.reply, false, links);
        } catch {
            pending.textContent = 'Chưa thể trả lời lúc này. Bạn vui lòng thử lại sau nhé.';
        } finally {
            input.disabled = false;
            input.focus();
        }
    }

    toggle.addEventListener('click', () => setOpen(panel.classList.contains('hidden')));
    close.addEventListener('click', () => setOpen(false));
    form.addEventListener('submit', event => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message) return;
        input.value = '';
        send(message);
    });
    widget.querySelectorAll('[data-chat-prompt]').forEach(button => button.addEventListener('click', () => send(button.dataset.chatPrompt)));
}
