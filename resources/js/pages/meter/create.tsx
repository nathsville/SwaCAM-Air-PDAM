import { Link, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Camera,
    Check,
    LoaderCircle,
    RefreshCw,
    Upload,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import MeterShell from '@/components/meter-shell';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { meterMonth, meterPost, rupiah } from '@/lib/meter';
import type { Baseline, MeterPeriod, Preview } from '@/types/meter';

type Props = {
    period: MeterPeriod;
    baseline: Baseline;
    digits: number;
    demo: boolean;
};
type Extraction = {
    ai_stand: number | null;
    simulated: boolean;
    extraction_status: string;
};

export default function Create({ period, baseline, digits, demo }: Props) {
    const [file, setFile] = useState<File | null>(null);
    const [image, setImage] = useState('');
    const [consent, setConsent] = useState(false);
    const [busy, setBusy] = useState(false);
    const [problem, setProblem] = useState('');
    const [extraction, setExtraction] = useState<Extraction | null>(null);
    const [preview, setPreview] = useState<Preview | null>(null);
    const [stage, setStage] = useState(1);
    const form = useForm({
        period_id: period.id,
        baseline_id: baseline.id,
        photo_id: 0,
        stand: '',
        request_key: crypto.randomUUID(),
        confirmed: false,
    });
    useEffect(() => {
        if (!file) {
            setImage('');
            return;
        }
        const url = URL.createObjectURL(file);
        setImage(url);
        return () => URL.revokeObjectURL(url);
    }, [file]);

    async function scan() {
        if (!file) return;
        setProblem('');
        setBusy(true);
        try {
            if (file.size > 10 * 1024 * 1024)
                throw new Error(
                    'Foto maksimal 10 MB. Pilih foto yang lebih kecil.',
                );
            const body = new FormData();
            body.append('photo', file);
            body.append('consent', '1');
            const photo = await meterPost<{ id: number }>(
                '/meter-photos',
                body,
            );
            form.setData('photo_id', photo.id);
            const result = await meterPost<Extraction>(
                `/meter-photos/${photo.id}/extract`,
            );
            setExtraction(result);
            form.setData(
                'stand',
                result.ai_stand === null
                    ? ''
                    : String(result.ai_stand).padStart(digits, '0'),
            );
            setStage(2);
        } catch (error) {
            setProblem(
                error instanceof Error
                    ? error.message
                    : 'Foto gagal diproses. Coba lagi.',
            );
        } finally {
            setBusy(false);
        }
    }

    async function calculate() {
        setProblem('');
        setBusy(true);
        try {
            const result = await meterPost<Preview>('/readings/preview', {
                period_id: period.id,
                stand: form.data.stand,
            });
            form.setData('baseline_id', result.baseline_id);
            setPreview(result);
            setStage(3);
        } catch (error) {
            setProblem(
                error instanceof Error
                    ? error.message
                    : 'Perhitungan gagal. Coba lagi.',
            );
        } finally {
            setBusy(false);
        }
    }

    return (
        <MeterShell title="Catat meter" demo={demo}>
            <Link href="/dashboard" className="back-link">
                <ArrowLeft size={17} aria-hidden="true" />
                Beranda
            </Link>
            <div className="page-heading">
                <div>
                    <h1>Catat meter air</h1>
                    <p>
                        {meterMonth(period.month)} · Foto jelas, angka
                        diperiksa, laporan terkirim.
                    </p>
                </div>
            </div>
            <ol className="capture-steps" aria-label="Langkah pencatatan">
                {['Foto meter', 'Periksa angka', 'Konfirmasi & kirim'].map(
                    (label, i) => (
                        <li
                            key={label}
                            aria-current={stage === i + 1 ? 'step' : undefined}
                            className={stage >= i + 1 ? 'current' : ''}
                        >
                            <span>
                                {stage > i + 1 ? <Check size={16} /> : i + 1}
                            </span>
                            {label}
                        </li>
                    ),
                )}
            </ol>
            <div className="capture-grid">
                <section className="meter-panel capture-form">
                    <h2>
                        {stage === 1
                            ? 'Ambil foto yang jelas'
                            : stage === 2
                              ? 'Pastikan angkanya sesuai'
                              : 'Periksa sebelum dikirim'}
                    </h2>
                    {stage === 1 && (
                        <>
                            <p>
                                Seluruh register angka terlihat, pencahayaan
                                cukup, dan hindari pantulan pada kaca meter.
                            </p>
                            <label
                                className={`photo-picker ${image ? 'has-image' : ''}`}
                                htmlFor="photo"
                            >
                                {image ? (
                                    <img
                                        src={image}
                                        alt="Pratinjau foto meter yang dipilih"
                                    />
                                ) : (
                                    <>
                                        <Camera size={36} aria-hidden="true" />
                                        <strong>
                                            Ambil atau pilih foto meter
                                        </strong>
                                        <span>
                                            JPEG, PNG, atau WebP · maksimal 10
                                            MB
                                        </span>
                                    </>
                                )}
                                <input
                                    id="photo"
                                    type="file"
                                    accept="image/jpeg,image/png,image/webp"
                                    capture="environment"
                                    disabled={busy}
                                    onChange={(e) => {
                                        setFile(e.target.files?.[0] ?? null);
                                        setProblem('');
                                    }}
                                />
                            </label>
                            <p className="help-text">
                                Kamera tidak tersedia atau izinnya ditolak?
                                Pilih foto yang sudah tersimpan melalui tombol
                                di atas.
                            </p>
                            <label className="consent-label">
                                <input
                                    type="checkbox"
                                    checked={consent}
                                    disabled={busy}
                                    onChange={(e) =>
                                        setConsent(e.target.checked)
                                    }
                                />
                                <span>
                                    Saya mengizinkan foto ini diproses layanan
                                    AI eksternal dan diperiksa petugas untuk
                                    pencatatan meter.
                                </span>
                            </label>
                            <Button
                                className="meter-primary"
                                onClick={() => void scan()}
                                disabled={!file || !consent || busy}
                            >
                                {busy ? (
                                    <>
                                        <LoaderCircle
                                            className="animate-spin"
                                            size={18}
                                        />
                                        Membaca foto…
                                    </>
                                ) : (
                                    <>
                                        <Upload size={18} />
                                        Baca angka meter
                                    </>
                                )}
                            </Button>
                            <p className="help-text" aria-live="polite">
                                {busy
                                    ? 'Pemrosesan bisa memerlukan hingga 30 detik. Jangan tutup halaman.'
                                    : 'Angka hasil AI perlu kamu periksa sebelum laporan dikirim.'}
                            </p>
                        </>
                    )}
                    {stage === 2 && (
                        <>
                            {image && (
                                <img
                                    className="confirmation-photo"
                                    src={image}
                                    alt="Foto meter untuk dibandingkan dengan angka hasil pembacaan"
                                />
                            )}
                            {extraction?.simulated && (
                                <p className="meter-notice">
                                    SIMULASI AI — angka contoh 001275, bukan
                                    hasil pembacaan foto ini.
                                </p>
                            )}
                            {extraction?.ai_stand === null && (
                                <p className="meter-notice">
                                    Pembacaan otomatis belum tersedia atau foto
                                    tidak terbaca. Masukkan angka hitam secara
                                    manual; petugas akan memeriksa fotonya.
                                </p>
                            )}
                            <div className="meter-field">
                                <Label htmlFor="stand">
                                    Angka meter saat ini (m³ utuh)
                                </Label>
                                <Input
                                    id="stand"
                                    inputMode="numeric"
                                    pattern="[0-9]+"
                                    maxLength={digits}
                                    value={form.data.stand}
                                    onChange={(e) => {
                                        form.setData(
                                            'stand',
                                            e.target.value.replace(/\D/g, ''),
                                        );
                                        setPreview(null);
                                    }}
                                    className="stand-input"
                                    aria-describedby="stand-help"
                                />
                                <p id="stand-help" className="help-text">
                                    Angka sebelumnya{' '}
                                    {String(baseline.stand).padStart(
                                        digits,
                                        '0',
                                    )}
                                    . Abaikan angka desimal merah.
                                </p>
                            </div>
                            <div className="form-actions">
                                <Button
                                    variant="outline"
                                    onClick={() => {
                                        setStage(1);
                                        setPreview(null);
                                    }}
                                    disabled={busy}
                                >
                                    <RefreshCw size={17} />
                                    Ganti foto
                                </Button>
                                <Button
                                    className="meter-primary"
                                    onClick={() => void calculate()}
                                    disabled={busy || !form.data.stand}
                                >
                                    {busy ? 'Menghitung…' : 'Hitung pemakaian'}
                                    <ArrowRight size={17} />
                                </Button>
                            </div>
                        </>
                    )}
                    {stage === 3 && preview && (
                        <>
                            <dl className="meter-details">
                                <div>
                                    <dt>Angka sebelumnya</dt>
                                    <dd>
                                        {String(
                                            preview.previous_stand,
                                        ).padStart(digits, '0')}
                                    </dd>
                                </div>
                                <div>
                                    <dt>Angka yang kamu konfirmasi</dt>
                                    <dd>
                                        {form.data.stand.padStart(digits, '0')}
                                    </dd>
                                </div>
                                <div>
                                    <dt>Pemakaian</dt>
                                    <dd>{preview.consumption} m³</dd>
                                </div>
                                <div>
                                    <dt>Estimasi biaya simulasi</dt>
                                    <dd>{rupiah(preview.estimate)}</dd>
                                </div>
                            </dl>
                            {preview.tariff_snapshot ? (
                                <p className="help-text">
                                    Konfigurasi{' '}
                                    {preview.tariff_snapshot.version}:{' '}
                                    {preview.tariff_snapshot.blocks
                                        .map(
                                            (b, i) =>
                                                `${i === 0 ? 0 : (preview.tariff_snapshot!.blocks[i - 1].up_to ?? 0) + 1}–${b.up_to ?? 'seterusnya'} m³: ${rupiah(b.price)}/m³`,
                                        )
                                        .join('; ')}
                                    . Biaya tetap{' '}
                                    {rupiah(preview.tariff_snapshot.fixed_fee)}.
                                </p>
                            ) : (
                                <p className="meter-notice">
                                    Tarif belum tersedia. Laporan tetap dapat
                                    dikirim tanpa estimasi biaya.
                                </p>
                            )}
                            {preview.flags.reasons.map((reason) => (
                                <p className="meter-notice" key={reason}>
                                    {reason}
                                </p>
                            ))}
                            <p className="meter-notice">
                                Estimasi ini bukan tagihan resmi PDAM. Laporan
                                akan ditinjau petugas sebelum pembacaan
                                disetujui.
                            </p>
                            <label className="consent-label">
                                <input
                                    type="checkbox"
                                    checked={form.data.confirmed}
                                    onChange={(e) =>
                                        form.setData(
                                            'confirmed',
                                            e.target.checked,
                                        )
                                    }
                                />
                                <span>
                                    Saya sudah membandingkan foto dan angka
                                    meter, serta menyetujui pengiriman laporan
                                    ini untuk verifikasi.
                                </span>
                            </label>
                            <div className="form-actions">
                                <Button
                                    variant="outline"
                                    onClick={() => {
                                        setStage(2);
                                        form.setData('confirmed', false);
                                    }}
                                    disabled={form.processing}
                                >
                                    Perbaiki angka
                                </Button>
                                <Button
                                    className="meter-primary"
                                    disabled={
                                        !form.data.confirmed || form.processing
                                    }
                                    onClick={() =>
                                        form.post('/readings', {
                                            preserveScroll: true,
                                            onError: () =>
                                                setProblem(
                                                    'Laporan belum tersimpan. Periksa pesan di bawah, lalu coba lagi.',
                                                ),
                                        })
                                    }
                                >
                                    {form.processing
                                        ? 'Mengirim…'
                                        : 'Kirim laporan'}
                                    <ArrowRight size={17} />
                                </Button>
                            </div>
                        </>
                    )}
                    {(problem || Object.keys(form.errors).length > 0) && (
                        <div className="meter-error" role="alert">
                            {problem}
                            <ul>
                                {Object.entries(form.errors).map(
                                    ([field, value]) => (
                                        <li key={field}>{value}</li>
                                    ),
                                )}
                            </ul>
                        </div>
                    )}
                </section>
                <aside className="capture-guide">
                    <Camera size={25} aria-hidden="true" />
                    <h2>Yang perlu terlihat</h2>
                    <ol>
                        <li>Angka hitam menunjukkan m³ utuh.</li>
                        <li>Foto dari depan agar digit tidak terpotong.</li>
                        <li>Pastikan fotonya meter sambunganmu sendiri.</li>
                    </ol>
                    <div className="guide-divider" />
                    <h3>Angka tidak wajar?</h3>
                    <p>
                        Jika meter diganti, berputar kembali ke nol, atau rusak,
                        hubungi petugas. Jangan mengubah angka supaya laporan
                        lolos.
                    </p>
                    <p className="help-text">
                        Draft belum tersimpan. Laporan baru tersimpan setelah
                        ada konfirmasi berhasil dari server.
                    </p>
                </aside>
            </div>
        </MeterShell>
    );
}
