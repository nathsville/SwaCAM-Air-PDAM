import { Link } from '@inertiajs/react';
import MeterReadingList from '@/components/meter-reading-list';
import MeterShell from '@/components/meter-shell';
import { Button } from '@/components/ui/button';
import type { ReadingSummary } from '@/types/meter';

type Props = {
    readings: {
        data: ReadingSummary[];
        current_page: number;
        last_page: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    demo: boolean;
};

export default function History({ readings, demo }: Props) {
    return (
        <MeterShell title="Riwayat pencatatan" demo={demo}>
            <div className="page-heading">
                <div>
                    <h1>Riwayat pencatatan</h1>
                    <p>Setiap angka punya bukti dan status pemeriksaan.</p>
                </div>
                <Button asChild className="meter-primary">
                    <Link href="/dashboard">Kembali ke beranda</Link>
                </Button>
            </div>
            <section className="meter-panel">
                <MeterReadingList readings={readings.data} />
                <nav className="meter-pagination" aria-label="Halaman riwayat">
                    {readings.prev_page_url && (
                        <Link href={readings.prev_page_url}>Sebelumnya</Link>
                    )}
                    <span>
                        Halaman {readings.current_page} dari{' '}
                        {readings.last_page}
                    </span>
                    {readings.next_page_url && (
                        <Link href={readings.next_page_url}>Berikutnya</Link>
                    )}
                </nav>
            </section>
        </MeterShell>
    );
}
