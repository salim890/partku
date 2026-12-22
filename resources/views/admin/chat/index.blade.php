@extends('layouts.admin')

@section('title', 'Live Super Chat')

@push('styles')
<style>
    .chat-container {
        height: calc(100vh - 180px);
        min-height: 550px;
        background: #fff;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        border: 1px solid #eef0f2;
    }
    .conversation-list {
        height: 100%;
        display: flex;
        flex-direction: column;
        border-right: 1px solid #eef0f2;
    }
    .conversation-scroll {
        flex: 1;
        overflow-y: auto;
    }
    .conversation-item {
        padding: 14px 16px;
        border-bottom: 1px solid #f8f9fa;
        cursor: pointer;
        transition: all 0.2s;
        text-decoration: none;
        color: inherit;
        display: block;
    }
    .conversation-item:hover, .conversation-item.active {
        background-color: #f8f9fa;
    }
    .conversation-item.active {
        border-left: 4px solid #cc0000;
        background-color: #fff5f5;
    }
    .chat-box {
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    .chat-messages {
        flex: 1;
        overflow-y: auto;
        padding: 20px;
        background: #fafbfc;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .message-bubble {
        max-width: 72%;
        padding: 10px 16px;
        border-radius: 16px;
        font-size: 0.9rem;
        position: relative;
        word-wrap: break-word;
    }
    .message-customer {
        align-self: flex-start;
        background: #ffffff;
        color: #212529;
        border: 1px solid #e9ecef;
        border-bottom-left-radius: 4px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.04);
    }
    .message-admin {
        align-self: flex-end;
        background: #cc0000;
        color: #ffffff;
        border-bottom-right-radius: 4px;
    }
    .message-time {
        font-size: 0.7rem;
        margin-top: 4px;
        opacity: 0.75;
        text-align: right;
    }
    .chat-date-divider {
        align-self: center;
        font-size: 0.72rem;
        color: #6c757d;
        background: #e9ecef;
        padding: 2px 10px;
        border-radius: 999px;
    }
    .chat-input-area {
        padding: 14px 20px;
        background: #ffffff;
        border-top: 1px solid #eef0f2;
    }
    @media (max-width: 767.98px) {
        .chat-container { height: auto; min-height: auto; }
        .conversation-list { max-height: 290px; border-right: none; border-bottom: 1px solid #eef0f2; }
        .chat-box { height: 460px; }
        .message-bubble { max-width: 86%; }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <div class="row g-0 chat-container">

        {{-- KOLOM KIRI: DAFTAR CUSTOMER + SEARCH BAR --}}
        <div class="col-md-4 col-lg-3 conversation-list bg-white">
            <div class="p-3 border-bottom bg-light">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0"><i class="bi bi-chat-text text-danger me-2"></i> Percakapan</h6>
                    <span class="badge bg-danger rounded-pill d-none" id="totalUnreadBadge">0</span>
                </div>
                <div class="input-group input-group-sm mb-1">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-danger"></i></span>
                    <input type="text" id="chatSearchInput" class="form-control" placeholder="Cari nama, email, isi pesan..." autocomplete="off">
                    <button type="button" id="clearChatSearchBtn" class="btn btn-outline-secondary d-none"><i class="bi bi-x"></i></button>
                </div>
                <small class="text-muted" id="conversationStatus">Memuat percakapan...</small>
            </div>

            <div class="conversation-scroll" id="conversationItems">
                <div class="text-center py-5 text-muted small">
                    <div class="spinner-border spinner-border-sm text-danger mb-2" role="status"></div>
                    <div>Memuat daftar customer...</div>
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: RUANG CHAT AKTIF --}}
        <div class="col-md-8 col-lg-9 chat-box">

            {{-- HEADER CHAT AKTIF --}}
            <div class="p-3 border-bottom bg-white d-flex justify-content-between align-items-center" id="chatHeader" style="display: none !important;">
                <div class="d-flex align-items-center gap-3">
                    <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 42px; height: 42px;" id="activeAvatar">C</div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark" id="activeCustomerName">Customer Name</h6>
                        <small class="text-muted" id="activeCustomerEmail">customer@email.com</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">
                        <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Tersimpan Permanen
                    </span>
                </div>
            </div>

            {{-- KOTAK PESAN CHAT --}}
            <div class="chat-messages" id="chatMessages">
                <div class="text-center my-auto py-5 text-muted" id="emptyPlaceholder">
                    <i class="bi bi-chat-heart text-danger fs-1 d-block mb-3"></i>
                    <h5 class="fw-bold text-dark">Pusat Layanan Live Super Chat</h5>
                    <p class="small text-muted mb-0">Pilih salah satu percakapan pelanggan di sebelah kiri. Seluruh riwayat pesan tersimpan permanen di PostgreSQL.</p>
                </div>
            </div>

            {{-- FORM KIRIM PESAN ADMIN --}}
            <div class="chat-input-area" id="chatInputArea" style="display: none;">
                <form id="adminSendForm" class="d-flex gap-2">
                    @csrf
                    <input type="text" id="adminMessageInput" class="form-control" placeholder="Ketik balasan untuk pelanggan... (Tekan Enter)" autocomplete="off" required>
                    <button type="submit" class="btn btn-danger px-4 fw-bold" id="adminSendBtn">
                        <i class="bi bi-send-fill me-1"></i> Kirim
                    </button>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener("DOMContentLoaded", function() {
    let activeCustomerId = null;
    let lastMessageId = 0;
    let renderedMessageIds = new Set();
    let lastRenderedDate = '';
    let activeFetchToken = 0;
    let searchDebounce = null;
    let currentSearch = '';
    let conversationCache = [];

    const conversationItems = document.getElementById('conversationItems');
    const chatHeader = document.getElementById('chatHeader');
    const chatMessages = document.getElementById('chatMessages');
    const chatInputArea = document.getElementById('chatInputArea');
    const adminSendForm = document.getElementById('adminSendForm');
    const adminMessageInput = document.getElementById('adminMessageInput');
    const adminSendBtn = document.getElementById('adminSendBtn');
    const conversationStatus = document.getElementById('conversationStatus');
    const totalUnreadBadge = document.getElementById('totalUnreadBadge');
    const chatSearchInput = document.getElementById('chatSearchInput');
    const clearChatSearchBtn = document.getElementById('clearChatSearchBtn');

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text == null ? '' : String(text);
        return div.innerHTML;
    }

    function updateUnreadBadges(total) {
        if (total > 0) {
            totalUnreadBadge.textContent = total;
            totalUnreadBadge.classList.remove('d-none');
        } else {
            totalUnreadBadge.classList.add('d-none');
        }
        const sidebarBadge = document.getElementById('sidebarChatUnreadBadge');
        if (sidebarBadge) {
            sidebarBadge.textContent = total;
            sidebarBadge.classList.toggle('d-none', total <= 0);
        }
    }

    function loadConversations() {
        const url = new URL('{{ route('admin.chat.conversations') }}', window.location.origin);
        if (currentSearch) url.searchParams.set('search', currentSearch);

        fetch(url.toString(), { headers: { 'Accept': 'application/json' } })
            .then(res => {
                if (res.status === 401 || res.status === 419) {
                    window.location.href = '{{ route('login') }}';
                    return null;
                }
                return res.json();
            })
            .then(data => {
                if (!data || data.status !== 'success') return;
                conversationCache = data.conversations || [];
                updateUnreadBadges(data.total_unread || 0);
                renderConversations(conversationCache);

                // Auto-restore percakapan terakhir jika tab di-refresh
                if (!activeCustomerId) {
                    const savedId = parseInt(sessionStorage.getItem('partku_admin_active_chat') || '0', 10);
                    if (savedId > 0) {
                        const found = conversationCache.find(c => Number(c.id) === savedId);
                        if (found) selectCustomer(found.id, found.name, found.email, false);
                    }
                }
            })
            .catch(err => console.error('Error load conversations:', err));
    }

    function renderConversations(list) {
        conversationStatus.textContent = list.length + (currentSearch ? ' hasil cocok' : ' percakapan');
        if (list.length === 0) {
            conversationItems.innerHTML = `
                <div class="text-center py-5 text-muted small px-3">
                    <i class="bi bi-inbox fs-2 text-secondary d-block mb-2"></i>
                    ${currentSearch ? 'Tidak ada percakapan cocok dengan "' + escapeHtml(currentSearch) + '".' : 'Belum ada pelanggan yang memulai chat.'}
                </div>
            `;
            return;
        }

        conversationItems.innerHTML = '';
        list.forEach(c => {
            const item = document.createElement('div');
            item.className = 'conversation-item' + (Number(activeCustomerId) === Number(c.id) ? ' active' : '');
            item.dataset.id = c.id;

            const unreadBadge = c.unread > 0 ? `<span class="badge bg-danger rounded-pill">${c.unread}</span>` : '';
            const initial = c.name ? c.name.charAt(0).toUpperCase() : 'C';

            item.innerHTML = `
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.85rem;">
                            ${escapeHtml(initial)}
                        </div>
                        <div class="min-w-0">
                            <strong class="text-dark small d-block text-truncate">${escapeHtml(c.name)}</strong>
                            <div class="text-muted text-truncate" style="font-size: 0.68rem;">${escapeHtml(c.email)}</div>
                        </div>
                    </div>
                    <small class="text-muted flex-shrink-0 ms-1" style="font-size: 0.68rem;">${escapeHtml(c.last_time)}</small>
                </div>
                <div class="d-flex justify-content-between align-items-center ps-4 ms-2">
                    <div class="small text-muted text-truncate" style="max-width: 160px;">
                        ${escapeHtml(c.last_message || '...')}
                    </div>
                    ${unreadBadge}
                </div>
            `;
            item.addEventListener('click', () => selectCustomer(c.id, c.name, c.email, true));
            conversationItems.appendChild(item);
        });
    }

    function selectCustomer(customerId, name, email, focusInput = true) {
        activeCustomerId = Number(customerId);
        activeFetchToken++;
        lastMessageId = 0;
        renderedMessageIds = new Set();
        lastRenderedDate = '';
        sessionStorage.setItem('partku_admin_active_chat', String(activeCustomerId));

        document.getElementById('activeCustomerName').textContent = name;
        document.getElementById('activeCustomerEmail').textContent = email;
        document.getElementById('activeAvatar').textContent = name ? name.charAt(0).toUpperCase() : 'C';

        chatHeader.style.setProperty('display', 'flex', 'important');
        chatInputArea.style.display = 'block';

        chatMessages.innerHTML = `
            <div class="text-center py-5 text-muted small my-auto" id="chatLoadingSpinner">
                <div class="spinner-border spinner-border-sm text-danger mb-2"></div>
                <div>Memuat riwayat pesan...</div>
            </div>
        `;

        // Highlight active item immediately
        document.querySelectorAll('.conversation-item').forEach(el => {
            el.classList.toggle('active', Number(el.dataset.id) === activeCustomerId);
        });

        pollMessages(true);
        loadConversations();
        if (focusInput && adminMessageInput) adminMessageInput.focus();
    }

    function pollMessages(isInitial = false) {
        if (!activeCustomerId) return;
        const token = activeFetchToken;
        const targetId = activeCustomerId;
        const fetchAfter = isInitial ? 0 : lastMessageId;

        fetch(`/admin/chat/messages/${targetId}?after_id=${fetchAfter}`, { headers: { 'Accept': 'application/json' } })
            .then(res => {
                if (res.status === 401 || res.status === 419) {
                    window.location.href = '{{ route('login') }}';
                    return null;
                }
                return res.json();
            })
            .then(data => {
                if (!data || data.status !== 'success') return;
                // Ignore stale response if user switched customer
                if (token !== activeFetchToken || targetId !== activeCustomerId) return;

                const spinner = document.getElementById('chatLoadingSpinner');
                if (spinner) spinner.remove();
                const emptyNote = document.getElementById('noHistoryNote');

                if (data.messages && data.messages.length > 0) {
                    if (emptyNote) emptyNote.remove();
                    let added = 0;
                    data.messages.forEach(m => {
                        if (!renderedMessageIds.has(m.id)) {
                            appendMessageBubble(m);
                            renderedMessageIds.add(m.id);
                            if (m.id > lastMessageId) lastMessageId = m.id;
                            added++;
                        }
                    });
                    if (added > 0) chatMessages.scrollTop = chatMessages.scrollHeight;
                } else if (renderedMessageIds.size === 0 && !emptyNote) {
                    chatMessages.innerHTML = `
                        <div class="text-center py-5 text-muted small my-auto" id="noHistoryNote">
                            <i class="bi bi-chat-square-text text-secondary fs-3 d-block mb-2"></i>
                            Belum ada riwayat pesan dengan pelanggan ini. Kirim salam pembuka!
                        </div>
                    `;
                }
            })
            .catch(err => console.error('Error poll admin messages:', err));
    }

    function appendMessageBubble(m) {
        if (m.date && m.date !== lastRenderedDate) {
            const divider = document.createElement('div');
            divider.className = 'chat-date-divider';
            divider.textContent = m.date;
            chatMessages.appendChild(divider);
            lastRenderedDate = m.date;
        }
        const bubbleClass = m.is_admin ? 'message-admin' : 'message-customer';
        const readMark = m.is_admin ? ` <i class="bi ${m.is_read ? 'bi-check2-all' : 'bi-check2'}"></i>` : '';
        const bubble = document.createElement('div');
        bubble.className = `message-bubble ${bubbleClass}`;
        bubble.innerHTML = `
            <div>${escapeHtml(m.message)}</div>
            <div class="message-time">${escapeHtml(m.time)}${readMark}</div>
        `;
        chatMessages.appendChild(bubble);
    }

    // Search bar real-time (server-side searching name, email, AND message content)
    chatSearchInput.addEventListener('input', function () {
        currentSearch = this.value.trim();
        clearChatSearchBtn.classList.toggle('d-none', currentSearch === '');
        clearTimeout(searchDebounce);
        searchDebounce = setTimeout(loadConversations, 220);
    });
    clearChatSearchBtn.addEventListener('click', function () {
        chatSearchInput.value = '';
        currentSearch = '';
        clearChatSearchBtn.classList.add('d-none');
        loadConversations();
    });

    // Kirim balasan admin
    adminSendForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const text = adminMessageInput.value.trim();
        if (!text || !activeCustomerId) return;

        const targetId = activeCustomerId;
        adminMessageInput.value = '';
        adminSendBtn.disabled = true;

        fetch('{{ route('admin.chat.send') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({ customer_id: targetId, message: text })
        })
        .then(res => {
            if (res.status === 401 || res.status === 419) {
                window.location.href = '{{ route('login') }}';
                return null;
            }
            return res.json();
        })
        .then(data => {
            if (data && data.status === 'success' && data.message) {
                const emptyNote = document.getElementById('noHistoryNote');
                if (emptyNote) emptyNote.remove();
                if (!renderedMessageIds.has(data.message.id)) {
                    appendMessageBubble(data.message);
                    renderedMessageIds.add(data.message.id);
                    // Only advance lastMessageId sequentially when history already loaded
                    if (lastMessageId > 0 || renderedMessageIds.size === 1) {
                        if (data.message.id > lastMessageId) lastMessageId = data.message.id;
                    }
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                }
                loadConversations();
            }
        })
        .catch(err => console.error('Error sending admin message:', err))
        .finally(() => {
            adminSendBtn.disabled = false;
            adminMessageInput.focus();
        });
    });

    loadConversations();
    setInterval(function() {
        loadConversations();
        if (activeCustomerId) pollMessages(false);
    }, 3000);
});
</script>
@endpush
