import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    Camera,
    Droplets,
    House,
    LogOut,
    ReceiptText,
    UserRound,
} from 'lucide-react';
import type { ReactNode } from 'react';
import type { Auth } from '@/types';

export default function MeterShell({
    title,
    children,
    demo = false,
}: {
    title: string;
    children: ReactNode;
    demo?: boolean;
}) {
    const { auth } = usePage<{ auth: Auth }>().props;
    const path = usePage().url.split('?')[0];
    const links = [
        {
            href: '/dashboard',
            title: 'Beranda',
            icon: House,
            active: path === '/dashboard',
        },
        {
            href: '/readings',
            title: 'Riwayat',
            icon: ReceiptText,
            active: path.startsWith('/readings') && path !== '/readings/create',
        },
        {
            href: '/settings/profile',
            title: 'Profil',
            icon: UserRound,
            active: path.startsWith('/settings'),
        },
    ];
    return (
        <div className="meter-app">
            <Head title={title} />
            <a href="#main-content" className="meter-skip">
                Lewati ke konten
            </a>
            <aside className="meter-sidebar">
                <Link href="/dashboard" className="meter-brand">
                    <Droplets aria-hidden="true" size={28} />
                    <span>
                        SwaCAM<span className="brand-air">Air</span>
                    </span>
                </Link>
                <p className="sidebar-caption">
                    Catat sendiri.
                    <br />
                    Lebih transparan.
                </p>
                <nav aria-label="Navigasi utama">
                    {links.map(({ href, title: label, icon: Icon, active }) => (
                        <Link
                            key={href}
                            href={href}
                            aria-current={active ? 'page' : undefined}
                            className={`meter-nav-link ${active ? 'is-active' : ''}`}
                        >
                            <Icon aria-hidden="true" size={20} />
                            {label}
                        </Link>
                    ))}
                </nav>
                <Link href="/readings/create" className="sidebar-capture">
                    <Camera aria-hidden="true" size={20} />
                    Catat meter
                </Link>
                <div className="sidebar-bottom">
                    <p>
                        Prototipe layanan mandiri.
                        <br />
                        Bukan kanal resmi PDAM.
                    </p>
                    <button onClick={() => router.post('/logout')}>
                        <LogOut size={18} aria-hidden="true" />
                        Keluar
                    </button>
                </div>
            </aside>
            <div className="meter-body">
                <header className="meter-header">
                    <Link href="/dashboard" className="mobile-brand">
                        <Droplets aria-hidden="true" size={24} />
                        SwaCAM Air
                    </Link>
                    <span className="header-context">
                        Layanan catat meter mandiri
                    </span>
                    <div className="header-user">
                        <span className="user-initial" aria-hidden="true">
                            {auth.user.name.slice(0, 1)}
                        </span>
                        <span>{auth.user.name}</span>
                        <button
                            className="mobile-logout"
                            onClick={() => router.post('/logout')}
                            aria-label="Keluar"
                        >
                            <LogOut size={20} />
                        </button>
                    </div>
                </header>
                {demo && (
                    <div className="demo-strip">
                        Mode demo · Pelanggan, tarif, dan histori menggunakan
                        data simulasi.
                    </div>
                )}
                <main id="main-content" className="meter-main">
                    {children}
                </main>
                <footer className="meter-footer">
                    SwaCAM Air{' '}
                    <span>
                        Estimasi bukan tagihan resmi. AI membantu, petugas
                        memvalidasi.
                    </span>
                </footer>
            </div>
            <nav className="meter-mobile-nav" aria-label="Navigasi ponsel">
                {links.map(({ href, title: label, icon: Icon, active }) => (
                    <Link
                        key={href}
                        href={href}
                        aria-current={active ? 'page' : undefined}
                    >
                        <Icon size={21} aria-hidden="true" />
                        <span>{label}</span>
                    </Link>
                ))}
            </nav>
        </div>
    );
}
