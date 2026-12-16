<div id="unifiedSupportChat">

    <section id="unifiedChatPanel" hidden>

        <header class="uc-header">

            <div class="uc-header-icon">
                <i class="bi bi-chat-dots-fill"></i>
            </div>

            <div class="flex-grow-1">
                <strong>Pusat Bantuan</strong>
                <small>Live Chat Kukche LMS</small>
            </div>

            <button type="button" id="ucClose" aria-label="Tutup chat">

                <i class="bi bi-x-lg"></i>

            </button>

        </header>

        {{-- CHAT TABS --}}

        <div class="uc-tabs" role="tablist">

            <button type="button" class="uc-tab active" data-chat-tab="guest" role="tab" aria-selected="true">

                <i class="bi bi-person"></i>
                Guest

            </button>

            <button type="button" class="uc-tab" data-chat-tab="access" role="tab" aria-selected="false">

                <i class="bi bi-shield-check"></i>
                Permintaan Akses

            </button>

        </div>

        {{-- GUEST CHAT --}}

        <div id="ucGuest" class="uc-pane">

            @include('components.guest-support-chat', [
                'guestChatAdmin' => true,
            ])

        </div>

        {{-- CHAT PENGAJAR --}}

        <div id="ucAccess" class="uc-pane" hidden>

            @include('components.support-chat')

        </div>

    </section>

    {{-- SATU FLOATING BUTTON --}}

    <button type="button" id="ucToggle" aria-label="Buka pusat bantuan" aria-expanded="false">

        <i class="bi bi-chat-dots-fill"></i>

    </button>

</div>

<link rel="stylesheet" href="{{ asset('css/unified-support-chat.css') }}">

@vite('resources/js/unified-support-chat.js')
