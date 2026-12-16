@php
    $chatUser = auth()->user();

    $chatAdmin = in_array($chatUser->role, ['wrm', 'aa'], true);
@endphp

<link rel="stylesheet" href="{{ asset('css/support-chat.css') }}">

<div id="supportChat" class="support-chat" data-admin="{{ $chatAdmin ? '1' : '0' }}" data-user-id="{{ $chatUser->id }}"
    data-base="{{ route('support-chat.inbox', [], false) }}" data-auth="{{ route('support-chat.auth', [], false) }}"
    data-csrf="{{ csrf_token() }}" data-key="{{ config('support-chat.key') }}"
    data-cluster="{{ config('support-chat.cluster') }}">

    {{-- CHAT PANEL --}}

    <section id="supportChatPanel" class="sc-panel" aria-label="Live Chat Bantuan" hidden>

        {{-- HEADER --}}

        <div class="sc-header">

            <div class="sc-avatar">
                <i class="bi bi-headset"></i>
            </div>

            <div class="sc-heading">

                <strong>
                    {{ $chatAdmin ? 'Pesan Bantuan' : 'Live Chat Bantuan' }}
                </strong>

                <small id="scConnection">
                    Menghubungkan...
                </small>

            </div>

            <button type="button" id="scClose" class="sc-close" aria-label="Tutup chat">

                <i class="bi bi-x-lg"></i>

            </button>

        </div>


        {{-- INBOX KHUSUS ADMIN --}}

        @if ($chatAdmin)
            <div class="sc-inbox">

                <label for="scConversation">
                    Percakapan Pengguna
                </label>

                <select id="scConversation" class="form-select form-select-sm">

                    <option value="">
                        Belum ada percakapan
                    </option>

                </select>

            </div>
        @endif


        {{-- MESSAGE AREA --}}

        <div id="scMessages" class="sc-messages" role="log" aria-live="polite">

            <div class="sc-empty">

                <i class="bi bi-chat-dots"></i>

                <p>
                    {{ $chatAdmin ? 'Pilih percakapan pengguna.' : 'Halo! Ada yang bisa kami bantu?' }}
                </p>

            </div>

        </div>


        {{-- ERROR MESSAGE --}}

        <div id="scError" class="sc-error" role="alert" hidden>
        </div>


        {{-- MESSAGE FORM --}}

        <form id="scForm" class="sc-form">

            <input type="text" id="scInput" placeholder="Tulis pesan..." aria-label="Isi pesan" maxlength="2000"
                autocomplete="off" required>

            <button type="submit" id="scSend" aria-label="Kirim pesan">

                <i class="bi bi-send-fill"></i>

            </button>

        </form>

    </section>


    {{-- FLOATING CHAT BUTTON --}}

    <button type="button" id="scToggle" class="sc-toggle" aria-label="Buka live chat" aria-controls="supportChatPanel"
        aria-expanded="false">

        <i class="bi bi-chat-dots-fill"></i>

        <span id="scBadge" class="sc-notification" aria-label="Ada pesan baru" hidden>
        </span>

    </button>

</div>

<script src="https://js.pusher.com/8.3.0/pusher.min.js"></script>

@push('scripts')
    @vite('resources/js/support-chat.js')
@endpush
