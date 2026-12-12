@extends('layouts.app')

@section('title', 'Konsultasi Gratis dengan Admin')

@push('styles')
<style>
    body { background-color: #f8f9fa; }
    .chat-container { 
        background: #fff; 
        border-radius: 12px; 
        box-shadow: 0 4px 16px rgba(0,0,0,0.06); 
        overflow: hidden; 
        height: 600px; 
        display: flex; 
        flex-direction: column; 
        border: 1px solid #e9ecef;
    }
    .chat-header { 
        background: #cc0000; 
        color: white; 
        padding: 16px 20px; 
    }
    .chat-body { 
        flex-grow: 1; 
        padding: 20px; 
        overflow-y: auto; 
        background: #fdfdfd; 
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .chat-bubble { 
        max-width: 82%; 
        padding: 12px 16px; 
        border-radius: 12px; 
        font-size: 0.92rem; 
        line-height: 1.45;
        white-space: pre-line;
    }
    .chat-user { 
        background: #cc0000; 
        color: white; 
        align-self: flex-end; 
        border-bottom-right-radius: 2px; 
        box-shadow: 0 2px 6px rgba(204, 0, 0, 0.2);
    }
    .chat-admin { 
        background: #ffffff; 
        border: 1px solid #e5e7eb; 
        color: #1f2937; 
        align-self: flex-start; 
        border-bottom-left-radius: 2px; 
        box-shadow: 0 2px 5px rgba(0,0,0,0.04);
    }
    .form-card { 
        background: #fff; 
        border-radius: 12px; 
        padding: 25px; 
        box-shadow: 0 4px 16px rgba(0,0,0,0.06); 
        border: 1px solid #e9ecef;
    }
</style>
@endpush

@section('content')
<div class="container py-4">
    {{-- Header Banner --}}
    <div class="mb-4">
        <h3 class="fw-bold mb-1"><i class="bi bi-chat-dots-fill text-danger me-2"></i>Konsultasi & Live Chat Admin</h3>
        <p class="text-muted">Tanyakan rekomendasi sparepart original Honda atau konsultasikan keluhan motor matic Anda langsung ke tim mekanik & admin PartKu.</p>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="row g-4">
        {{-- Kolom Kiri: Form Diagnosa --}}
        <div class="col-lg-4">
            <div class="form-card">
                <h5 class="fw-bold mb-3"><i class="bi bi-clipboard2-pulse-fill text-danger me-2"></i>Form Diagnosa Motor</h5>
                
                @guest
                    <div class="alert alert-warning small mb-3">
                        <i class="bi bi-info-circle-fill me-1"></i> Silakan <a href="{{ route('login') }}" class="fw-bold text-danger text-decoration-none">Login</a> terlebih dahulu agar pesan Anda langsung terhubung ke Admin.
                    </div>
                @endguest

                <form action="{{ route('konsultasi.send') }}" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Model Motor Honda</label>
                        <select name="motor" class="form-select" required>
                            <option value="">-- Pilih Tipe Motor --</option>
                            <option value="Beat Fi / eSP / Street">Honda Beat</option>
                            <option value="Vario 125 / 150 / 160">Honda Vario</option>
                            <option value="Scoopy eSP / Prestige">Honda Scoopy</option>
                            <option value="PCX 150 / 160">Honda PCX</option>
                            <option value="ADV 150 / 160">Honda ADV</option>
                            <option value="Genio 110">Honda Genio</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Tahun Perakitan</label>
                        <input type="number" name="tahun" min="2010" max="2026" class="form-control" placeholder="Contoh: 2021" value="2021" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Gejala / Keluhan Motor</label>
                        <textarea name="complaint" rows="4" class="form-control" placeholder="Contoh: Tarikan awal CVT gredek atau getar saat rpm rendah..." required></textarea>
                    </div>
                    
                    @auth
                        <button type="submit" class="btn btn-danger w-100 fw-bold py-2 shadow-sm">
                            <i class="bi bi-send-fill me-1"></i> Kirim ke Admin
                        </button>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-danger w-100 fw-bold py-2 shadow-sm">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Login untuk Konsultasi
                        </a>
                    @endauth
                </form>

                <hr class="my-4">
                <div class="small text-muted">
                    <div class="fw-bold mb-1"><i class="bi bi-whatsapp text-success me-1"></i> Alternatif Chat WhatsApp:</div>
                    Butuh respon instan saat offline? Anda juga dapat menghubungi admin via WhatsApp: <a href="{{ route('whatsapp') }}" class="text-success fw-bold text-decoration-none">0812-3456-7890</a>.
                </div>
            </div>
        </div>
        
        {{-- Kolom Kanan: Meja Chat Live dengan Admin --}}
        <div class="col-lg-8">
            <div class="chat-container">
                <div class="chat-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-headset fs-4"></i>
                        <div>
                            <div class="fw-bold" style="font-size: 1rem; line-height: 1.2;">Live Chat dengan Admin PartKu</div>
                            <small class="opacity-75" style="font-size: 0.75rem;">Status: <span class="badge bg-success" style="font-size: 0.65rem;">Online</span></small>
                        </div>
                    </div>
                    @auth
                        <span class="badge bg-light text-dark small">
                            <i class="bi bi-person-circle"></i> {{ Auth::user()->name }}
                        </span>
                    @endauth
                </div>

                <div class="chat-body" id="pageChatBody">
                    @auth
                        @if($messages->isEmpty())
                            <div class="text-center text-muted my-auto py-5">
                                <i class="bi bi-chat-dots text-danger" style="font-size: 3.5rem; opacity: 0.4;"></i>
                                <h6 class="fw-bold mt-3">Belum Ada Percakapan</h6>
                                <p class="small text-muted">Kirimkan formulir diagnosa di samping atau ketik pesan langsung di bawah untuk memulai obrolan dengan Admin PartKu.</p>
                            </div>
                        @else
                            @foreach($messages as $msg)
                                @php $isMe = ($msg->sender_id === Auth::id()); @endphp
                                <div class="chat-bubble {{ $isMe ? 'chat-user' : 'chat-admin' }}">
                                    <small class="d-block {{ $isMe ? 'opacity-75 text-white' : 'text-muted' }} mb-1" style="font-size: 0.72rem;">
                                        {{ $isMe ? 'Saya' : 'Admin PartKu' }} • {{ $msg->created_at->format('H:i') }}
                                    </small>
                                    {{ $msg->message }}
                                </div>
                            @endforeach
                        @endif
                    @else
                        <div class="text-center my-auto py-5">
                            <i class="bi bi-person-lock text-danger" style="font-size: 3.5rem;"></i>
                            <h5 class="fw-bold mt-3">Login Diperlukan untuk Live Chat</h5>
                            <p class="text-muted small mb-4" style="max-width: 400px; margin: 0 auto;">
                                Silakan masuk ke akun pelanggan Anda agar percakapan dan rekomendasi sparepart dari Admin tersimpan secara aman di akun Anda.
                            </p>
                            <div class="d-flex gap-2 justify-content-center">
                                <a href="{{ route('login') }}" class="btn btn-danger fw-bold px-4">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                                </a>
                                <a href="{{ route('register') }}" class="btn btn-outline-secondary fw-bold px-4">
                                    Daftar Akun
                                </a>
                            </div>
                        </div>
                    @endauth
                </div>

                {{-- Kotak Ketik Balasan Cepat --}}
                @auth
                    <div class="p-3 bg-white border-top">
                        <form id="pageChatSendForm" class="d-flex gap-2">
                            @csrf
                            <input type="text" id="pageChatInput" class="form-control" placeholder="Ketik pesan atau pertanyaan untuk Admin..." autocomplete="off" required>
                            <button type="submit" class="btn btn-danger px-4 fw-bold">
                                <i class="bi bi-send-fill me-1"></i> Kirim
                            </button>
                        </form>
                    </div>
                @endauth
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const chatBody = document.getElementById("pageChatBody");
        const sendForm = document.getElementById("pageChatSendForm");
        const chatInput = document.getElementById("pageChatInput");
        
        let lastMsgId = {{ ($messages->isNotEmpty() ? $messages->last()->id : 0) }};
        const isAuth = {{ Auth::check() ? 'true' : 'false' }};

        // Scroll ke bawah saat pertama buka
        if (chatBody) {
            chatBody.scrollTop = chatBody.scrollHeight;
        }

        // Polling pesan baru setiap 3 detik
        if (isAuth) {
            setInterval(function() {
                fetch(`/chat/messages?after_id=${lastMsgId}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success' && data.messages.length > 0) {
                            data.messages.forEach(m => {
                                const bubble = document.createElement('div');
                                bubble.className = `chat-bubble ${m.is_me ? 'chat-user' : 'chat-admin'}`;
                                bubble.innerHTML = `
                                    <small class="d-block ${m.is_me ? 'opacity-75 text-white' : 'text-muted'} mb-1" style="font-size: 0.72rem;">
                                        ${m.is_me ? 'Saya' : 'Admin PartKu'} • ${m.time}
                                    </small>
                                    ${escapeHtml(m.message)}
                                `;
                                chatBody.appendChild(bubble);
                                if (m.id > lastMsgId) lastMsgId = m.id;
                            });
                            chatBody.scrollTop = chatBody.scrollHeight;
                        }
                    })
                    .catch(err => console.error('Error polling chat:', err));
            }, 3000);
        }

        // Kirim pesan cepat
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
                        const m = data.message;
                        const bubble = document.createElement('div');
                        bubble.className = 'chat-bubble chat-user';
                        bubble.innerHTML = `
                            <small class="d-block opacity-75 text-white mb-1" style="font-size: 0.72rem;">
                                Saya • ${m.time}
                            </small>
                            ${escapeHtml(m.message)}
                        `;
                        chatBody.appendChild(bubble);
                        if (m.id > lastMsgId) lastMsgId = m.id;
                        chatBody.scrollTop = chatBody.scrollHeight;
                    }
                })
                .catch(err => console.error('Error sending message:', err));
            });
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
    });
</script>
@endpush
@endsection
