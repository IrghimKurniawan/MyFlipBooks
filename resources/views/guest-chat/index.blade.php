@extends('layouts.lms')

@section('title', 'Chat Aktivasi Akun')

@section('content')

    <link rel="stylesheet" href="{{ asset('css/guest-support-chat.css') }}">

    <div class="guest-chat-fullscreen gc-modern">

        <div id="guestSupportChat" data-admin="1" data-base="{{ route('guest-chat.state', [], false) }}"
            data-csrf="{{ csrf_token() }}" data-key="{{ config('broadcasting.connections.pusher.key') }}"
            data-cluster="{{ config('broadcasting.connections.pusher.options.cluster') }}">

            <section id="gcPanel" class="gc-admin-panel">

                {{-- SIDEBAR CHAT --}}

                <aside class="gc-sidebar">

                    <div class="gc-sidebar-header">

                        <h3>Messages</h3>

                        <div class="gc-connection-label">
                            <span class="gc-status-dot"></span>
                            <small id="gcConnection">
                                Menghubungkan...
                            </small>
                        </div>

                        <div class="gc-search">
                            <i class="bi bi-search"></i>

                            <input type="search" id="gcSearch" placeholder="Cari pengguna...">
                        </div>

                    </div>

                    {{-- Tetap dipakai oleh JavaScript lama --}}

                    <select id="gcConversation" hidden>
                        <option value="">Pilih percakapan</option>
                    </select>

                    <div id="gcContactList" class="gc-contact-list">
                    </div>

                </aside>

                {{-- CHAT AREA --}}

                <main class="gc-chat-main">

                    <header class="gc-person-header">

                        <div id="gcHeaderAvatar" class="gc-avatar gc-header-avatar">

                            <i class="bi bi-person-fill"></i>

                        </div>

                        <div class="flex-grow-1">

                            <h6 id="gcHeaderName">
                                Pilih percakapan
                            </h6>

                            <small id="gcHeaderEmail">
                                Chat Aktivasi Akun
                            </small>

                        </div>

                    </header>

                    <div id="gcMessages" class="gc-messages">

                        <div class="gc-empty">

                            <i class="bi bi-chat-dots"></i>

                            <h6>Mulai percakapan</h6>

                            <p>Pilih pengguna di sebelah kiri.</p>

                        </div>

                    </div>

                    <div id="gcError" class="alert alert-danger small m-2" hidden>
                    </div>

                    <form id="gcForm" class="gc-form">

                        <div class="gc-composer">

                            <textarea id="gcInput" class="form-control" rows="1" maxlength="2000" placeholder="Tulis pesan..." required></textarea>

                            <button type="submit" id="gcSend" aria-label="Kirim pesan" disabled>

                                <i class="bi bi-arrow-up"></i>

                            </button>

                        </div>

                    </form>

                </main>

            </section>

        </div>

    </div>

    @vite('resources/js/guest-support-chat.js')

@endsection
