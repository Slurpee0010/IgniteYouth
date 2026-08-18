import { NavLink, Outlet } from 'react-router-dom';
import { useAuth } from '../auth/AuthContext';
import { formatEnumLabel } from '../utils/labels';

const navSections = [
  {
    title: 'Umum',
    items: [{ to: '/dashboard', label: 'Dasbor', ability: 'view-dashboard' }],
  },
  {
    title: 'Blesscomn',
    items: [
      { to: '/blesscomns', label: 'Blesscomn', ability: 'view-blesscomns' },
      { to: '/attendance', label: 'Kehadiran', ability: 'view-attendance' },
      { to: '/splits', label: 'Split', ability: 'view-splits' },
      { to: '/reports', label: 'Laporan', ability: 'view-reports' },
    ],
  },
  {
    title: 'Pemuridan',
    items: [
      { to: '/buku', label: 'Buku', ability: 'view-books' },
      { to: '/pembimbing', label: 'Pembimbing', ability: 'view-pembimbing' },
      { to: '/anak-pa', label: 'Anak PA', ability: 'view-anak-pa' },
      { to: '/laporan-pa', label: 'Laporan PA', ability: 'view-laporan-pa' },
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
      { to: '/wilayahs', label: 'Master Wilayah', ability: 'view-wilayahs' },
      { to: '/users', label: 'Pengguna', ability: 'manage-users' },
      { to: '/audit-logs', label: 'Log Audit', ability: 'view-audit-logs' },
    ],
  },
];

export default function AppShell() {
  const { user, hasAbility, logout } = useAuth();

  return (
    <div className="min-h-screen bg-dashboard-glow px-4 py-4 lg:px-6">
      <div className="mx-auto grid max-w-[1600px] gap-4 lg:grid-cols-[280px_minmax(0,1fr)]">
        <aside className="panel-dark p-6">
          <p className="text-xs font-semibold uppercase tracking-[0.3em] text-ember-200">
            Igniteyouth
          </p>
          <h1 className="mt-3 font-display text-3xl">Dashboard</h1>
          <p className="mt-3 text-sm leading-6 text-slate-300">
            Igniteyouth
          </p>

          <div className="mt-8 rounded-3xl border border-white/10 bg-white/5 p-4">
            <p className="text-xs uppercase tracking-[0.2em] text-slate-400">Masuk Sebagai</p>
            <p className="mt-2 text-lg font-semibold">{user?.name}</p>
            <p className="text-sm text-slate-300">{formatEnumLabel(user?.role)}</p>
          </div>

          <nav className="mt-8 space-y-6">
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
            className="mt-10 rounded-full border border-white/10 px-4 py-3 text-sm font-semibold text-white transition hover:bg-white/10"
          >
            Keluar
          </button>
        </aside>

        <main className="space-y-6">
          <Outlet />
        </main>
      </div>
    </div>
  );
}
