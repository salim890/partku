<style>
    .chat-floating-btn {
        position: fixed;
        bottom: 105px;
        right: 30px;
        width: 58px;
        height: 58px;
        border-radius: 50%;
        background-color: #cc0000;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 16px rgba(204, 0, 0, 0.35);
        cursor: pointer;
        z-index: 1060;
        transition: transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        border: none;
    }
    .chat-floating-btn:hover { transform: scale(1.08); color: white; }
    .chat-unread-pill {
        position: absolute;
        top: -4px;
        right: -4px;
        min-width: 22px;
        height: 22px;
        padding: 0 5px;
        border-radius: 999px;
        background: #141720;
        color: #fff;
        font-size: 0.7rem;
        font-weight: 800;
        border: 2px solid #fff;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .chat-popup-box {
        position: fixed;
        bottom: 30px;
        right: 100px;
        width: 380px;
        max-width: calc(100vw - 40px);
        height: 520px;
        max-height: calc(100vh - 100px);
        background: white;
        border-radius: 14px;
        box-shadow: 0 12px 36px rgba(0,0,0,0.25);
        display: none;
        flex-direction: column;
        overflow: hidden;
        z-index: 1060;
        border: 1px solid #dee2e6;
        animation: chatSlideUp 0.25s ease-out;
    }
    @keyframes chatSlideUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .chat-popup-header {
        background: #cc0000;
        color: white;
        padding: 14px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .chat-popup-body {
        flex: 1;
        overflow-y: auto;
        padding: 16px;
        background: #f8f9fa;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }
    .customer-bubble {
        max-width: 82%;
        padding: 10px 14px;
        border-radius: 14px;
        font-size: 0.88rem;
        line-height: 1.4;
        word-wrap: break-word;
    }
    .bubble-admin {
        align-self: flex-start;
        background: white;
        color: #212529;
        border: 1px solid #e9ecef;
        border-bottom-left-radius: 4px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.04);
    }
    .bubble-user {
        align-self: flex-end;
        background: #cc0000;
        color: white;
        border-bottom-right-radius: 4px;
        box-shadow: 0 2px 6px rgba(204, 0, 0, 0.25);
    }
    .bubble-time {
        font-size: 0.68rem;
        opacity: 0.75;
        margin-top: 4px;
        text-align: right;
    }
    .chat-popup-footer {
        padding: 12px 14px;
        background: white;
        border-top: 1px solid #eef0f2;
    }
    .widget-date-divider {
        align-self: center;
        font-size: 0.68rem;
        color: #6c757d;
        background: #e9ecef;
        padding: 2px 10px;
        border-radius: 999px;
    }
</style>

{{-- Tombol Mengambang --}}
<button type="button" class="chat-floating-btn" id="customerChatToggle" title="Live Chat Konsultasi PartKu">
    <i class="bi bi-chat-dots-fill fs-4" id="chatBtnIcon"></i>
    <span class="chat-unread-pill d-none" id="customerChatUnreadBadge">0</span>
</button>

{{-- Kotak Popup Obrolan --}}
<div class="chat-popup-box" id="customerChatBox">
    <div class="chat-popup-header">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-headset fs-4"></i>
            <div>
                <div class="fw-bold" style="font-size: 0.95rem; line-height: 1.2;">Live Super Chat PartKu</div>
                <small class="opacity-75" style="font-size: 0.73rem;">Riwayat tersimpan permanen</small>
            </div>
        </div>
        <button type="button" class="btn btn-sm text-white p-0 border-0 fs-5" id="customerChatClose">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="chat-popup-body" id="customerChatMessages">
        @auth
            @if(Auth::user()->role === 'admin')
                <div class="alert alert-warning p-3 small my-auto text-center border-0">
                    <i class="bi bi-shield-lock-fill fs-2 text-warning d-block mb-2"></i>
                    <h6 class="fw-bold mb-1">Mode Admin Aktif</h6>
                    <p class="text-muted small mb-3">Anda masuk sebagai <strong>Admin PartKu</strong>. Kelola dan balas seluruh pesan pelanggan di Meja Chat Admin.</p>
                    <a href="{{ route('admin.chat.index') }}" class="btn btn-danger btn-sm w-100 fw-bold py-2">
                        <i class="bi bi-chat-left-text-fill me-1"></i> Buka Meja Chat Admin
                    </a>
                </div>
            @else
                <div class="customer-bubble bubble-admin" id="chatWelcomeBubble">
                    <div>Halo <strong>{{ auth()->user()->name }}</strong>! 👋 Selamat datang di Live Super Chat PartKu. Riwayat pesan Anda tersimpan otomatis. Ada suku cadang yang ingin ditanyakan?</div>
                    <div class="bubble-time text-muted">Admin PartKu</div>
                </div>
            @endif
        @else
            <div class="my-auto text-center p-3">
                <i class="bi bi-person-lock text-danger fs-1 mb-2 d-block"></i>
                <h6 class="fw-bold">Login Diperlukan</h6>
                <p class="small text-muted mb-3">Silakan masuk ke akun Anda untuk konsultasi langsung dengan Admin PartKu.</p>
                <div class="d-grid gap-2">
                    <a href="{{ route('login') }}" class="btn btn-danger btn-sm fw-bold py-2">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                    </a>
                    <a href="{{ route('register') }}" class="btn btn-outline-secondary btn-sm fw-bold py-2">
                        <i class="bi bi-person-plus me-1"></i> Daftar Akun Baru
                    </a>
                </div>
            </div>
        @endauth
    </div>

    @auth
        @if(Auth::user()->role === 'customer')
            <div class="chat-popup-footer">
                <form id="customerSendForm" class="d-flex gap-2">
                    @csrf
                    <input type="text" id="customerChatInput" class="form-control form-control-sm" placeholder="Ketik keluhan / tanya sparepart..." autocomplete="off" required>
                    <button type="submit" class="btn btn-danger btn-sm px-3 fw-bold" id="customerChatSendBtn">
                        <i class="bi bi-send-fill"></i>
                    </button>
                </form>
            </div>
        @endif
    @endauth
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const toggleBtn = document.getElementById('customerChatToggle');
    const closeBtn = document.getElementById('customerChatClose');
    const chatBox = document.getElementById('customerChatBox');
    const chatMessages = document.getElementById('customerChatMessages');
    const sendForm = document.getElementById('customerSendForm');
    const chatInput = document.getElementById('customerChatInput');
    const sendBtn = document.getElementById('customerChatSendBtn');
    const unreadBadge = document.getElementById('customerChatUnreadBadge');

    let isChatOpen = false;
    let historyLoaded = false;
    let lastCustomerMsgId = 0;
    let renderedIds = new Set();
    let lastDate = '';
    let customerPollTimer = null;
    const isAuthCustomer = {{ (Auth::check() && Auth::user()->role === 'customer') ? 'true' : 'false' }};

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function updateUnreadBadge(count) {
        if (!unreadBadge) return;
        unreadBadge.textContent = count;
        unreadBadge.classList.toggle('d-none', count <= 0 || isChatOpen);
    }

    window.openCustomerChat = function() {
        isChatOpen = true;
        chatBox.style.display = 'flex';
        sessionStorage.setItem('partku_chat_open', '1');
        updateUnreadBadge(0);
        if (isAuthCustomer) {
            fetchCustomerMessages(true);
            if (!customerPollTimer) {
                customerPollTimer = setInterval(() => fetchCustomerMessages(false), 3000);
            }
            if (chatInput) chatInput.focus();
        }
    };

    window.closeCustomerChat = function() {
        isChatOpen = false;
        chatBox.style.display = 'none';
        sessionStorage.setItem('partku_chat_open', '0');
        if (customerPollTimer) {
            clearInterval(customerPollTimer);
            customerPollTimer = null;
        }
    };

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            if (isChatOpen) window.closeCustomerChat();
            else window.openCustomerChat();
        });
    }
    if (closeBtn) {
        closeBtn.addEventListener('click', window.closeCustomerChat);
    }

    function fetchCustomerMessages(forceFull = false) {
        if (!isAuthCustomer) return;
        const afterParam = (!historyLoaded || forceFull) ? 0 : lastCustomerMsgId;

        fetch(`/chat/messages?after_id=${afterParam}&mark_read=${isChatOpen ? 1 : 0}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => res.ok ? res.json() : null)
        .then(data => {
            if (!data || data.status !== 'success') return;
            historyLoaded = true;
            updateUnreadBadge(data.unread_count || 0);

            if (data.messages && data.messages.length > 0) {
                let added = 0;
                data.messages.forEach(m => {
                    if (!renderedIds.has(m.id)) {
                        appendCustomerBubble(m);
                        renderedIds.add(m.id);
                        if (m.id > lastCustomerMsgId) lastCustomerMsgId = m.id;
                        added++;
                    }
                });
                if (added > 0) chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        })
        .catch(err => console.error('Error fetching chat messages:', err));
    }

    function appendCustomerBubble(m) {
        if (m.date && m.date !== lastDate) {
            const d = document.createElement('div');
            d.className = 'widget-date-divider';
            d.textContent = m.date;
            chatMessages.appendChild(d);
            lastDate = m.date;
        }
        const bubble = document.createElement('div');
        bubble.className = `customer-bubble ${m.is_me ? 'bubble-user' : 'bubble-admin'}`;
        bubble.innerHTML = `
            <div>${escapeHtml(m.message)}</div>
            <div class="bubble-time">${escapeHtml(m.time)}</div>
        `;
        chatMessages.appendChild(bubble);
    }

    if (sendForm) {
        sendForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const text = chatInput.value.trim();
            if (!text) return;

            chatInput.value = '';
            if (sendBtn) sendBtn.disabled = true;

            fetch('{{ route('chat.send') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ message: text })
            })
            .then(res => {
                if (res.status === 401 || res.status === 419) {
                    if (window.PartKuToast) window.PartKuToast.show('Sesi Anda telah berakhir. Silakan login kembali.', 'error');
                    return null;
                }
                return res.json();
            })
            .then(data => {
                if (data && data.status === 'success' && data.message) {
                    if (!renderedIds.has(data.message.id)) {
                        appendCustomerBubble(data.message);
                        renderedIds.add(data.message.id);
                        if (historyLoaded && data.message.id > lastCustomerMsgId) {
                            lastCustomerMsgId = data.message.id;
                        }
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }
                }
            })
            .catch(err => console.error('Error sending message:', err))
            .finally(() => {
                if (sendBtn) sendBtn.disabled = false;
                if (chatInput) chatInput.focus();
            });
        });
    }

    // Check unread badge & restore open state on page refresh
    if (isAuthCustomer) {
        if (sessionStorage.getItem('partku_chat_open') === '1') {
            window.openCustomerChat();
        } else {
            fetch('{{ route('chat.unread') }}', { headers: { 'Accept': 'application/json' } })
                .then(res => res.ok ? res.json() : null)
                .then(d => { if (d && d.status === 'success') updateUnreadBadge(d.unread || 0); })
                .catch(() => {});
        }
    }
});
</script>
