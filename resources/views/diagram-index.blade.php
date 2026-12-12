@extends('layouts.app')

@section('title', 'Diagram Part')

@section('content')
<div class="container py-5">
    <div class="text-center mb-5">
        <span class="m3-chip mb-2"><i class="bi bi-diagram-3-fill me-1"></i> INTERACTIVE SCHEMATIC</span>
        <h1 class="display-5 fw-black split-reveal">Katalog Diagram Part</h1>
        <p class="text-muted mx-auto" style="max-width: 560px;">Pilih model motor Honda kamu untuk melihat diagram skema komponen &amp; memesan part berdasarkan kode resmi.</p>
    </div>

    <div class="row g-4 justify-content-center" data-motion-stagger>
        @foreach($motors as $m)
        <div class="col-12 col-sm-6 col-md-4 col-lg-3" data-motion-item>
            <a href="{{ route('diagram.show', [$m, 'CVT']) }}" class="glass-panel rounded-4 d-block p-4 text-center text-decoration-none text-dark tactile-card h-100">
                <div class="m3-icon-badge mx-auto mb-3" style="width: 68px; height: 68px; border-radius: 20px; font-size: 2rem;">
                    <i class="bi bi-scooter"></i>
                </div>
                <h5 class="fw-black mb-1">Honda {{ $m }}</h5>
                <span class="small text-muted font-mono-tech">LIHAT SKEMA <i class="bi bi-arrow-right"></i></span>
            </a>
        </div>
        @endforeach
    </div>
</div>
@endsection
