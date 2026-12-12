@extends('layouts.app')

@section('title', 'Kontak Resmi')
@section('meta_description', 'Hubungi tim PartKu Indonesia melalui WhatsApp, Email resmi halo@partku.id, atau kunjungi bengkel fisik kami di Pekalongan.')

@section('content')
<div class="container py-5">
    <div class="glass-dark rounded-4 p-4 p-md-5 mb-5 text-white">
        <span class="m3-chip m3-chip-dark mb-3"><i class="bi bi-telephone-fill me-1"></i> KONTAK RESMI</span>
        <h1 class="display-5 fw-black mb-2 split-reveal">Hubungi Tim PartKu</h1>
        <p class="text-white text-opacity-75 mb-0" style="max-width: 560px;">
            Punya pertanyaan tentang part number, klaim garansi, atau kerja sama bengkel? Tim kami siap merespons cepat di jam operasional.
        </p>
    </div>

    <div class="row g-4 mb-5" data-motion-stagger>
        <div class="col-md-4" data-motion-item>
            <div class="glass-panel rounded-4 h-100 text-center p-4 tactile-card">
                <div class="m3-icon-badge mx-auto mb-3 bg-success bg-opacity-10 text-success" style="width: 60px; height: 60px; border-radius: 18px; font-size: 1.8rem;">
                    <i class="bi bi-whatsapp"></i>
                </div>
                <h4 class="fw-black">WhatsApp</h4>
                <p class="text-muted small mb-4">Chat langsung dengan CS &amp; mekanik, respons cepat di jam kerja.</p>
                <a href="https://wa.me/6282129626596" target="_blank" rel="noopener" class="btn btn-success rounded-pill px-4 fw-bold">
                    <i class="bi bi-whatsapp me-1"></i> 0821-2962-6596
                </a>
            </div>
        </div>

        <div class="col-md-4" data-motion-item>
            <div class="glass-panel rounded-4 h-100 text-center p-4 tactile-card">
                <div class="m3-icon-badge mx-auto mb-3" style="width: 60px; height: 60px; border-radius: 18px; font-size: 1.8rem;">
                    <i class="bi bi-envelope-fill"></i>
                </div>
                <h4 class="fw-black">Email Resmi</h4>
                <p class="text-muted small mb-4">Untuk pertanyaan resmi, faktur pajak, dan kerja sama kemitraan.</p>
                <a href="mailto:halo@partku.id" class="btn btn-danger rounded-pill px-4 fw-bold">
                    <i class="bi bi-envelope me-1"></i> halo@partku.id
                </a>
            </div>
        </div>

        <div class="col-md-4" data-motion-item>
            <div class="glass-panel rounded-4 h-100 text-center p-4 tactile-card">
                <div class="m3-icon-badge mx-auto mb-3 bg-primary bg-opacity-10 text-primary" style="width: 60px; height: 60px; border-radius: 18px; font-size: 1.8rem;">
                    <i class="bi bi-instagram"></i>
                </div>
                <h4 class="fw-black">Instagram</h4>
                <p class="text-muted small mb-4">Ikuti update stok, promo part, dan tips perawatan motor Honda.</p>
                <a href="https://instagram.com/partku.id" target="_blank" rel="noopener" class="btn btn-dark rounded-pill px-4 fw-bold">
                    <i class="bi bi-instagram me-1"></i> @partku.id
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="glass-panel rounded-4 p-4 p-md-5">
                <h4 class="fw-black mb-3"><i class="bi bi-clock-fill text-danger me-2"></i>Jam Operasional</h4>
                <div class="table-responsive">
                    <table class="table table-borderless mb-0">
                        <tr class="border-bottom">
                            <td class="py-3"><i class="bi bi-calendar-check text-danger me-2"></i>Senin – Jumat</td>
                            <td class="py-3 text-end fw-bold font-mono-tech">08.00 – 20.00 WIB</td>
                        </tr>
                        <tr class="border-bottom">
                            <td class="py-3"><i class="bi bi-calendar-check text-danger me-2"></i>Sabtu</td>
                            <td class="py-3 text-end fw-bold font-mono-tech">09.00 – 17.00 WIB</td>
                        </tr>
                        <tr>
                            <td class="py-3"><i class="bi bi-calendar-x text-muted me-2"></i>Minggu &amp; Hari Libur</td>
                            <td class="py-3 text-end text-muted">Tutup (chat tetap dibalas bertahap)</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
