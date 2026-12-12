<style>
    /* Floating Chat Button (placed directly above WhatsApp button) */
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
    .chat-floating-btn:hover {
        transform: scale(1.08);
        color: white;
    }
    
    /* Chat Popup Box */
    .chat-popup-box {
        position: fixed;
        bottom: 30px;
        right: 100px;
        width: 380px;
        max-width: calc(100vw - 120px);
        height: 520px;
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
    
    /* Bubble Messages */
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
        font-size: 0.7rem;
        opacity: 0.75;
        margin-top: 4px;
        text-align: right;
    }
    .chat-popup-footer {
        padding: 12px 14px;
        background: white;
        border-top: 1px solid #eef0f2;
    }
</style>

{{-- Tombol Mengambang (Floating Action Button) --}}
<button type="button" class="chat-floating-btn" id="customerChatToggle" title="Live Chat Konsultasi PartKu">
    <i class="bi bi-chat-dots-fill fs-4" id="chatBtnIcon"></i>
</button>

{{-- Kotak Popup Obrolan --}}
<div class="chat-popup-box" id="customerChatBox">
    {{-- Header --}}
    <div class="chat-popup-header">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-headset fs-4"></i>
            <div>
                <div class="fw-bold" style="font-size: 0.95rem; line-height: 1.2;">Live Chat & Konsultasi</div>
                <small class="opacity-75" style="font-size: 0.75rem;">Tim Admin PartKu siap membantu</small>
            </div>
        </div>
        <button type="button" class="btn btn-sm text-white p-0 border-0 fs-5" id="customerChatClose">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    {{-- Body Pesan --}}
    <div class="chat-popup-body" id="customerChatMessages">
        @auth
            @if(Auth::user()->role === 'admin')
                <div class="alert alert-warning p-3 small my-auto text-center border-0">
                    <i class="bi bi-shield-lock-fill fs-2 text-warning d-block mb-2"></i>
                    <h6 class="fw-bold mb-1">Mode Admin Aktif</h6>
                    <p class="text-muted small mb-3">Anda saat ini masuk sebagai <strong>Admin PartKu</strong>. Untuk melihat dan membalas pertanyaan dari seluruh pelanggan, silakan buka Meja Chat Admin.</p>
                    <a href="{{ route('admin.chat.index') }}" class="btn btn-danger btn-sm w-100 fw-bold py-2">
                        <i class="bi bi-chat-left-text-fill me-1"></i> Buka Meja Chat Admin
                    </a>
                </div>
            @else
                {{-- Salam Pembuka Otomatis Customer --}}
                <div class="customer-bubble bubble-admin">
                    <div>Halo <strong>{{ auth()->user()->name }}</strong>! 👋 Selamat datang di layanan Live Chat & Konsultasi PartKu. Ada part atau keluhan motor yang ingin ditanyakan?</div>
                    <div class="bubble-time text-muted">Admin</div>
                </div>
            @endif
        @else
            <div class="my-auto text-center p-3">
                <i class="bi bi-person-lock text-danger fs-1 mb-2 d-block"></i>
                <h6 class="fw-bold">Login Diperlukan</h6>
                <p class="small text-muted mb-3">Silakan masuk ke akun Anda terlebih dahulu untuk konsultasi dan tanya stok langsung dengan Admin PartKu.</p>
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

    {{-- Footer Input (Hanya untuk Customer yang sudah Login) --}}
    @auth
        @if(Auth::user()->role === 'customer')
            <div class="chat-popup-footer">
                <form id="customerSendForm" class="d-flex gap-2">
                    @csrf
                    <input type="text" id="customerChatInput" class="form-control form-control-sm" placeholder="Ketik keluhan / tanya sparepart..." autocomplete="off" required>
                    <button type="submit" class="btn btn-danger btn-sm px-3 fw-bold">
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

        let isChatOpen = false;
        let lastCustomerMsgId = 0;
        let customerPollTimer = null;
        const isAuthCustomer = {{ (Auth::check() && Auth::user()->role === 'customer') ? 'true' : 'false' }};

        // Fungsi Global untuk membuka widget dari tombol Konsultasi di halaman manapun
        window.openCustomerChat = function() {
            isChatOpen = true;
            chatBox.style.display = 'flex';
            if (isAuthCustomer) {
                fetchCustomerMessages();
                if (!customerPollTimer) {
                    customerPollTimer = setInterval(fetchCustomerMessages, 3000);
                }
                if (chatInput) chatInput.focus();
            }
        };

        window.closeCustomerChat = function() {
            isChatOpen = false;
            chatBox.style.display = 'none';
            if (customerPollTimer) {
                clearInterval(customerPollTimer);
                customerPollTimer = null;
            }
        };

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function() {
                if (isChatOpen) {
                    window.closeCustomerChat();
                } else {
                    window.openCustomerChat();
                }
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                window.closeCustomerChat();
            });
        }

        // Polling Ambil Pesan Customer
        function fetchCustomerMessages() {
            if (!isAuthCustomer) return;

            fetch(`/chat/messages?after_id=${lastCustomerMsgId}`)
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success' && data.messages.length > 0) {
                        data.messages.forEach(m => {
                            appendCustomerBubble(m);
                            if (m.id > lastCustomerMsgId) {
                                lastCustomerMsgId = m.id;
                            }
                        });
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }
                })
                .catch(err => console.error('Error fetching chat messages:', err));
        }

        function appendCustomerBubble(m) {
            const bubble = document.createElement('div');
            bubble.className = `customer-bubble ${m.is_me ? 'bubble-user' : 'bubble-admin'}`;
            bubble.innerHTML = `
                <div>${escapeHtml(m.message)}</div>
                <div class="bubble-time">${m.time}</div>
            `;
            chatMessages.appendChild(bubble);
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        // Kirim Pesan Customer
        if (sendForm) {
            sendForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const text = chatInput.value.trim();
                if (!text) return;

                chatInput.value = '';

                fetch('{{ route('chat.send') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ message: text })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.status === 'success') {
                        appendCustomerBubble(data.message);
                        if (data.message.id > lastCustomerMsgId) {
                            lastCustomerMsgId = data.message.id;
                        }
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }
                })
                .catch(err => console.error('Error sending message:', err));
            });
        }
    });
</script>
