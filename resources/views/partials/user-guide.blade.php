@auth
@php
    $guideFeatures = [
        'dashboard' => ['key' => 'home', 'label' => 'Home'],
        'notes.page' => ['key' => 'notes', 'label' => 'My Notes'],
        'notes.category' => ['key' => 'notes', 'label' => 'My Notes'],
        'notes.edit' => ['key' => 'notes', 'label' => 'My Notes'],
        'notes.upload' => ['key' => 'upload', 'label' => 'Upload Notes'],
        'readings.index' => ['key' => 'readings', 'label' => 'Notes Read'],
        'study-list.page' => ['key' => 'study-list', 'label' => 'Study List'],
        'policies.page' => ['key' => 'policies', 'label' => 'Panduan & Kebijakan'],
    ];
    $guideRoute = request()->route() ? request()->route()->getName() : null;
    $guideFeature = $guideFeatures[$guideRoute] ?? ['key' => 'app', 'label' => 'TuNotes'];
@endphp

<div class="guide-backdrop" id="guideModal" hidden>
    <div class="guide-modal" role="dialog" aria-modal="true" aria-labelledby="guideModalTitle">
        <div class="guide-modal__head">
            <div>
                <p class="guide-modal__eyebrow" id="guideModalEyebrow">Panduan &amp; Kebijakan</p>
                <h2 id="guideModalTitle">Panduan &amp; Kebijakan TuNotes</h2>
            </div>
            <button type="button" class="guide-modal__close" id="guideClose" aria-label="Tutup">&#10005;</button>
        </div>
        <div class="guide-modal__body" id="guideModalBody"></div>
    </div>
</div>

<link rel="stylesheet" href="{{ asset('css/user-guide.css') }}">
<script>
    window.TUNOTES_GUIDE = {
        policiesUrl: @json(url('/api/panduan-kebijakan')),
        readUrl: @json(url('/api/panduan-baca')),
        unreadUrl: @json(url('/api/panduan-belum-dibaca')),
        forUserUrl: @json(url('/api/panduan-pengguna')),
        introSeenUrl: @json(url('/api/panduan-intro-dilihat')),
        userId: @json(auth()->id()),
        csrf: @json(csrf_token()),
        feature: @json($guideFeature['key']),
        featureLabel: @json($guideFeature['label']),
    };
</script>
<script src="{{ asset('js/user-guide.js') }}"></script>
@endauth
