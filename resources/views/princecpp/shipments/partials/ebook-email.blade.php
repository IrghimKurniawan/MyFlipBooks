@php
    $emailStatus = $shipment->ebook_email_status ?? 'pending';

    $alreadySent = $emailStatus === 'sent' && $shipment->ebook_email_sent_to === $recipientEmail;

    $simulation = config('mail.default') === 'log';

    [$badgeClass, $statusLabel] = match ($emailStatus) {
        'sent' => $alreadySent
            ? ['bg-success-subtle text-success', 'Terkirim']
            : ['bg-warning-subtle text-warning-emphasis', 'Email berubah'],

        'simulated' => ['bg-info-subtle text-info-emphasis', 'Simulasi'],
        'failed' => ['bg-danger-subtle text-danger', 'Gagal'],
        default => ['bg-warning-subtle text-warning-emphasis', 'Belum dikirim'],
    };
@endphp

<div class="d-flex align-items-center gap-1 flex-wrap mt-1">

    <span class="badge {{ $badgeClass }}"
        title="{{ $shipment->ebook_email_sent_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? $statusLabel }}">
        {{ $statusLabel }}
    </span>

    @if (!$alreadySent && !$shipment->skip_access_code)
        <form method="POST" class="m-0" action="{{ route('princecpp.shipments.send-ebook-email', $shipment, false) }}"
            onsubmit="if (!confirm('Lanjutkan pengiriman E-book?')) return false; this.querySelector('button').disabled = true;">

            @csrf

            <button type="submit" class="shp-icon-action" title="{{ $simulation ? 'Simulasi E-book' : 'Kirim E-book' }}"
                aria-label="{{ $simulation ? 'Simulasi E-book' : 'Kirim E-book' }}">

                <i class="bi bi-envelope"></i>

            </button>

        </form>
    @endif

</div>
