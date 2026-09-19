import { FormEvent, useEffect, useState } from 'react';
import { api, getErrorMessage } from '../api/client';
import {
  useLoad,
  todayJakarta,
  type Person,
  type Page,
  type Postal,
  type Intake,
} from '../api/unified';
import { useAuth } from '../auth/AuthContext';
import {
  InputField,
  SelectField,
  PrimaryButton,
  SecondaryButton,
  InlineError,
} from './ui';
import type { Wilayah } from '../types';

export function RegionField({
  value,
  onChange,
  all = false,
  global = false,
  disabled = false,
}: {
  value: string;
  onChange: (v: string) => void;
  all?: boolean;
  global?: boolean;
  disabled?: boolean;
}) {
  const { user } = useAuth();
  const { data, error } = useLoad<{ data: Wilayah[] }>('/wilayahs');
  const regions =
    data?.data?.filter(
      (w) =>
        global || user?.role === 'super_admin' || w.id === user?.wilayah_id,
    ) ?? [];
  return (
    <div>
      <SelectField
        required={!all}
        disabled={disabled}
        label="Wilayah Pelayanan"
        value={value}
        onChange={(e) => onChange(e.target.value)}
        options={[
          {
            label: all ? 'Semua wilayah' : 'Pilih wilayah',
            value: '',
          },
          ...regions.map((w) => ({ label: w.nama, value: w.id })),
        ]}
      />
      <InlineError message={error} />
    </div>
  );
}
export function PersonForm({
  initial,
  onSaved,
  onCancel,
  submitLabel = 'Simpan Jemaat',
  regionId,
}: {
  initial?: Person;
  regionId?: number;
  onSaved: (v: Intake) => void | Promise<void>;
  onCancel: () => void;
  submitLabel?: string;
}) {
  const { user } = useAuth();
  const [form, setForm] = useState({
    nama: initial?.nama ?? '',
    wilayah_id: String(
      initial?.wilayah_id ?? regionId ?? user?.wilayah_id ?? '',
    ),
    nama_panggilan: initial?.nama_panggilan ?? '',
    email: initial?.email ?? '',
    nomor_wa: initial?.nomor_wa ?? '',
    jenis_kelamin: initial?.jenis_kelamin ?? '',
    tanggal_lahir: initial?.tanggal_lahir ?? '',
    kode_pos: initial?.kode_pos ?? '',
    postal_location_id: String(initial?.postal_location_id ?? ''),
    alamat_lengkap: initial?.alamat_lengkap ?? '',
  });
  const [requestId] = useState(() => crypto.randomUUID());
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [matches, setMatches] = useState<Person[] | null>(null);
  const locations = useLoad<{ data: Postal[] }>(
    /^\d{5}$/.test(form.kode_pos) ? `/postal?kode_pos=${form.kode_pos}` : null,
  );
  const change = (key: keyof typeof form, value: string) => {
    setForm((f) => ({
      ...f,
      [key]: value,
      ...(key === 'kode_pos' ? { postal_location_id: '' } : {}),
    }));
    setMatches(null);
  };
  const save = async (distinct = false) => {
    setBusy(true);
    setError(null);
    try {
      const payload = Object.fromEntries(
        Object.entries(form).map(([k, v]) => [k, v === '' ? null : v]),
      );
      if (!initial && !distinct) {
        const response = await api.get<{
          data: Person[];
          has_private_matches: boolean;
        }>('/jemaat/matches', { params: form });
        if (response.data.data.length && !response.data.has_private_matches) {
          setMatches(response.data.data);
          return;
        }
      }
      const response = initial
        ? await api.put<Intake>(`/jemaat/${initial.id}`, payload)
        : await api.post<Intake>('/jemaat', {
            ...payload,
            request_id: requestId,
            confirm_distinct: distinct,
          });
      await onSaved({
        ...response.data,
        status: response.data.status ?? 'created',
      });
    } catch (e) {
      setError(getErrorMessage(e));
    } finally {
      setBusy(false);
    }
  };
  return (
    <form
      onSubmit={(e: FormEvent) => {
        e.preventDefault();
        void save();
      }}
      className="space-y-5"
    >
      <InlineError message={error} />
      <div className="grid gap-4 sm:grid-cols-2">
        <InputField
          autoFocus
          required
          label="Nama lengkap"
          value={form.nama}
          onChange={(e) => change('nama', e.target.value)}
        />
        <RegionField
          disabled={!!initial}
          value={form.wilayah_id}
          onChange={(v) => change('wilayah_id', v)}
        />
      </div>
      <p className="text-sm text-slate-500">
        Cukup nama dan wilayah untuk mulai. Informasi lainnya dapat dilengkapi
        nanti.
      </p>
      <details
        open={initial ? true : undefined}
        className="rounded-2xl border border-slate-200 p-4"
      >
        <summary className="cursor-pointer py-2 font-semibold">
          Lengkapi informasi (opsional)
        </summary>
        <div className="mt-4 grid gap-4 sm:grid-cols-2">
          <InputField
            label="Nama panggilan"
            value={form.nama_panggilan}
            onChange={(e) => change('nama_panggilan', e.target.value)}
          />
          <InputField
            label="Nomor WhatsApp"
            type="tel"
            value={form.nomor_wa}
            onChange={(e) => change('nomor_wa', e.target.value)}
          />
          <InputField
            label="Email"
            type="email"
            value={form.email}
            onChange={(e) => change('email', e.target.value)}
          />
          <SelectField
            label="Jenis kelamin"
            value={form.jenis_kelamin}
            onChange={(e) => change('jenis_kelamin', e.target.value)}
            options={[
              { label: 'Belum diisi', value: '' },
              { label: 'Pria', value: 'pria' },
              { label: 'Wanita', value: 'wanita' },
            ]}
          />
          <InputField
            label="Tanggal lahir"
            type="date"
            max={todayJakarta()}
            value={form.tanggal_lahir}
            onChange={(e) => change('tanggal_lahir', e.target.value)}
          />
          <InputField
            label="Kode pos"
            inputMode="numeric"
            pattern="[0-9]{5}"
            maxLength={5}
            value={form.kode_pos}
            onChange={(e) => change('kode_pos', e.target.value)}
          />
          <div className="sm:col-span-2">
            <SelectField
              label="Kelurahan / Desa sesuai kode pos"
              value={form.postal_location_id}
              onChange={(e) => change('postal_location_id', e.target.value)}
              options={[
                { label: 'Belum dipilih', value: '' },
                ...(locations.data?.data ?? []).map((p) => ({
                  value: p.id,
                  label: `${p.kelurahan_desa}, ${p.kecamatan}, ${p.kota_kabupaten}, ${p.provinsi}`,
                })),
              ]}
            />
            {form.kode_pos.length === 5 &&
              !locations.loading &&
              !locations.data?.data.length && (
                <p className="mt-2 text-sm text-slate-500">
                  Referensi belum tersedia. Kode pos tetap dapat disimpan tanpa
                  lokasi.
                </p>
              )}
            <InlineError message={locations.error} />
          </div>
          <div className="sm:col-span-2">
            <InputField
              label="Alamat lengkap (opsional)"
              value={form.alamat_lengkap}
              onChange={(e) => change('alamat_lengkap', e.target.value)}
            />
          </div>
        </div>
      </details>
      {matches && (
        <div className="rounded-2xl bg-amber-50 p-4">
          <p className="font-semibold">Periksa jemaat yang mungkin sama</p>
          <p className="my-2 text-sm">
            Nama atau kontak yang sama belum tentu orang yang sama.
          </p>
          {matches.map((p) => (
            <div
              key={p.id}
              className="my-2 flex flex-wrap items-center justify-between gap-2"
            >
              <span>
                {p.nama} · #{p.id} ·{' '}
                {p.nomor_wa || p.tanggal_lahir || 'Detail belum lengkap'}{' '}
                {p.deleted_at && '(diarsipkan)'}
              </span>
              <SecondaryButton
                type="button"
                disabled={!!p.deleted_at || busy}
                onClick={() => onSaved({ status: 'created', data: p })}
              >
                Gunakan Jemaat yang Sudah Ada
              </SecondaryButton>
            </div>
          ))}
          <SecondaryButton
            type="button"
            disabled={busy}
            onClick={() => void save(true)}
          >
            Saya pastikan ini orang berbeda
          </SecondaryButton>
        </div>
      )}
      <div className="flex flex-wrap justify-end gap-3">
        <SecondaryButton type="button" onClick={onCancel} disabled={busy}>
          Batal
        </SecondaryButton>
        <PrimaryButton type="submit" disabled={busy}>
          {busy ? 'Menyimpan…' : submitLabel}
        </PrimaryButton>
      </div>
    </form>
  );
}
export function JemaatPicker({
  value,
  onSelect,
  region,
  onPending,
  submitLabel,
}: {
  value?: Person | null;
  onSelect: (p: Person) => void | Promise<void>;
  region?: number;
  onPending?: (v: Intake) => void | Promise<void>;
  submitLabel?: string;
}) {
  const { hasAbility } = useAuth();
  const [search, setSearch] = useState('');
  const [query, setQuery] = useState('');
  const [adding, setAdding] = useState(false);
  const [notice, setNotice] = useState('');
  useEffect(() => {
    const t = setTimeout(() => setQuery(search), 250);
    return () => clearTimeout(t);
  }, [search]);
  const { data, error, loading, reload } = useLoad<Page<Person>>(
    `/jemaat?per_page=12&search=${encodeURIComponent(query)}${region ? `&wilayah_id=${region}` : ''}`,
  );
  return (
    <div className="space-y-4">
      {adding ? (
        <PersonForm
          regionId={region}
          submitLabel={submitLabel}
          onCancel={() => setAdding(false)}
          onSaved={async (v) => {
            setAdding(false);
            reload();
            if (v.status === 'pending') {
              setNotice(
                'Menunggu verifikasi superadmin. Identitas ini belum dapat ditugaskan ke kelompok.',
              );
              await onPending?.(v);
            } else {
              setNotice('');
              await onSelect(v.data as Person);
            }
          }}
        />
      ) : (
        <>
          {value && (
            <p className="rounded-2xl bg-emerald-50 p-3 font-semibold">
              Dipilih: {value.nama} · #{value.id}
            </p>
          )}
          <InputField
            label="Cari Jemaat"
            placeholder="Cari nama, panggilan, atau WhatsApp"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
          />
          <InlineError message={error} />
          <div
            className="max-h-64 overflow-y-auto rounded-2xl border border-slate-200"
            aria-busy={loading}
          >
            {loading ? (
              <p className="p-4">Mencari…</p>
            ) : (
              data?.data.map((p) => (
                <button
                  type="button"
                  key={p.id}
                  onClick={() => {
                    setNotice('');
                    void onSelect(p);
                  }}
                  className="flex w-full flex-col border-b border-slate-100 p-3 text-left hover:bg-ember-50 focus:bg-ember-50"
                >
                  <strong>
                    {p.nama} {p.nama_panggilan && `(${p.nama_panggilan})`}
                  </strong>
                  <span className="text-xs text-slate-500">
                    #{p.id} · {p.wilayah?.nama} ·{' '}
                    {p.tanggal_lahir || p.nomor_wa || 'Detail belum lengkap'}
                  </span>
                </button>
              ))
            )}
            {!loading && !data?.data.length && (
              <p className="p-4 text-sm">
                Belum ada hasil. Coba kata lain atau tambahkan jemaat.
              </p>
            )}
          </div>
          {hasAbility('manage-jemaat') && (
            <SecondaryButton type="button" onClick={() => setAdding(true)}>
              Tambah Jemaat
            </SecondaryButton>
          )}
        </>
      )}
      {notice && (
        <p role="status" className="rounded-2xl bg-amber-50 p-4 text-sm">
          {notice}
        </p>
      )}
    </div>
  );
}
