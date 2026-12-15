@php
    $guestChatAdmin = $guestChatAdmin ?? false;
@endphp

<link rel="stylesheet" href="{{ asset('css/guest-support-chat.css') }}">

<div id="guestSupportChat" data-admin="{{ $guestChatAdmin ? '1' : '0' }}"
    data-base="{{ route('guest-chat.state', [], false) }}" data-csrf="{{ csrf_token() }}"
    data-key="{{ config('broadcasting.connections.pusher.key') }}"
    data-cluster="{{ config('broadcasting.connections.pusher.options.cluster') }}">

    <section id="gcPanel" class="{{ $guestChatAdmin ? 'gc-admin-panel' : 'gc-popup' }}"
        @unless ($guestChatAdmin) hidden @endunless>

        <div class="gc-header">
            <i class="bi bi-headset fs-3"></i>

            <div class="flex-grow-1">
                <strong>
                    {{ $guestChatAdmin ? 'Chat Aktivasi Akun' : 'Live Chat Bantuan' }}
                </strong>

                <small id="gcConnection" class="d-block">
                    Menghubungkan...
                </small>
            </div>

            @unless ($guestChatAdmin)
                <button type="button" id="gcClose">
                    <i class="bi bi-x-lg"></i>
                </button>
            @endunless
        </div>

        @if ($guestChatAdmin)
            <div class="p-3 border-bottom">
                <select id="gcConversation" class="form-select">
                    <option value="">Pilih percakapan</option>
                </select>
            </div>
        @endif

        <div id="gcMessages" class="gc-messages">
            <div class="text-center text-muted">
                <i class="bi bi-chat-dots fs-2"></i>

                <p class="small mt-2">
                    {{ $guestChatAdmin ? 'Pilih percakapan pengunjung.' : 'Halo! Butuh bantuan aktivasi akun?' }}
                </p>
            </div>
        </div>

        <div id="gcError" class="alert alert-danger m-2 small" hidden>
        </div>

        <form id="gcForm" class="gc-form">

            @unless ($guestChatAdmin)
                <div id="gcIdentity">
                    <input type="text" id="gcName" class="form-control form-control-sm mb-2"
                        placeholder="Nama lengkap" maxlength="100" required>

                    <input type="email" id="gcEmail" class="form-control form-control-sm mb-2"
                        placeholder="Email akun terdaftar" maxlength="255" required>
                </div>
            @endunless

            <div class="d-flex gap-2">
                <textarea id="gcInput" class="form-control" rows="2" maxlength="2000" placeholder="Tulis pesan..." required></textarea>

                <button type="submit" id="gcSend" disabled>
                    <i class="bi bi-arrow-up"></i>
                </button>
            </div>

        </form>

    </section>
    @unless ($guestChatAdmin)
        <button type="button" id="gcToggle" aria-label="Buka chat bantuan" aria-expanded="false">

            <i class="bi bi-chat-dots-fill"></i>

            <span id="gcBadge" hidden>0</span>

        </button>
    @endunless
</div>

@vite('resources/js/guest-support-chat.js')
