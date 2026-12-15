import { Link } from '@inertiajs/react';
import { ArrowUpRight, ReceiptText } from 'lucide-react';
import { meterMonth, rupiah, statusLabel } from '@/lib/meter';
import type { ReadingSummary } from '@/types/meter';

export default function MeterReadingList({
    readings,
}: {
    readings: ReadingSummary[];
}) {
    if (!readings.length)
        return (
            <div className="meter-empty">
                <ReceiptText aria-hidden="true" />
                <h2>Belum ada laporan</h2>
                <p>Laporan akan muncul di sini setelah pencatatan pertama.</p>
            </div>
        );
    return (
        <ul className="reading-list">
            {readings.map((reading) => (
                <li key={reading.id}>
                    <Link
                        href={`/readings/${reading.id}`}
                        className="reading-row"
                    >
                        <div>
                            <strong>{meterMonth(reading.month)}</strong>
                            <span className={`meter-status ${reading.status}`}>
                                {statusLabel(reading.status)}
                            </span>
                        </div>
                        <div className="reading-values">
                            <strong>
                                {reading.consumption} <small>m³</small>
                            </strong>
                            <span>{rupiah(reading.estimate)}</span>
                        </div>
                        <ArrowUpRight size={19} aria-label="Buka detail" />
                    </Link>
                </li>
            ))}
        </ul>
    );
}
