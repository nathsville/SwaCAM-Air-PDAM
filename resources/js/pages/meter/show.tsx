import { Link } from '@inertiajs/react';
import { ArrowLeft, ArrowRight, CircleCheck, Clock3 } from 'lucide-react';
import MeterShell from '@/components/meter-shell';
import { Button } from '@/components/ui/button';
import { meterMonth, rupiah, statusLabel } from '@/lib/meter';
import type { MeterReading } from '@/types/meter';

export default function Show({
    reading: r,
    demo,
}: {
    reading: MeterReading;
    demo: boolean;
}) {
    return (
        <MeterShell title={`Laporan #${r.id}`} demo={demo}>
            <Link href="/readings" className="back-link">
                <ArrowLeft size={17} aria-hidden="true" />
                Riwayat pencatatan
            </Link>
            <div className="page-heading">
                <div>
                    <h1>Laporan {meterMonth(r.period.month)}</h1>
                    <p>
                        Nomor laporan #{r.id} ·{' '}
                        {r.source === 'seed'
                            ? 'Histori simulasi'
                            : 'Bukti pencatatan mandiri'}
                    </p>
                </div>
                <span className={`meter-status ${r.status}`}>
                    {statusLabel(r.status)}
                </span>
            </div>
            <div className="detail-grid">
                <section className="meter-panel detail-content">
                    <h2>Bukti & angka meter</h2>
                    {r.photo_url ? (
                        <a
                            href={r.photo_url}
                            target="_blank"
                            rel="noreferrer"
                            className="meter-photo-link"
                        >
                            <img
                                src={r.photo_url}
                                alt="Bukti foto meter pada laporan ini; buka untuk memperbesar"
                            />
                        </a>
                    ) : (
                        <div className="meter-empty">
                            <p>Histori demo tidak memiliki foto pelanggan.</p>
                        </div>
                    )}
                    {r.photo?.simulated && (
                        <p className="meter-notice">
                            SIMULASI AI: angka ekstraksi berasal dari fixture,
                            bukan pembacaan foto ini.
                        </p>
                    )}
                    <dl className="meter-details">
                        <div>
                            <dt>Angka sebelumnya</dt>
                            <dd>
                                {String(r.previous_stand).padStart(6, '0')} m³
                            </dd>
                        </div>
                        <div>
                            <dt>Usulan AI awal</dt>
                            <dd>{r.photo?.ai_stand ?? 'Tidak tersedia'}</dd>
                        </div>
                        <div>
                            <dt>Dikonfirmasi pelanggan</dt>
                            <dd>
                                {String(r.customer_stand).padStart(6, '0')} m³
                            </dd>
                        </div>
                        <div>
                            <dt>Disetujui petugas</dt>
                            <dd>
                                {r.approved_stand === null
                                    ? 'Belum disetujui'
                                    : `${String(r.approved_stand).padStart(6, '0')} m³`}
                            </dd>
                        </div>
                        <div>
                            <dt>Pemakaian</dt>
                            <dd>{r.consumption} m³</dd>
                        </div>
                    </dl>
                </section>
                <div>
                    <section className="estimate-panel">
                        <h2>Estimasi biaya</h2>
                        <strong className="estimate-value">
                            {rupiah(r.estimate)}
                        </strong>
                        <p>Simulasi, bukan tagihan resmi PDAM.</p>
                        {r.estimate !== r.original_estimate && (
                            <p>
                                Estimasi awal {rupiah(r.original_estimate)}{' '}
                                diperbarui setelah koreksi petugas.
                            </p>
                        )}
                        <dl className="meter-details">
                            <div>
                                <dt>Konfigurasi</dt>
                                <dd>
                                    {r.tariff_snapshot?.version ??
                                        'Tarif belum tersedia'}
                                </dd>
                            </div>
                            <div>
                                <dt>Pemakaian</dt>
                                <dd>{r.consumption} m³</dd>
                            </div>
                        </dl>
                    </section>
                    <section className="meter-panel detail-content decision-panel">
                        <h2>Hasil pemeriksaan</h2>
                        <ol className="verification-trail">
                            <li>
                                <CircleCheck size={18} aria-hidden="true" />
                                Angka dikonfirmasi pelanggan
                            </li>
                            <li>
                                <Clock3 size={18} aria-hidden="true" />
                                {statusLabel(r.status)}
                            </li>
                        </ol>
                        {r.reason && (
                            <p className="operator-reason">{r.reason}</p>
                        )}
                        {r.flags.reasons.map((reason) => (
                            <p className="meter-notice" key={reason}>
                                {reason}
                            </p>
                        ))}
                        {r.status === 'rejected' && (
                            <Button asChild className="meter-primary">
                                <Link href="/readings/create">
                                    Foto & catat ulang <ArrowRight size={18} />
                                </Link>
                            </Button>
                        )}
                        <p className="help-text">
                            Penerbitan tagihan resmi tetap mengikuti sistem dan
                            keputusan PDAM.
                        </p>
                    </section>
                </div>
            </div>
        </MeterShell>
    );
}
