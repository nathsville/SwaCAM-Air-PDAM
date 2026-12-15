import { Link } from '@inertiajs/react';
import {
    ArrowRight,
    Camera,
    CircleCheck,
    Clock3,
    ShieldCheck,
} from 'lucide-react';
import MeterReadingList from '@/components/meter-reading-list';
import MeterShell from '@/components/meter-shell';
import { Button } from '@/components/ui/button';
import { meterMonth, statusLabel } from '@/lib/meter';
import type { Baseline, MeterPeriod, ReadingSummary } from '@/types/meter';

type Props = {
    connection: {
        number: string;
        address: string;
        area: string;
        digits: number;
    } | null;
    period: MeterPeriod | null;
    isOpen: boolean;
    baseline: Baseline | null;
    activeReading: { id: number; status: string } | null;
    recent: ReadingSummary[];
    demo: boolean;
};

export default function Dashboard({
    connection,
    period,
    isOpen,
    baseline,
    activeReading,
    recent,
    demo,
}: Props) {
    return (
        <MeterShell title="Beranda" demo={demo}>
            <div className="page-heading">
                <div>
                    <h1>Pemakaian air, lebih jelas.</h1>
                    <p>
                        Catat angka meter. Periksa pemakaian. Pantau hasil
                        verifikasinya.
                    </p>
                </div>
                <span className="period-label">
                    {period
                        ? meterMonth(period.month)
                        : 'Periode belum tersedia'}
                </span>
            </div>
            {!connection ? (
                <div className="meter-panel meter-empty">
                    <h2>Sambungan belum ditautkan</h2>
                    <p>
                        Hubungi petugas untuk memverifikasi kepemilikan nomor
                        pelanggan. Memasukkan nomor saja tidak memberikan akses
                        ke data pelanggan.
                    </p>
                </div>
            ) : (
                <>
                    <section
                        className="connection-panel"
                        aria-label="Sambungan dan pencatatan"
                    >
                        <div className="connection-info">
                            <div className="connection-label">
                                <span>Sambungan pelanggan</span>
                                <span>{connection.number}</span>
                            </div>
                            <h2>{connection.address}</h2>
                            <p>{connection.area}</p>
                            <div className="previous-reading">
                                <span>Angka terakhir terverifikasi</span>
                                <div>
                                    <strong>
                                        {String(baseline?.stand ?? 0).padStart(
                                            connection.digits,
                                            '0',
                                        )}
                                    </strong>
                                    <span>m³</span>
                                </div>
                                <p>
                                    Baca angka hitam pada meter, tanpa digit
                                    desimal merah.
                                </p>
                            </div>
                        </div>
                        <div className="capture-prompt">
                            {activeReading ? (
                                <>
                                    <CircleCheck size={30} aria-hidden="true" />
                                    <h2>
                                        {activeReading.status === 'approved'
                                            ? 'Pencatatan sudah disetujui.'
                                            : 'Laporan sudah terkirim.'}
                                    </h2>
                                    <p>
                                        {statusLabel(activeReading.status)}.
                                        Buka detail untuk melihat angka dan
                                        hasil pemeriksaan petugas.
                                    </p>
                                    <Button asChild className="meter-primary">
                                        <Link
                                            href={`/readings/${activeReading.id}`}
                                        >
                                            Lihat laporan{' '}
                                            <ArrowRight size={18} />
                                        </Link>
                                    </Button>
                                </>
                            ) : (
                                <>
                                    <Camera size={30} aria-hidden="true" />
                                    <h2>
                                        {isOpen
                                            ? 'Sudah catat meter bulan ini?'
                                            : 'Pencatatan belum dibuka.'}
                                    </h2>
                                    <p>
                                        {isOpen
                                            ? 'Siapkan foto meter yang jelas. Angka dibaca AI, lalu kamu periksa sebelum dikirim.'
                                            : 'Lihat riwayat sambil menunggu periode pencatatan berikutnya.'}
                                    </p>
                                    <Button asChild className="meter-primary">
                                        <Link
                                            href={
                                                isOpen
                                                    ? '/readings/create'
                                                    : '/readings'
                                            }
                                        >
                                            {isOpen
                                                ? 'Catat meter sekarang'
                                                : 'Lihat riwayat'}
                                            <ArrowRight size={18} />
                                        </Link>
                                    </Button>
                                    {isOpen && (
                                        <span className="capture-note">
                                            Tidak mengubah tagihan resmi PDAM.
                                        </span>
                                    )}
                                </>
                            )}
                        </div>
                    </section>
                    <div className="dashboard-lower">
                        <section className="meter-panel">
                            <div className="section-heading">
                                <h2>Riwayat pencatatan</h2>
                                <Link href="/readings">
                                    Lihat semua{' '}
                                    <ArrowRight size={16} aria-hidden="true" />
                                </Link>
                            </div>
                            <MeterReadingList readings={recent.slice(0, 4)} />
                        </section>
                        <aside className="process-note">
                            <ShieldCheck aria-hidden="true" size={26} />
                            <h2>
                                Kamu catat.
                                <br />
                                Petugas validasi.
                            </h2>
                            <p>
                                Angka hasil AI selalu bisa diperiksa dan
                                dikoreksi. Keputusan akhir pembacaan tetap
                                melalui petugas.
                            </p>
                            <ol className="verification-trail">
                                <li>
                                    <CircleCheck size={17} aria-hidden="true" />
                                    <span>Foto & konfirmasi angka</span>
                                </li>
                                <li>
                                    <Clock3 size={17} aria-hidden="true" />
                                    <span>Verifikasi petugas</span>
                                </li>
                                <li>
                                    <ShieldCheck size={17} aria-hidden="true" />
                                    <span>Histori terdokumentasi</span>
                                </li>
                            </ol>
                        </aside>
                    </div>
                </>
            )}
        </MeterShell>
    );
}
