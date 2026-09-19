import { useState } from 'react';
import { Link } from 'react-router-dom';
import { api, getErrorMessage } from '../../api/client';
import { useLoad, type Pending, type Person } from '../../api/unified';
import { JemaatPicker } from '../../components/JemaatPicker';
import {
  InlineError,
  PageHeader,
  SectionCard,
  PrimaryButton,
  SecondaryButton,
  LoadingState,
} from '../../components/ui';
export default function VerificationPage() {
  const pending = useLoad<{ data: Pending[] }>('/ignite/pending');
  const [error, setError] = useState<string | null>(null);
  const [selected, setSelected] = useState<Record<number, Person | null>>({});
  const [review, setReview] = useState<number | null>(null);
  const [confirmed, setConfirmed] = useState(false);
  const [busy, setBusy] = useState(false);
  async function resolve(p: Pending) {
    setBusy(true);
    setError(null);
    try {
      await api.post(`/ignite/pending/${p.id}/resolve`, {
        jemaat_id: selected[p.id]?.id ?? null,
        confirmed,
      });
      setReview(null);
      setConfirmed(false);
      pending.reload();
    } catch (e) {
      setError(getErrorMessage(e));
    } finally {
      setBusy(false);
    }
  }
  return (
    <div className="space-y-6">
      <PageHeader
        title="Verifikasi Jemaat"
        subtitle="Tinjau kemungkinan identitas ganda. Wilayah pemilik identitas yang sudah ada tetap dipertahankan."
      />
      <InlineError message={error || pending.error} />
      {pending.loading && <LoadingState label="Memuat pendaftaran…" />}
      {!pending.loading && !pending.data?.data.length && (
        <SectionCard>Semua pendaftaran sudah ditinjau.</SectionCard>
      )}
      {pending.data?.data.map((p) => (
        <SectionCard key={p.id}>
          <div className="flex flex-wrap justify-between gap-3">
            <div>
              <h2 className="font-display text-2xl">{p.profile.nama}</h2>
              <p className="mt-2 text-sm text-slate-500">
                Wilayah #{p.profile.wilayah_id} ·{' '}
                {p.profile.nomor_wa || 'Kontak belum diisi'} · {p.profile.email}
              </p>
            </div>
            <SecondaryButton
              onClick={() => {
                setReview(review === p.id ? null : p.id);
                setConfirmed(false);
              }}
            >
              Tinjau
            </SecondaryButton>
          </div>
          {review === p.id && (
            <div className="mt-4 space-y-4">
              <p className="font-semibold">Kemungkinan cocok</p>
              {p.candidates?.map((c) => (
                <div
                  key={c.id}
                  className="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-dawn p-3"
                >
                  <div>
                    <Link
                      className="font-semibold text-ember-600"
                      to={`/jemaat/${c.id}`}
                    >
                      {c.nama} · #{c.id}
                    </Link>
                    <p className="text-sm">
                      {c.wilayah?.nama} · {c.nomor_wa} · {c.email} ·{' '}
                      {c.tanggal_lahir}
                      {c.deleted_at && ' · Arsip'}
                    </p>
                  </div>
                  <SecondaryButton
                    disabled={!!c.deleted_at}
                    onClick={() =>
                      setSelected((s) => ({
                        ...s,
                        [p.id]: c,
                      }))
                    }
                  >
                    Gunakan identitas ini
                  </SecondaryButton>
                </div>
              ))}
              <details>
                <summary className="cursor-pointer py-2">
                  Cari identitas lain
                </summary>
                <JemaatPicker
                  onSelect={(person) =>
                    setSelected((s) => ({
                      ...s,
                      [p.id]: person,
                    }))
                  }
                />
              </details>
              <SecondaryButton
                onClick={() => setSelected((s) => ({ ...s, [p.id]: null }))}
              >
                Setujui sebagai orang berbeda
              </SecondaryButton>
              <p className="rounded-xl bg-amber-50 p-3">
                Hasil:{' '}
                {selected[p.id]
                  ? `Gabungkan catatan ke ${selected[p.id]?.nama} (#${selected[p.id]?.id}). Wilayah tetap.`
                  : 'Buat identitas jemaat baru di wilayah pendaftaran.'}
              </p>
              <label className="flex gap-2 text-sm">
                <input
                  type="checkbox"
                  checked={confirmed}
                  onChange={(e) => setConfirmed(e.target.checked)}
                />
                Saya telah memeriksa identitas dan menyetujui hasil ini.
              </label>
              <PrimaryButton
                disabled={!confirmed || busy}
                onClick={() => resolve(p)}
              >
                Selesaikan verifikasi
              </PrimaryButton>
            </div>
          )}
        </SectionCard>
      ))}
    </div>
  );
}
