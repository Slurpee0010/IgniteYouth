import { FormEvent, useState } from 'react';
import { Navigate } from 'react-router-dom';
import { useAuth } from '../auth/AuthContext';
import { getErrorMessage } from '../api/client';
import { InlineError, InputField, PrimaryButton } from '../components/ui';

export default function LoginPage() {
  const { user, login } = useAuth();
  const [form, setForm] = useState({
    email: 'superadmin@igniteyouth.test',
    password: 'password',
  });
  const [error, setError] = useState<string | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  if (user) {
    return <Navigate to="/dashboard" replace />;
  }

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setError(null);
    setIsSubmitting(true);

    try {
      await login(form);
    } catch (loginError) {
      setError(getErrorMessage(loginError));
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="min-h-screen bg-dashboard-glow px-4 py-8 lg:px-8">
      <div className="mx-auto grid max-w-6xl gap-6 lg:grid-cols-[1.1fr_0.9fr]">
        <section className="panel-dark flex min-h-[420px] flex-col justify-between p-8 lg:p-10">
          <div>
            <p className="text-xs font-semibold uppercase tracking-[0.3em] text-ember-200">
              Platform Admin Internal
            </p>
            <h1 className="mt-4 max-w-xl font-display text-5xl leading-tight text-white">
              Operasional komunitas Igniteyouth dengan kejelasan yang siap diaudit.
            </h1>
            <p className="mt-5 max-w-xl text-base leading-7 text-slate-300">
              Pantau pertumbuhan Blesscomn, ritme kehadiran, riwayat split, dan kesehatan komunitas dari satu pusat kendali yang fokus.
            </p>
          </div>
          <div className="grid gap-4 sm:grid-cols-3">
            {[
              ['Blesscomn', 'Data master dengan pemulihan hapus sementara'],
              ['Kehadiran', 'Total dihitung otomatis dan pencegahan duplikasi'],
              ['Laporan', 'Wawasan split, kesehatan aktivitas, dan tren'],
            ].map(([title, text]) => (
              <div key={title} className="rounded-3xl border border-white/10 bg-white/5 p-4">
                <p className="font-semibold text-white">{title}</p>
                <p className="mt-2 text-sm leading-6 text-slate-300">{text}</p>
              </div>
            ))}
          </div>
        </section>

        <section className="panel p-8 lg:p-10">
          <p className="text-xs font-semibold uppercase tracking-[0.3em] text-ember-600">
            Akses Aman
          </p>
          <h2 className="mt-3 font-display text-4xl text-slatefire">Selamat Datang Kembali</h2>
          <p className="mt-3 text-sm leading-6 text-slate-500">
            Gunakan salah satu akun demo hasil seed atau ganti kredensial setelah proses migrasi dan seed pertama selesai.
          </p>

          <form className="mt-8 space-y-5" onSubmit={handleSubmit}>
            <InlineError message={error} />
            <InputField
              label="Email"
              type="email"
              value={form.email}
              onChange={(event) =>
                setForm((current) => ({ ...current, email: event.target.value }))
              }
            />
            <InputField
              label="Password"
              type="password"
              value={form.password}
              onChange={(event) =>
                setForm((current) => ({ ...current, password: event.target.value }))
              }
            />
            <PrimaryButton
              type="submit"
              disabled={isSubmitting}
              className="w-full justify-center"
            >
              {isSubmitting ? 'Sedang masuk...' : 'Masuk'}
            </PrimaryButton>
          </form>

          <div className="mt-8 rounded-3xl border border-ember-100 bg-ember-50 px-5 py-4 text-sm text-ember-700">
            Akun demo bawaan: <span className="font-semibold">superadmin@igniteyouth.test</span> /{' '}
            <span className="font-semibold">password</span>
          </div>
        </section>
      </div>
    </div>
  );
}
