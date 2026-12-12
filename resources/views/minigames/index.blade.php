@extends('layouts.lms')

@section('title', 'Mini Games')

@push('styles')
<style>
    .mg-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        margin-bottom: 18px;
    }
    .mg-toolbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 14px;
        margin-bottom: 22px;
    }
    .btn-mg-navy {
        background-color: #0E345A;
        border-color: #0E345A;
        color: #ffffff !important;
        font-weight: 500;
    }
    .btn-mg-navy:hover {
        background-color: #092440;
        border-color: #092440;
        color: #ffffff !important;
    }
    .btn-mg-light {
        background-color: #ffffff;
        border: 1px solid #cbd5e1;
        color: #1e293b;
        font-weight: 500;
    }
    .btn-mg-light:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
        color: #0E345A;
    }
    .mg-model-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(305px, 1fr));
        gap: 20px;
    }
    .mg-model-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        transition: transform .16s ease, box-shadow .16s ease, border-color .16s ease;
    }
    .mg-model-card:hover {
        transform: translateY(-3px);
        border-color: #cbd5e1;
        box-shadow: 0 12px 26px rgba(14, 52, 90, 0.09);
    }
    .mg-art {
        height: 164px;
        padding: 14px 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-bottom: 1px solid #e2e8f0;
        position: relative;
        overflow: hidden;
    }
    .mg-art--flashcard {
        background: radial-gradient(circle at top right, #bfdbfe 0%, #eff6ff 52%, #f8fafc 100%);
    }
    .mg-art--match_up {
        background: radial-gradient(circle at top right, #fde68a 0%, #ecfdf5 55%, #f8fafc 100%);
    }
    .mg-art--unjumble {
        background: radial-gradient(circle at top right, #c7d2fe 0%, #eef2ff 55%, #f8fafc 100%);
    }
    .mg-art-svg {
        width: 100%;
        max-width: 268px;
        height: 136px;
        display: block;
    }
    .mg-model-body {
        padding: 16px;
        display: flex;
        flex-direction: column;
        flex: 1;
        gap: 10px;
    }
    .mg-model-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 10px;
    }
    .mg-model-title {
        font-size: 17px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .mg-count-pill {
        background: #f1f5f9;
        color: #0E345A;
        font-size: 12px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 999px;
        white-space: nowrap;
    }
    .mg-model-desc {
        font-size: 13px;
        color: #64748b;
        margin: 0;
        line-height: 1.45;
    }
    .mg-lang-list {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        min-height: 24px;
    }
    .mg-lang-tag {
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
        background: #eef4fb;
        color: #0E345A;
        border: 1px solid #d4e3f3;
    }
    .mg-model-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-top: auto;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
    }
</style>
@endpush

@section('content')
<div class="mg-head">
    <div>
        <h4 class="mb-1 fw-bold text-dark">Mini Games</h4>
        <p class="text-muted small mb-0">Pilih jenis game untuk melihat daftar aktivitas yang sudah dibuat dan membuat game baru.</p>
    </div>
</div>

<form method="GET" action="{{ route('minigames.index', [], false) }}" class="mg-toolbar">
    <div class="row g-2 align-items-center">
        <div class="col-md-7">
            <input type="text" name="q" value="{{ $search }}" class="form-control form-control-sm"
                   placeholder="Cari nama game atau bahasa yang sudah dibuat...">
        </div>
        <div class="col-md-3">
            <select name="order" class="form-select form-select-sm">
                <option value="name" {{ $orderBy === 'name' ? 'selected' : '' }}>Urutkan: Nama (A-Z)</option>
                <option value="count" {{ $orderBy === 'count' ? 'selected' : '' }}>Urutkan: Jumlah Set</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-mg-navy w-100">Cari</button>
            <a href="{{ route('minigames.index', [], false) }}" class="btn btn-sm btn-mg-light" title="Reset">
                <i class="bi bi-arrow-counterclockwise"></i>
            </a>
        </div>
    </div>
</form>

@if ($gameModels->isEmpty())
    <div class="text-center py-5 bg-white border rounded-3">
        <p class="text-muted mb-2">Tidak ada model game yang cocok dengan pencarian.</p>
        <a href="{{ route('minigames.index', [], false) }}" class="btn btn-sm btn-mg-light">Reset Pencarian</a>
    </div>
@else
    <div class="mg-model-grid">
        @foreach ($gameModels as $game)
            <div class="mg-model-card">
                <a href="{{ $game['open_url'] }}" class="text-decoration-none">
                    <div class="mg-art mg-art--{{ $game['theme'] }}">
                        @if ($game['key'] === 'flashcard')
                            <svg class="mg-art-svg" viewBox="0 0 268 136" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <rect x="44" y="20" width="192" height="98" rx="14" fill="#DBEAFE" stroke="#93C5FD" stroke-width="1.5" transform="rotate(-3 44 20)"/>
                                <rect x="36" y="14" width="196" height="102" rx="14" fill="#FFFFFF" stroke="#0E345A" stroke-width="2"/>
                                <rect x="52" y="28" width="64" height="20" rx="10" fill="#EFF6FF"/>
                                <text x="84" y="42" text-anchor="middle" fill="#0E345A" font-size="10.5" font-weight="700" font-family="sans-serif">FLIP CARD</text>
                                <circle cx="204" cy="38" r="11" fill="#F1F5F9"/>
                                <path d="M200 38a4.5 4.5 0 0 1 7.6-3.2M208 38a4.5 4.5 0 0 1-7.6 3.2" stroke="#0E345A" stroke-width="1.6" stroke-linecap="round"/>
                                <text x="134" y="73" text-anchor="middle" fill="#0F172A" font-size="18" font-weight="700" font-family="sans-serif">谢谢 / こんにちは</text>
                                <text x="134" y="94" text-anchor="middle" fill="#64748B" font-size="11" font-weight="500" font-family="sans-serif">Sisi Depan ↔ Sisi Belakang</text>
                            </svg>
                        @elseif ($game['key'] === 'match_up')
                            <svg class="mg-art-svg" viewBox="0 0 268 136" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <rect x="14" y="22" width="96" height="38" rx="10" fill="#FFFFFF" stroke="#0F766E" stroke-width="1.8"/>
                                <text x="62" y="45" text-anchor="middle" fill="#0F172A" font-size="13" font-weight="700" font-family="sans-serif">你好</text>

                                <rect x="158" y="22" width="96" height="38" rx="10" fill="#F0FDFA" stroke="#0F766E" stroke-width="1.8"/>
                                <text x="206" y="45" text-anchor="middle" fill="#0F766E" font-size="12.5" font-weight="700" font-family="sans-serif">Halo</text>

                                <path d="M110 41H158" stroke="#0F766E" stroke-width="2" stroke-dasharray="4 3"/>
                                <circle cx="134" cy="41" r="10" fill="#CCFBF1" stroke="#0F766E" stroke-width="1.5"/>
                                <path d="M130.5 41H137.5M135 38.5L137.5 41L135 43.5" stroke="#0F766E" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>

                                <rect x="14" y="76" width="96" height="38" rx="10" fill="#FFFFFF" stroke="#B45309" stroke-width="1.8"/>
                                <text x="62" y="99" text-anchor="middle" fill="#0F172A" font-size="13" font-weight="700" font-family="sans-serif">谢谢</text>

                                <rect x="158" y="76" width="96" height="38" rx="10" fill="#FFFBEB" stroke="#B45309" stroke-width="1.8"/>
                                <text x="206" y="99" text-anchor="middle" fill="#B45309" font-size="12" font-weight="700" font-family="sans-serif">Terima kasih</text>

                                <path d="M110 95H158" stroke="#B45309" stroke-width="2" stroke-dasharray="4 3"/>
                                <circle cx="134" cy="95" r="10" fill="#FEF3C7" stroke="#B45309" stroke-width="1.5"/>
                                <path d="M130.5 95H137.5M135 92.5L137.5 95L135 97.5" stroke="#B45309" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        @else
                            <svg class="mg-art-svg" viewBox="0 0 268 136" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <rect x="14" y="20" width="240" height="42" rx="10" fill="#FFFFFF" stroke="#C7D2FE" stroke-width="1.5" stroke-dasharray="4 3"/>
                                <rect x="22" y="27" width="48" height="28" rx="6" fill="#DCFCE7" stroke="#16A34A" stroke-width="1.5"/>
                                <text x="46" y="45" text-anchor="middle" fill="#14532D" font-size="11.5" font-weight="700" font-family="sans-serif">Saya</text>

                                <rect x="76" y="27" width="56" height="28" rx="6" fill="#DCFCE7" stroke="#16A34A" stroke-width="1.5"/>
                                <text x="104" y="45" text-anchor="middle" fill="#14532D" font-size="11.5" font-weight="700" font-family="sans-serif">belajar</text>

                                <rect x="138" y="27" width="54" height="28" rx="6" fill="#EEF2FF" stroke="#4338CA" stroke-width="1.5"/>
                                <text x="165" y="45" text-anchor="middle" fill="#3730A3" font-size="11.5" font-weight="700" font-family="sans-serif">bahasa</text>

                                <rect x="198" y="27" width="48" height="28" rx="6" fill="#F8FAFC" stroke="#94A3B8" stroke-width="1.5" stroke-dasharray="3 2"/>
                                <text x="222" y="45" text-anchor="middle" fill="#64748B" font-size="11" font-weight="600" font-family="sans-serif">4</text>

                                <rect x="44" y="80" width="60" height="32" rx="8" fill="#FFFFFF" stroke="#0E345A" stroke-width="1.8"/>
                                <text x="74" y="100" text-anchor="middle" fill="#0F172A" font-size="12" font-weight="700" font-family="sans-serif">Korea</text>

                                <rect x="114" y="80" width="76" height="32" rx="8" fill="#FFFFFF" stroke="#0E345A" stroke-width="1.8"/>
                                <text x="152" y="100" text-anchor="middle" fill="#0F172A" font-size="12" font-weight="700" font-family="sans-serif">kalimat</text>

                                <path d="M222 76V61M222 61L218.5 64.5M222 61L225.5 64.5" stroke="#4338CA" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        @endif
                    </div>
                </a>

                <div class="mg-model-body">
                    <div class="mg-model-top">
                        <h5 class="mg-model-title">{{ $game['title'] }}</h5>
                        <span class="mg-count-pill">{{ $game['count_label'] }}</span>
                    </div>

                    <p class="mg-model-desc">{{ $game['subtitle'] }}</p>

                    <div>
                        <div class="small text-muted mb-1">Bahasa yang sudah dibuat:</div>
                        <div class="mg-lang-list">
                            @forelse ($game['languages'] as $lang)
                                <span class="mg-lang-tag">{{ $lang }}</span>
                            @empty
                                <span class="text-muted small">Belum ada bahasa</span>
                            @endforelse
                        </div>
                    </div>

                    <div class="mg-model-actions">
                        <a href="{{ $game['open_url'] }}" class="btn btn-sm btn-mg-navy">
                            <i class="bi bi-folder2-open me-1"></i> Buka {{ $game['title'] }}
                        </a>
                        @if (in_array(auth()->user()->role ?? '', ['wrm', 'aa', 'pengajar'], true))
                            <a href="{{ $game['create_url'] }}" class="btn btn-sm btn-mg-light">
                                <i class="bi bi-plus-lg me-1"></i> Create
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection