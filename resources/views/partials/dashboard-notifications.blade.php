@php
    use Illuminate\Support\Carbon;

    $notifItems = collect($dashboardNotifications ?? []);
    $unreadCount = $notifItems->where('is_unread', true)->count();
    $isStaffOrAdmin = in_array(strtolower((string) (auth()->user()->role ?? '')), ['wrm', 'aa', 'admin', 'superadmin'], true);

    $roleLower = strtolower((string) (auth()->user()->role ?? ''));
    $dashboardAnchorUrl = match ($roleLower) {
        'wrm' => url('/wrm/dashboard') . '#dashboardNotifCard',
        'pengajar' => url('/pengajar/dashboard') . '#dashboardNotifCard',
        default => url('/dashboard') . '#dashboardNotifCard',
    };
@endphp

{{-- Tombol Akses Cepat Notifikasi (bisa diletakkan di topbar/header atau otomatis tampil di atas card) --}}
<div class="d-flex justify-content-end mb-3" id="dashboardNotifTriggerWrap">
    <a
        href="{{ $dashboardAnchorUrl }}"
        id="dashboardNotifToggleBtn"
        class="btn btn-white bg-white border rounded-3 px-3 py-2 small fw-semibold text-dark shadow-sm d-inline-flex align-items-center gap-2 text-decoration-none"
    >
        <i class="bi bi-bell text-primary"></i>
        <span>Notifikasi</span>
        @if ($unreadCount > 0)
            <span class="badge rounded-pill bg-danger" id="notifTopbarBadge">{{ $unreadCount }}</span>
        @endif
    </a>
</div>

<div class="card border rounded-4 shadow-sm bg-white mb-4" id="dashboardNotifCard">
    <div class="card-body p-4">
        <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
            <div class="d-flex align-items-center gap-2">
                <span class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary-subtle text-primary" style="width: 36px; height: 36px;">
                    <i class="bi bi-bell"></i>
                </span>
                <div>
                    <h5 class="fw-bold text-dark fs-6 mb-0">
                        Notifikasi
                        @if ($unreadCount > 0)
                            <span class="badge rounded-pill bg-danger ms-1" id="notifUnreadBadge">{{ $unreadCount }} baru</span>
                        @endif
                    </h5>
                    <p class="text-muted small mb-0">
                        @if ($isStaffOrAdmin)
                            Pendaftaran akun baru di website &amp; chat masuk dari Pengajar / Murid
                        @else
                            Jawaban / balasan chat dari Admin atau Staff
                        @endif
                    </p>
                </div>
            </div>

            @if ($unreadCount > 0)
                <form action="{{ route('notifications.read-all', [], false) }}" method="POST" class="notif-read-all-form">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-3">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        <div class="d-flex flex-column gap-2" id="dashboardNotifList">
            @forelse ($notifItems as $n)
                @php
                    $iconClass = match ($n->type) {
                        'new_registration' => 'bi-person-plus text-success bg-success-subtle',
                        'chat_from_user' => 'bi-chat-dots text-primary bg-primary-subtle',
                        default => 'bi-reply text-info bg-info-subtle',
                    };
                    $parts = explode(' ', $iconClass);
                @endphp
                <div
                    class="d-flex align-items-start justify-content-between gap-3 p-3 rounded-3 border {{ $n->is_unread ? 'bg-light border-primary-subtle' : 'bg-white' }}"
                    data-notif-id="{{ $n->id }}"
                >
                    <div class="d-flex align-items-start gap-3 min-w-0">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0 {{ $parts[1] ?? 'text-primary' }} {{ $parts[2] ?? 'bg-primary-subtle' }}" style="width: 34px; height: 34px;">
                            <i class="bi {{ $parts[0] ?? 'bi-bell' }}"></i>
                        </span>
                        <div class="min-w-0">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="small fw-bold text-dark">{{ $n->title }}</span>
                                @if ($n->is_unread)
                                    <span class="badge bg-primary rounded-pill" style="font-size: 0.65rem;">Baru</span>
                                @endif
                            </div>
                            <div class="text-muted small mt-1">{{ $n->body }}</div>
                            @if (!empty($n->target_url))
                                <a href="{{ $n->target_url }}" class="small fw-semibold text-primary text-decoration-none d-inline-block mt-1">
                                    Lihat detail &rarr;
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="text-end flex-shrink-0">
                        <div class="text-muted" style="font-size: 0.72rem;">
                            {{ Carbon::parse($n->created_at)->timezone('Asia/Jakarta')->diffForHumans() }}
                        </div>
                        @if ($n->is_unread)
                            <form action="{{ route('notifications.read', ['notificationId' => $n->id], false) }}" method="POST" class="notif-read-one-form mt-1">
                                @csrf
                                <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.72rem;">
                                    Tandai dibaca
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="text-center text-muted small py-4">
                    Belum ada notifikasi saat ini.
                </div>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
    @vite('resources/js/dashboard-notifications.js')
@endpush
