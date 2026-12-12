@extends('layouts.admin')

@section('title', 'Live Support Chat')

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
        overflow-y: auto;
        border-right: 1px solid #eef0f2;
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
        max-width: 70%;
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
        font-size: 0.72rem;
        margin-top: 4px;
        opacity: 0.75;
        text-align: right;
    }
    .chat-input-area {
        padding: 14px 20px;
        background: #ffffff;
        border-top: 1px solid #eef0f2;
    }
    @media (max-width: 767.98px) {
        .chat-container {
            height: auto;
            min-height: auto;
        }
        .conversation-list {
            max-height: 230px;
            border-right: none;
            border-bottom: 1px solid #eef0f2;
        }
        .chat-box {
            height: 460px;
        }
        .message-bubble {
            max-width: 86%;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <div class="row g-0 chat-container">
        
        {{-- KOLOM KIRI: DAFTAR CUSTOMER --}}
        <div class="col-md-4 col-lg-3 conversation-list bg-white">
            <div class="p-3 border-bottom bg-light">
                <h6 class="fw-bold mb-0"><i class="bi bi-chat-text text-danger me-2"></i> Percakapan Pelanggan</h6>
                <small class="text-muted" id="conversationStatus">Memuat percakapan...</small>
            </div>
            
            <div id="conversationItems">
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
                    <div class="bg-danger text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 42px; height: 42px;" id="activeAvatar">
                        C
                    </div>
                    <div>
                        <h6 class="fw-bold mb-0 text-dark" id="activeCustomerName">Customer Name</h6>
                        <small class="text-muted" id="activeCustomerEmail">customer@email.com</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">
                        <i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Live Support
                    </span>
                </div>
            </div>

            {{-- KOTAK PESAN CHAT --}}
            <div class="chat-messages" id="chatMessages">
                <div class="text-center my-auto py-5 text-muted" id="emptyPlaceholder">
                    <i class="bi bi-chat-heart text-danger fs-1 d-block mb-3"></i>
                    <h5 class="fw-bold text-dark">Pusat Layanan Chat Pelanggan</h5>
                    <p class="small text-muted mb-0">Pilih salah satu percakapan customer di sebelah kiri untuk mulai membalas pesan.</p>
                </div>
            </div>

            {{-- FORM KIRIM PESAN ADMIN --}}
            <div class="chat-input-area" id="chatInputArea" style="display: none;">
                <form id="adminSendForm" class="d-flex gap-2">
                    @csrf
                    <input type="text" id="adminMessageInput" class="form-control" placeholder="Ketik balasan untuk pelanggan... (Tekan Enter)" autocomplete="off" required>
                    <button type="submit" class="btn btn-danger px-4 fw-bold">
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
        let pollTimer = null;

        const conversationItems = document.getElementById('conversationItems');
        const chatHeader = document.getElementById('chatHeader');
        const chatMessages = document.getElementById('chatMessages');
        const chatInputArea = document.getElementById('chatInputArea');
        const emptyPlaceholder = document.getElementById('emptyPlaceholder');
        const adminSendForm = document.getElementById('adminSendForm');
        const adminMessageInput = document.getElementById('adminMessageInput');
        const conversationStatus = document.getElementById('conversationStatus');

        // 1. Fetch Daftar Percakapan
        function loadConversations() {
            fetch('{{ route('admin.chat.conversations') }}')
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        renderConversations(data.conversations);
                    }
                })
                .catch(err => console.error('Error load conversations:', err));
        }

        function renderConversations(list) {
            conversationStatus.textContent = list.length + ' percakapan aktif';
            if (list.length === 0) {
                conversationItems.innerHTML = `
                    <div class="text-center py-5 text-muted small px-3">
                        <i class="bi bi-inbox fs-2 text-secondary d-block mb-2"></i>
                        Belum ada pelanggan yang memulai chat.
                    </div>
                `;
                return;
            }

            let html = '';
            list.forEach(c => {
                const isActive = activeCustomerId === c.id ? 'active' : '';
                const unreadBadge = c.unread > 0 ? `<span class="badge bg-danger rounded-pill">${c.unread}</span>` : '';
                const initial = c.name ? c.name.charAt(0).toUpperCase() : 'C';

                html += `
                    <div class="conversation-item ${isActive}" onclick="selectCustomer(${c.id}, '${c.name.replace(/'/g, "\\'")}', '${c.email}')">
                        <div class="d-flex justify-content-between align-items-start mb-1">
                            <div class="d-flex align-items-center gap-2">
                                <div class="bg-dark text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; font-size: 0.85rem;">
                                    ${initial}
                                </div>
                                <strong class="text-dark small">${c.name}</strong>
                            </div>
                            <small class="text-muted" style="font-size: 0.75rem;">${c.last_time}</small>
                        </div>
                        <div class="d-flex justify-content-between align-items-center ps-4 ms-2">
                            <div class="small text-muted text-truncate" style="max-width: 170px;">
                                ${c.last_message || '...'}
                            </div>
                            ${unreadBadge}
                        </div>
                    </div>
                `;
            });
            conversationItems.innerHTML = html;
        }

        // 2. Pilih Customer untuk Dibuka Chatnya
        window.selectCustomer = function(customerId, name, email) {
            activeCustomerId = customerId;
            lastMessageId = 0;

            document.getElementById('activeCustomerName').textContent = name;
            document.getElementById('activeCustomerEmail').textContent = email;
            document.getElementById('activeAvatar').textContent = name.charAt(0).toUpperCase();

            chatHeader.style.setProperty('display', 'flex', 'important');
            chatInputArea.style.display = 'block';
            emptyPlaceholder.style.display = 'none';

            chatMessages.innerHTML = `
                <div class="text-center py-5 text-muted small">
                    <div class="spinner-border spinner-border-sm text-danger mb-2"></div>
                    <div>Memuat pesan...</div>
                </div>
            `;

            loadConversations();
            pollMessages();
            adminMessageInput.focus();
        };

        // 3. Polling Pesan Customer (setiap 3 detik)
        function pollMessages() {
            if (!activeCustomerId) return;

            fetch(`/admin/chat/messages/${activeCustomerId}?after_id=${lastMessageId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && data.messages.length > 0) {
                        if (lastMessageId === 0) {
                            chatMessages.innerHTML = '';
                        }
                        data.messages.forEach(m => {
                            appendMessageBubble(m);
                            if (m.id > lastMessageId) {
                                lastMessageId = m.id;
                            }
                        });
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    } else if (lastMessageId === 0 && data.messages.length === 0) {
                        chatMessages.innerHTML = `
                            <div class="text-center py-5 text-muted small my-auto">
                                <i class="bi bi-chat-square-text text-secondary fs-3 d-block mb-2"></i>
                                Belum ada riwayat pesan dengan pelanggan ini. Kirim salam pembuka!
                            </div>
                        `;
                    }
                })
                .catch(err => console.error('Error poll admin messages:', err));
        }

        function appendMessageBubble(m) {
            const bubbleClass = m.is_admin ? 'message-admin' : 'message-customer';
            const bubble = document.createElement('div');
            bubble.className = `message-bubble ${bubbleClass}`;
            bubble.innerHTML = `
                <div>${escapeHtml(m.message)}</div>
                <div class="message-time">${m.time}</div>
            `;
            chatMessages.appendChild(bubble);
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // 4. Kirim Balasan Admin
        adminSendForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const text = adminMessageInput.value.trim();
            if (!text || !activeCustomerId) return;

            adminMessageInput.value = '';

            fetch('{{ route('admin.chat.send') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    customer_id: activeCustomerId,
                    message: text
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    if (lastMessageId === 0) {
                        chatMessages.innerHTML = '';
                    }
                    appendMessageBubble(data.message);
                    if (data.message.id > lastMessageId) {
                        lastMessageId = data.message.id;
                    }
                    chatMessages.scrollTop = chatMessages.scrollHeight;
                    loadConversations();
                }
            })
            .catch(err => console.error('Error sending admin message:', err));
        });

        // Inisialisasi awal dan set interval polling
        loadConversations();
        setInterval(function() {
            loadConversations();
            if (activeCustomerId) {
                pollMessages();
            }
        }, 3000); // Polling setiap 3 detik
    });
</script>
@endpush
