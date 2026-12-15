import { Form, Head, Link } from '@inertiajs/react';
import { ArrowRight, Droplets, LoaderCircle, ShieldCheck } from 'lucide-react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export default function Login({
    status,
    canResetPassword,
    demo,
}: {
    status?: string;
    canResetPassword: boolean;
    demo: boolean;
}) {
    return (
        <div className="meter-app meter-login-screen">
            <Head title="Masuk" />
            <div className="login-story">
                <div className="meter-brand">
                    <Droplets size={31} aria-hidden="true" />
                    <span>
                        SwaCAM<span className="brand-air">Air</span>
                    </span>
                </div>
                <div>
                    <h1>
                        Catat sendiri.
                        <br />
                        Lebih transparan.
                    </h1>
                    <p>
                        Foto meter airmu, periksa pemakaian, dan ikuti hasil
                        verifikasinya. Semua dari satu tempat.
                    </p>
                    <div className="login-assurance">
                        <ShieldCheck size={21} aria-hidden="true" />
                        <span>
                            AI membantu membaca.
                            <br />
                            Petugas tetap memvalidasi.
                        </span>
                    </div>
                </div>
                <p className="login-disclaimer">
                    Prototipe layanan pencatatan mandiri.
                    <br />
                    Bukan aplikasi resmi PDAM atau Lontara+.
                </p>
            </div>
            <main className="login-form-area">
                <div className="login-form-inner">
                    <div className="mobile-brand">
                        <Droplets size={26} aria-hidden="true" />
                        SwaCAM Air
                    </div>
                    <h2>Masuk ke akunmu</h2>
                    <p>
                        Gunakan akun yang sudah ditautkan ke sambungan
                        pelanggan.
                    </p>
                    {demo && (
                        <p className="meter-notice">
                            Mode demo · Gunakan akun dan password yang disiapkan
                            tim. Semua data pelanggan dan tarif adalah simulasi.
                        </p>
                    )}
                    <Form
                        action="/login"
                        method="post"
                        resetOnSuccess={['password']}
                        className="login-fields"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="meter-field">
                                    <Label htmlFor="email">Alamat email</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        required
                                        autoComplete="username"
                                        autoFocus
                                        aria-invalid={!!errors.email}
                                        aria-describedby={
                                            errors.email
                                                ? 'email-error'
                                                : undefined
                                        }
                                    />
                                    <div id="email-error">
                                        <InputError message={errors.email} />
                                    </div>
                                </div>
                                <div className="meter-field">
                                    <Label htmlFor="password">Password</Label>
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        autoComplete="current-password"
                                        aria-invalid={!!errors.password}
                                    />
                                    <InputError message={errors.password} />
                                </div>
                                <div className="login-options">
                                    <label>
                                        <input
                                            type="checkbox"
                                            name="remember"
                                        />
                                        Ingat saya
                                    </label>
                                    {canResetPassword && (
                                        <Link href="/forgot-password">
                                            Lupa password?
                                        </Link>
                                    )}
                                </div>
                                <Button
                                    className="meter-primary"
                                    type="submit"
                                    disabled={processing}
                                    data-test="login-button"
                                >
                                    {processing ? (
                                        <>
                                            <LoaderCircle
                                                size={18}
                                                className="animate-spin"
                                            />
                                            Memeriksa akun…
                                        </>
                                    ) : (
                                        <>
                                            Masuk
                                            <ArrowRight size={18} />
                                        </>
                                    )}
                                </Button>
                            </>
                        )}
                    </Form>
                    {status && (
                        <p role="status" className="meter-notice">
                            {status}
                        </p>
                    )}
                    <p className="help-text">
                        Belum memiliki akun? Hubungi petugas untuk verifikasi
                        kepemilikan sambungan. Nomor pelanggan saja tidak cukup
                        untuk mengakses data.
                    </p>
                    <a href="/operator/login" className="operator-login-link">
                        Masuk sebagai operator{' '}
                        <ArrowRight size={15} aria-hidden="true" />
                    </a>
                </div>
            </main>
        </div>
    );
}
