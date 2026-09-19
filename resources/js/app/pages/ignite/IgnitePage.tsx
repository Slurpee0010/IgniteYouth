import { useEffect, useState } from 'react';
import { Link, useSearchParams } from 'react-router-dom';
import { api, getErrorMessage } from '../../api/client';
import {
  useLoad,
  todayJakarta,
  type Roster,
  type Service,
  type Page,
  type Person,
  type Pending,
  type Mark,
} from '../../api/unified';
import { useAuth } from '../../auth/AuthContext';
import { JemaatPicker, RegionField } from '../../components/JemaatPicker';
import {
  InlineError,
  InputField,
  LoadingState,
  PageHeader,
  PrimaryButton,
  SectionCard,
  SecondaryButton,
  SelectField,
} from '../../components/ui';
export default function IgnitePage() {
  const { user, hasAbility } = useAuth();
  const write = hasAbility('manage-ignite');
  const [params] = useSearchParams();
  const [date, setDate] = useState(params.get('date') ?? todayJakarta());
  const [session, setSession] = useState<Service | null>(null);
  const [region, setRegion] = useState(String(user?.wilayah_id ?? ''));
  const [retryIntent, setRetryIntent] = useState<Record<string, boolean>>({});
  const [search, setSearch] = useState('');
  const [filter, setFilter] = useState('semua');
  const [page, setPage] = useState(1);
  const [adding, setAdding] = useState(false);
  const [sessionName, setSessionName] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [states, setStates] = useState<Record<string, string>>({});
  const sessions = useLoad<Page<Service>>('/ignite/sessions');
  const selectedDate = useLoad<Page<Service>>(
    `/ignite/sessions?tanggal=${date}`,
  );
  useEffect(() => {
    setSession(selectedDate.data?.data[0] ?? null);
    setPage(1);
    setStates({});
  }, [selectedDate.data]);
  useEffect(() => {
    setSession(null);
  }, [date]);
  const roster = useLoad<Roster>(
    session
      ? `/ignite/sessions/${session.id}/roster?wilayah_id=${region}&search=${encodeURIComponent(search)}&filter=${filter}&page=${page}`
      : null,
  );
  async function open() {
    setBusy(true);
    setError(null);
    try {
      const r = await api.post<{ data: Service }>('/ignite/sessions', {
        tanggal: date,
        wilayah_id: region ? Number(region) : null,
      });
      setSession(r.data.data);
    } catch (e) {
      setError(getErrorMessage(e));
    } finally {
      setBusy(false);
    }
  }
  async function mark(
    person: Person | Pending,
    pending = false,
    explicit?: boolean,
  ) {
    if (!session) return;
    const key = `${pending ? 'p' : 'j'}${person.id}`;
    let old = pending
      ? ((person as Pending).attendance ??
        roster.data?.pending.find((p) => p.id === person.id)?.attendance)
      : (person as Person).attendances?.[0];
    const desired = explicit ?? !old?.hadir;
    setRetryIntent((s) => ({ ...s, [key]: desired }));
    setError(null);
    setStates((s) => ({ ...s, [key]: 'Menyimpan…' }));
    try {
      if (explicit !== undefined && !pending) {
        const latest = await api.get<{ data: Mark | null }>(
          `/ignite/sessions/${session.id}/attendance/${person.id}`,
        );
        old = latest.data.data ?? undefined;
      }
      await api.put(
        `/ignite/sessions/${session.id}/${pending ? 'pending' : 'attendance'}`,
        {
          [pending ? 'pending_registration_id' : 'jemaat_id']: person.id,
          hadir: desired,
          version: old?.version ?? 0,
        },
      );
      setStates((s) => ({ ...s, [key]: 'Tersimpan' }));
      roster.reload();
      return true;
    } catch (e) {
      setError(getErrorMessage(e));
      setStates((s) => ({ ...s, [key]: getErrorMessage(e) }));
      roster.reload();
      return false;
    }
  }
  async function complete() {
    if (!session || !roster.data?.submission) return;
    setBusy(true);
    setError(null);
    try {
      await api.post(`/ignite/sessions/${session.id}/complete`, {
        wilayah_id: Number(region),
        revision: roster.data.submission.revision,
      });
      roster.reload();
    } catch (e) {
      setError(getErrorMessage(e));
      roster.reload();
    } finally {
      setBusy(false);
    }
  }
  const saving = Object.values(states).includes('Menyimpan…');
  return (
    <div className="space-y-6">
      <PageHeader
        title="Kehadiran Ibadah"
        subtitle="Ignite Service · Catat siapa yang hadir, satu nama setiap kali."
        action={
          <Link to="/ignite/ringkasan">
            <SecondaryButton>Ringkasan →</SecondaryButton>
          </Link>
        }
      />
      <SectionCard>
        <div className="grid gap-4 sm:grid-cols-3">
          <InputField
            label="Tanggal ibadah (WIB)"
            type="date"
            max={todayJakarta()}
            value={date}
            onChange={(e) => {
              setDate(e.target.value);
              setAdding(false);
            }}
          />
          <RegionField
            all={user?.role === 'super_admin'}
            value={region}
            onChange={(v) => {
              setRegion(v);
              setPage(1);
            }}
          />
          <div className="flex items-end">
            <PrimaryButton disabled={!write || !date || busy} onClick={open}>
              {session ? 'Muat tanggal ini' : 'Buka pencatatan'}
            </PrimaryButton>
          </div>
        </div>
        <p className="mt-3 text-sm text-slate-500">
          Tanggal lampau dapat dikoreksi. Tanggal menggunakan waktu
          Asia/Jakarta.
        </p>
      </SectionCard>
      <InlineError
        message={error || roster.error || sessions.error || selectedDate.error}
      />
      {!session ? (
        <SectionCard>
          <p>
            Belum ada sesi yang dipilih. Buka tanggal untuk mencatat kehadiran.
          </p>
          {sessions.data?.data.map((s) => (
            <SecondaryButton
              key={s.id}
              onClick={() => {
                setDate(s.tanggal);
                setSession(s);
              }}
            >
              {s.tanggal}
            </SecondaryButton>
          ))}
        </SectionCard>
      ) : (
        <>
          <SectionCard>
            {user?.role === 'super_admin' && (
              <details className="mb-4">
                <summary className="cursor-pointer py-2 text-sm">
                  Ubah nama sesi bersama
                </summary>
                <div className="flex flex-wrap items-end gap-3">
                  <InputField
                    label="Nama sesi"
                    value={sessionName}
                    placeholder={session.nama}
                    onChange={(e) => setSessionName(e.target.value)}
                  />
                  <SecondaryButton
                    disabled={!sessionName.trim() || busy}
                    onClick={async () => {
                      setBusy(true);
                      try {
                        const r = await api.patch<{
                          data: Service;
                        }>(`/ignite/sessions/${session.id}`, {
                          nama: sessionName,
                        });
                        setSession(r.data.data);
                        setSessionName('');
                      } catch (e) {
                        setError(getErrorMessage(e));
                      } finally {
                        setBusy(false);
                      }
                    }}
                  >
                    Simpan nama
                  </SecondaryButton>
                </div>
              </details>
            )}
            <div className="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h2 className="font-display text-2xl">{session.nama}</h2>
                <p className="mt-1 text-sm text-slate-500">
                  {date} ·{' '}
                  {roster.data?.submission?.completed_at
                    ? 'Pencatatan wilayah selesai'
                    : 'Pencatatan belum selesai'}
                </p>
              </div>
              {write && (
                <SecondaryButton onClick={() => setAdding((v) => !v)}>
                  {adding ? 'Tutup penambahan' : '+ Tambah / cari jemaat'}
                </SecondaryButton>
              )}
            </div>
            {adding && (
              <div className="mt-5 rounded-2xl bg-dawn p-4">
                <JemaatPicker
                  region={region ? Number(region) : undefined}
                  submitLabel="Simpan & Tandai Hadir"
                  onSelect={async (p) => {
                    if (await mark(p, false, true)) setAdding(false);
                  }}
                  onPending={async (v) => {
                    if (await mark(v.data as Pending, true, true))
                      setAdding(false);
                  }}
                />
              </div>
            )}
            <div className="mt-5 grid gap-4 sm:grid-cols-2">
              <InputField
                label="Cari nama"
                value={search}
                onChange={(e) => {
                  setSearch(e.target.value);
                  setPage(1);
                }}
              />
              <SelectField
                label="Tampilkan"
                value={filter}
                onChange={(e) => {
                  setFilter(e.target.value);
                  setPage(1);
                }}
                options={[
                  { value: 'semua', label: 'Semua' },
                  { value: 'hadir', label: 'Hadir' },
                  { value: 'belum', label: 'Belum ditandai' },
                ]}
              />
            </div>
            <p className="mt-3 text-sm text-slate-500">
              Belum ditandai bukan berarti tidak hadir. Perubahan setelah
              selesai akan membuka kembali pencatatan wilayah.
            </p>
            <div
              className="mt-4 min-h-48 divide-y divide-slate-100"
              aria-busy={roster.loading}
            >
              {!roster.data && roster.loading && (
                <LoadingState label="Memuat daftar…" />
              )}
              {roster.data?.people.data.map((p) => {
                const state = states[`j${p.id}`];
                const present = !!p.attendances?.[0]?.hadir;
                return (
                  <div key={p.id} className="py-3">
                    <label
                      className={`flex min-h-14 cursor-pointer items-center gap-4 rounded-2xl p-3 ${present ? 'bg-emerald-50' : 'hover:bg-slate-50'}`}
                    >
                      <input
                        className="h-6 w-6 accent-emerald-600"
                        type="checkbox"
                        checked={present}
                        disabled={
                          !write || state === 'Menyimpan…' || roster.loading
                        }
                        onChange={() => void mark(p)}
                      />
                      <span className="flex-1">
                        <strong>{p.nama}</strong>
                        <span className="mt-1 block text-xs text-slate-500">
                          {p.wilayah?.nama} · #{p.id}
                          {p.deleted_at ? ' · Arsip' : ''}
                        </span>
                      </span>
                      <span className="text-sm">
                        {present ? 'Hadir' : 'Belum ditandai'}
                      </span>
                    </label>
                    {state && (
                      <p
                        role="status"
                        className={`mt-1 pl-14 text-xs ${state !== 'Tersimpan' && state !== 'Menyimpan…' ? 'text-red-600' : 'text-slate-500'}`}
                      >
                        {state}
                        {state !== 'Tersimpan' && state !== 'Menyimpan…' && (
                          <button
                            type="button"
                            className="ml-2 min-h-11 font-semibold underline"
                            disabled={roster.loading}
                            onClick={() =>
                              void mark(p, false, retryIntent[`j${p.id}`])
                            }
                          >
                            Coba lagi
                          </button>
                        )}
                      </p>
                    )}
                  </div>
                );
              })}
              {roster.data && !roster.data.people.data.length && (
                <p className="p-6 text-center text-slate-500">
                  Tidak ada jemaat sesuai pencarian.
                </p>
              )}
            </div>
            <div className="mt-5 flex justify-between gap-3">
              <SecondaryButton
                disabled={page <= 1 || roster.loading}
                onClick={() => setPage((p) => p - 1)}
              >
                Sebelumnya
              </SecondaryButton>
              <span className="self-center text-sm">
                {page} / {roster.data?.people.last_page ?? 1}
              </span>
              <SecondaryButton
                disabled={
                  page >= (roster.data?.people.last_page ?? 1) || roster.loading
                }
                onClick={() => setPage((p) => p + 1)}
              >
                Berikutnya
              </SecondaryButton>
            </div>
          </SectionCard>
          {!!roster.data?.pending.length && (
            <SectionCard>
              <h2 className="font-display text-2xl">Menunggu verifikasi</h2>
              <p className="my-2 text-sm text-slate-500">
                Kehadiran tersimpan terpisah sampai identitas dikonfirmasi
                superadmin.
              </p>
              {roster.data.pending.map((p) => (
                <label
                  key={p.id}
                  className="flex min-h-14 items-center gap-4 border-b p-3"
                >
                  <input
                    type="checkbox"
                    className="h-6 w-6"
                    checked={!!p.attendance?.hadir}
                    disabled={
                      !write ||
                      states[`p${p.id}`] === 'Menyimpan…' ||
                      roster.loading
                    }
                    onChange={() => void mark(p, true)}
                  />
                  <span>
                    {p.profile.nama}
                    <span
                      role="status"
                      className="block text-xs text-slate-500"
                    >
                      {states[`p${p.id}`] || 'Menunggu verifikasi'}
                    </span>
                  </span>
                </label>
              ))}
            </SectionCard>
          )}
          {write && (
            <SectionCard>
              <div className="flex flex-wrap items-center justify-between gap-4">
                <p className="max-w-md text-sm text-slate-500">
                  Periksa seluruh daftar wilayah sebelum menyelesaikan
                  pencatatan. Pendaftaran menunggu verifikasi ditampilkan
                  terpisah dalam ringkasan.
                </p>
                <PrimaryButton
                  disabled={
                    !region ||
                    !roster.data?.submission ||
                    busy ||
                    saving ||
                    roster.loading
                  }
                  onClick={complete}
                >
                  Selesai mencatat
                </PrimaryButton>
              </div>
            </SectionCard>
          )}
        </>
      )}
    </div>
  );
}
