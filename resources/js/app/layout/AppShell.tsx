import { useEffect, useState } from 'react';
import { NavLink, Outlet, useLocation } from 'react-router-dom';
import { useAuth } from '../auth/AuthContext';
import { formatEnumLabel } from '../utils/labels';

const navSections = [
  {
    title: 'Umum',
    items: [
      { to: '/dashboard', label: 'Dasbor', ability: 'view-dashboard' },
      { to: '/jemaat', label: 'Data Jemaat', ability: 'view-jemaat' },
    ],
  },
  {
    title: 'Ignite Service',
    items: [
      {
        to: '/ignite',
        label: 'Kehadiran Ibadah',
        ability: 'view-ignite',
      },
      {
        to: '/ignite/ringkasan',
        label: 'Ringkasan',
        ability: 'view-ignite',
      },
    ],
  },
  {
    title: 'Blesscomn',
    items: [
      {
        to: '/blesscomns',
        label: 'Blesscomn',
        ability: 'view-blesscomns',
      },
      {
        to: '/attendance',
        label: 'Kehadiran Blesscomn',
        ability: 'view-attendance',
      },
      { to: '/splits', label: 'Split', ability: 'view-splits' },
      { to: '/reports', label: 'Laporan', ability: 'view-reports' },
    ],
  },
  {
    title: 'Pemuridan',
    items: [
      { to: '/buku', label: 'Buku', ability: 'view-books' },
      {
        to: '/pembimbing',
        label: 'Pembimbing',
        ability: 'view-pembimbing',
      },
      { to: '/anak-pa', label: 'Anak PA', ability: 'view-anak-pa' },
      {
        to: '/laporan-pa',
        label: 'Laporan PA',
        ability: 'view-laporan-pa',
      },
      {
        to: '/pemuridan/reports',
        label: 'Report Pemuridan',
        ability: 'view-pemuridan-reports',
      },
    ],
  },
  {
    title: 'Sistem',
    items: [
      {
        to: '/wilayahs',
        label: 'Master Wilayah',
        ability: 'view-wilayahs',
      },
      {
        to: '/verifikasi-jemaat',
        label: 'Verifikasi Jemaat',
        ability: 'reconcile-jemaat',
      },
      {
        to: '/kode-pos',
        label: 'Referensi Kode Pos',
        ability: 'manage-postal',
      },
      { to: '/users', label: 'Pengguna', ability: 'manage-users' },
      {
        to: '/audit-logs',
        label: 'Log Audit',
        ability: 'view-audit-logs',
      },
    ],
  },
];

export default function AppShell() {
  const { user, hasAbility, logout } = useAuth();
  const [menuOpen, setMenuOpen] = useState(false);
  const { pathname } = useLocation();
  useEffect(() => {
    window.scrollTo({ top: 0 });
    setMenuOpen(false);
  }, [pathname]);

  return (
    <div className="min-h-screen bg-dashboard-glow px-4 py-4 lg:px-6">
      <div className="mx-auto grid max-w-[1600px] gap-4 lg:grid-cols-[280px_minmax(0,1fr)]">
        <aside className="panel-dark p-6">
          <a href="#main-content" className="sr-only focus:not-sr-only">
            Lewati navigasi
          </a>
          <p className="text-xs font-semibold uppercase tracking-[0.3em] text-ember-200">
            Igniteyouth
          </p>
          <h1 className="mt-3 hidden font-display text-3xl lg:block">
            Dashboard
          </h1>
          <p className="mt-3 hidden text-sm leading-6 text-slate-300 lg:block">
            Igniteyouth
          </p>

          <div className="mt-8 rounded-3xl border border-white/10 bg-white/5 p-4">
            <p className="text-xs uppercase tracking-[0.2em] text-slate-400">
              Masuk Sebagai
            </p>
            <p className="mt-2 text-lg font-semibold">{user?.name}</p>
            <p className="text-sm text-slate-300">
              {formatEnumLabel(user?.role)}
            </p>
          </div>

          <button
            type="button"
            aria-expanded={menuOpen}
            aria-controls="main-navigation"
            onClick={() => setMenuOpen((v) => !v)}
            className="mt-4 min-h-11 rounded-full border border-white/20 px-4 py-2 font-semibold lg:hidden"
          >
            {menuOpen ? 'Tutup menu' : 'Buka menu'}
          </button>
          <nav
            id="main-navigation"
            className={`${menuOpen ? 'block' : 'hidden'} mt-8 space-y-6 lg:block`}
          >
            {navSections.map((section) => {
              const visibleItems = section.items.filter((item) =>
                hasAbility(item.ability),
              );

              if (!visibleItems.length) {
                return null;
              }

              return (
                <div key={section.title}>
                  <p className="mb-3 px-2 text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                    {section.title}
                  </p>
                  <div className="space-y-2">
                    {visibleItems.map((item) => (
                      <NavLink
                        key={item.to}
                        to={item.to}
                        end={item.to === '/ignite'}
                        className={({ isActive }) =>
                          `block rounded-2xl px-4 py-3 text-sm font-semibold transition ${
                            isActive
                              ? 'bg-white text-slatefire'
                              : 'text-slate-200 hover:bg-white/10'
                          }`
                        }
                      >
                        {item.label}
                      </NavLink>
                    ))}
                  </div>
                </div>
              );
            })}
          </nav>

          <button
            type="button"
            onClick={() => logout()}
            className="ml-3 mt-4 rounded-full lg:ml-0 lg:mt-10 border border-white/10 px-4 py-3 text-sm font-semibold text-white transition hover:bg-white/10"
          >
            Keluar
          </button>
        </aside>

        <main id="main-content" className="min-w-0 space-y-6">
          {user?.role !== 'super_admin' && !user?.wilayah_id ? (
            <div className="panel p-6">
              <h2 className="font-display text-2xl">
                Wilayah belum ditugaskan
              </h2>
              <p className="mt-3">
                Minta superadmin menetapkan wilayah pelayanan untuk akun Anda
                sebelum mengakses data.
              </p>
            </div>
          ) : (
            <Outlet />
          )}
        </main>
      </div>
    </div>
  );
}
