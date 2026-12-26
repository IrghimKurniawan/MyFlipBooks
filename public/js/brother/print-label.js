import * as bpac from './bpac.js';

async function printImage(job) {
    const doc = bpac.IDocument;

    let opened = false;
    let started = false;

    try {
        opened = await doc.Open(job.template_path);

        if (!opened) {
            throw new Error('Template Brother gagal dibuka.');
        }

        const printer = await doc.GetPrinterName();

        if (printer !== 'Brother QL-1100') {
            throw new Error('Printer template tidak sesuai: ' + printer);
        }

        const image = await doc.GetObject('Image1');

        if (!image) {
            throw new Error('Objek Image1 tidak ditemukan.');
        }

        const updated = await image.SetData(
            0,
            job.image_path,
            4
        );

        if (!updated) {
            throw new Error('Brother gagal membaca file gambar.');
        }

        started = await doc.StartPrint('Kukche LMS', 0);

        if (!started) {
            throw new Error('Gagal memulai sesi cetak.');
        }

        const printed = await doc.PrintOut(1, 0);

        if (!printed) {
            throw new Error('Label gagal dikirim ke printer.');
        }

    } finally {
        try {
            if (started) {
                const ended = await doc.EndPrint();

                if (!ended) {
                    throw new Error('Gagal mengakhiri sesi cetak.');
                }
            }
        } finally {
            if (opened) {
                await doc.Close();
            }
        }
    }
}

export async function printBrotherLabel({
    blob,
    type,
    storeUrl,
    csrfToken
}) {
    if (!bpac.IsExtensionInstalled()) {
        throw new Error('Brother b-PAC Extension tidak terdeteksi.');
    }

    const formData = new FormData();

    formData.append('type', type);
    formData.append('image', blob, 'label.jpg');

    const headers = {
        'Accept': 'application/json',
        'X-CSRF-TOKEN': csrfToken
    };

    const response = await fetch(storeUrl, {
        method: 'POST',
        headers,
        body: formData,
        credentials: 'same-origin'
    });

    const job = await response.json().catch(() => ({}));

    if (!response.ok || !job.token) {
        throw new Error(
            job.message || 'Gagal menyiapkan file label.'
        );
    }

    try {
        await printImage(job);
    } finally {
        try {
            await fetch(
                `${storeUrl}/${encodeURIComponent(job.token)}`,
                {
                    method: 'DELETE',
                    headers,
                    credentials: 'same-origin'
                }
            );
        } catch (error) {
            console.warn('Pembersihan file sementara gagal.', error);
        }
    }
}