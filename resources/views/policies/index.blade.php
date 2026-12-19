<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/png" href="{{ asset('images/Logo-Tunotes.png') }}">
    <title>TuNotes - Panduan &amp; Kebijakan</title>
    <link rel="stylesheet" href="{{ asset('css/user-policies.css') }}">
    <link rel="stylesheet" href="{{ asset('css/sidebar.css') }}">
    <script src="https://unpkg.com/akar-icons-fonts"></script>
    <link rel='stylesheet' href='https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css'>
</head>
<body class="page-policies">
<div class="app-container">
    @include('partials.sidebar')

    <main class="main-content">
        <header class="content-header">
            <div>
                <h1 class="page-title">Panduan &amp; Kebijakan</h1>
                <p class="page-subtitle">Dokumen resmi TuNotes yang dikelola Admin.</p>
            </div>
            <div class="header__right">
                <button type="button" class="btn-guide-msg" aria-label="Pesan" title="Pesan" data-guide-trigger><i class="ai-envelope"></i><span class="badge" data-message-badge hidden></span></button>
                <img src="{{ Auth::user()->avatar_url ? asset(Auth::user()->avatar_url) : asset('images/user1.png') }}" alt="" class="avatar">
                <span>{{ Auth::user()->name }}</span>
            </div>
        </header>

        @if ($policies->isEmpty())
            <p class="empty-state">Belum ada panduan atau kebijakan aktif saat ini.</p>
        @else
            <div class="policy-grid" id="policyGrid">
                @foreach ($policies as $policy)
                    <article class="policy-card">
                        <div class="card-top">
                            <span class="category">{{ $policy->category }}</span>
                            <span class="version">{{ $policy->version }}</span>
                        </div>
                        <h3>{{ $policy->title }}</h3>
                        <p class="description">{{ $policy->description ?: 'Tidak ada deskripsi.' }}</p>
                        <div class="card-meta">
                            <span>Diperbarui {{ $policy->updated_at?->format('d M Y') }}</span>
                            <span>{{ number_format($policy->reads_count, 0, ',', '.') }} pembaca</span>
                        </div>
                        <button type="button" class="btn-read"
                                data-title="{{ $policy->title }}"
                                data-category="{{ $policy->category }}"
                                data-version="{{ $policy->version }}"
                                data-description="{{ $policy->description }}"
                                data-content="{{ $policy->content }}"
                                data-id="{{ $policy->id }}">Baca Selengkapnya</button>
                    </article>
                @endforeach
            </div>
        @endif
    </main>
</div>

<div class="policy-backdrop" id="policyModal" hidden>
    <div class="policy-modal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal-head">
            <div>
                <p class="modal-meta" id="modalMeta"></p>
                <h2 id="modalTitle"></h2>
            </div>
            <button type="button" class="modal-close" id="modalClose" aria-label="Tutup">✕</button>
        </div>
        <p class="modal-desc" id="modalDescription"></p>
        <pre class="modal-content" id="modalContent"></pre>
    </div>
</div>

<script>
    window.POLICY_READ_URL = @json(url('/api/panduan-baca'));
</script>
<script src="{{ asset('js/user-policies.js') }}"></script>
@include('partials.user-guide')
</body>
</html>
