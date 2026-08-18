import { Link } from 'react-router-dom';

export default function NotFoundPage() {
  return (
    <div className="flex min-h-screen items-center justify-center px-4">
      <div className="panel max-w-lg p-10 text-center">
        <p className="text-xs font-semibold uppercase tracking-[0.3em] text-ember-600">
          Halaman Tidak Ditemukan
        </p>
        <h1 className="mt-4 font-display text-5xl text-slatefire">Halaman ini tidak tersedia.</h1>
        <p className="mt-4 text-sm leading-7 text-slate-500">
          Halaman yang Anda minta bukan bagian dari ruang kerja admin Igniteyouth.
        </p>
        <Link
          to="/dashboard"
          className="mt-8 inline-flex rounded-full bg-slatefire px-5 py-3 text-sm font-semibold text-white"
        >
          Kembali ke Dasbor
        </Link>
      </div>
    </div>
  );
}
