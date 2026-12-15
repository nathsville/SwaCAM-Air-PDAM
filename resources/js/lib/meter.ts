export const rupiah = (value: number | null) =>
    value === null
        ? 'Belum tersedia'
        : new Intl.NumberFormat('id-ID', {
              style: 'currency',
              currency: 'IDR',
              maximumFractionDigits: 0,
          }).format(value);
export const meterMonth = (value: string) =>
    new Date(`${value}-01T00:00:00+08:00`).toLocaleDateString('id-ID', {
        month: 'long',
        year: 'numeric',
        timeZone: 'Asia/Makassar',
    });
export const statusLabel = (value: string) =>
    ({
        submitted: 'Menunggu verifikasi',
        approved: 'Disetujui',
        rejected: 'Perlu dicatat ulang',
    })[value] ?? value;

export async function meterPost<T>(
    url: string,
    body?: FormData | object,
): Promise<T> {
    const isFile = body instanceof FormData;
    const response = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN':
                document.querySelector<HTMLMetaElement>(
                    'meta[name="csrf-token"]',
                )?.content ?? '',
            ...(!isFile ? { 'Content-Type': 'application/json' } : {}),
        },
        body: isFile ? body : JSON.stringify(body ?? {}),
    });
    const result = await response.json().catch(() => null);
    if (!response.ok) {
        const messages: string[][] = result?.errors
            ? Object.values(result.errors)
            : [];
        throw new Error(
            messages.flat().join(' ') ||
                (response.status === 419
                    ? 'Sesi berakhir. Muat ulang halaman dan masuk kembali.'
                    : result?.message) ||
                'Permintaan gagal. Periksa koneksi lalu coba lagi.',
        );
    }
    return result as T;
}
