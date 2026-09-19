import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { api, getErrorMessage } from '../../api/client';
import { useLoad, type Page, type Person, type Mark } from '../../api/unified';
import { useAuth } from '../../auth/AuthContext';
import { PersonForm, RegionField } from '../../components/JemaatPicker';
import {
  InlineError,
  InputField,
  LoadingState,
  PageHeader,
  PrimaryButton,
  SectionCard,
  SecondaryButton,
} from '../../components/ui';
export default function JemaatPage() {
  const { id } = useParams();
  const { hasAbility, user } = useAuth();
  const canWrite = hasAbility('manage-jemaat');
  const [search, setSearch] = useState('');
  const [query, setQuery] = useState('');
  const [page, setPage] = useState(1);
  const [archived, setArchived] = useState(false);
  const [editing, setEditing] = useState(false);
  const [notice, setNotice] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [target, setTarget] = useState('');
  const [confirmTransfer, setConfirmTransfer] = useState(false);
  const [busy, setBusy] = useState(false);
  useEffect(() => {
    const t = setTimeout(() => {
      setQuery(search);
      setPage(1);
    }, 250);
    return () => clearTimeout(t);
  }, [search]);
  useEffect(() => {
    setEditing(false);
    setError(null);
    setNotice('');
  }, [id]);
  const list = useLoad<Page<Person>>(
    !id
      ? `/jemaat?search=${encodeURIComponent(query)}&page=${page}&archived=${archived ? 1 : 0}`
      : null,
  );
  const profile = useLoad<{
    data: Person;
    attendance: Mark[];
    first_recorded: string | null;
  }>(id ? `/jemaat/${id}` : null);
  const person = profile.data?.data;
  async function action(url: string, method: 'post' | 'delete', body = {}) {
    setBusy(true);
    setError(null);
    try {
      await api[method](url, body);
      setNotice('Perubahan tersimpan.');
      list.reload();
      profile.reload();
    } catch (e) {
      setError(getErrorMessage(e));
    } finally {
      setBusy(false);
    }
  }
  return (
    <div className="space-y-6">
      <PageHeader
        title={person?.nama ?? 'Data Jemaat'}
        subtitle="Satu profil untuk pelayanan, pemuridan, dan kehadiran ibadah."
        action={
          canWrite &&
          !person?.deleted_at && (
            <PrimaryButton onClick={() => setEditing((v) => !v)}>
              {editing
                ? 'Tutup formulir'
                : id
                  ? 'Ubah identitas'
                  : 'Tambah Jemaat'}
            </PrimaryButton>
          )
        }
      />
      {id && (
        <Link
          to="/jemaat"
          className="inline-block text-sm font-semibold text-ember-600"
        >
          ← Semua Jemaat
        </Link>
      )}
      <InlineError message={error || list.error || profile.error} />
      {notice && (
        <p role="status" className="rounded-2xl bg-emerald-50 p-4">
          {notice}
        </p>
      )}
      {editing && (
        <SectionCard>
          <PersonForm
            key={id ?? 'new'}
            initial={person}
            onCancel={() => setEditing(false)}
            onSaved={(v) => {
              setEditing(false);
              setNotice(
                v.status === 'pending'
                  ? 'Menunggu verifikasi superadmin. Pendaftaran telah disimpan.'
                  : 'Data jemaat tersimpan.',
              );
              list.reload();
              profile.reload();
            }}
          />
        </SectionCard>
      )}
      {!id && (
        <>
          <SectionCard>
            <div className="flex flex-wrap items-end gap-4">
              <div className="flex-1">
                <InputField
                  label="Cari Jemaat"
                  value={search}
                  onChange={(e) => setSearch(e.target.value)}
                  placeholder="Nama, panggilan, atau WhatsApp"
                />
              </div>
              <label className="flex min-h-12 items-center gap-2">
                <input
                  type="checkbox"
                  checked={archived}
                  onChange={(e) => {
                    setArchived(e.target.checked);
                    setPage(1);
                  }}
                />
                Arsip
              </label>
            </div>
          </SectionCard>
          {list.loading ? (
            <LoadingState label="Memuat jemaat…" />
          ) : (
            <SectionCard>
              <div className="divide-y divide-slate-100">
                {list.data?.data.map((p) => (
                  <div
                    key={p.id}
                    className="flex flex-wrap items-center justify-between gap-3 py-4"
                  >
                    <div>
                      <Link
                        to={`/jemaat/${p.id}`}
                        className="font-bold text-ember-600"
                      >
                        {p.nama}
                      </Link>
                      <p className="mt-1 text-sm text-slate-500">
                        #{p.id} · {p.wilayah?.nama} ·{' '}
                        {p.nama_panggilan ||
                          p.tanggal_lahir ||
                          'Identitas dapat dilengkapi'}
                      </p>
                    </div>
                    <div className="text-sm text-slate-500">
                      {p.membership?.blesscomn?.nama_blesscomn ||
                        'Belum bergabung di Blesscomn'}
                      {archived && canWrite && (
                        <SecondaryButton
                          disabled={busy}
                          onClick={() =>
                            action(`/jemaat/${p.id}/restore`, 'post')
                          }
                        >
                          Pulihkan
                        </SecondaryButton>
                      )}
                    </div>
                  </div>
                ))}
                {!list.data?.data.length && (
                  <p className="py-6 text-center text-slate-500">
                    Belum ada jemaat pada daftar ini.
                  </p>
                )}
              </div>
              <div className="mt-4 flex items-center justify-between">
                <SecondaryButton
                  disabled={page <= 1}
                  onClick={() => setPage((v) => v - 1)}
                >
                  Sebelumnya
                </SecondaryButton>
                <span className="text-sm">
                  {page} / {list.data?.last_page ?? 1} · {list.data?.total ?? 0}{' '}
                  jemaat
                </span>
                <SecondaryButton
                  disabled={page >= (list.data?.last_page ?? 1)}
                  onClick={() => setPage((v) => v + 1)}
                >
                  Berikutnya
                </SecondaryButton>
              </div>
            </SectionCard>
          )}
        </>
      )}
      {id && profile.loading && <LoadingState label="Memuat profil…" />}
      {id && person && (
        <>
          <div className="grid gap-4 md:grid-cols-2">
            <SectionCard>
              <h2 className="font-display text-2xl">Identitas</h2>
              <dl className="mt-4 space-y-3">
                {[
                  ['Nama panggilan', person.nama_panggilan],
                  ['WhatsApp', person.nomor_wa],
                  ['Email', person.email],
                  ['Jenis kelamin', person.jenis_kelamin],
                  ['Tanggal lahir', person.tanggal_lahir],
                ].map(([label, value]) => (
                  <div key={label}>
                    <dt className="text-xs text-slate-500">{label}</dt>
                    <dd>{value || 'Belum diisi'}</dd>
                  </div>
                ))}
              </dl>
            </SectionCard>
            <SectionCard>
              <h2 className="font-display text-2xl">Domisili</h2>
              <p className="mt-4">
                {person.postal_location
                  ? `${person.postal_location.kelurahan_desa}, ${person.postal_location.kecamatan}, ${person.postal_location.kota_kabupaten}, ${person.postal_location.provinsi}`
                  : 'Lokasi belum lengkap'}
              </p>
              <p className="mt-2 text-sm">
                Kode pos: {person.kode_pos || 'Belum diisi'}
              </p>
              <p className="mt-2 text-sm">{person.alamat_lengkap}</p>
              <h3 className="mt-6 font-semibold">Wilayah Pelayanan</h3>
              <p>{person.wilayah?.nama}</p>
            </SectionCard>
            <SectionCard>
              <h2 className="font-display text-2xl">Blesscomn</h2>
              <p className="mt-4">
                {person.membership?.blesscomn?.nama_blesscomn ||
                  'Belum bergabung'}{' '}
                {person.membership && `· ${person.membership.peran}`}
              </p>
              {person.membership && (
                <Link
                  className="mt-3 inline-block text-ember-600"
                  to={`/blesscomns/${person.membership.blesscomn_id}/members`}
                >
                  Lihat keanggotaan →
                </Link>
              )}
              <p className="mt-3 text-sm text-slate-500">
                Kelola penugasan melalui bagian Blesscomn.
              </p>
            </SectionCard>
            <SectionCard>
              <h2 className="font-display text-2xl">Pemuridan</h2>
              <p className="mt-4">
                Pembimbing utama:{' '}
                {person.mentorship?.mentor ? (
                  <Link
                    className="text-ember-600"
                    to={`/jemaat/${person.mentorship.mentor.id}`}
                  >
                    {person.mentorship.mentor.nama}
                  </Link>
                ) : (
                  'Belum ditugaskan'
                )}
              </p>
              <div className="mt-3 flex gap-4">
                {person.pembimbing && (
                  <Link
                    className="text-ember-600"
                    to={`/pembimbing/${person.pembimbing.id}/edit`}
                  >
                    Peran Pembimbing
                  </Link>
                )}
                {person.anak_pa && (
                  <Link
                    className="text-ember-600"
                    to={`/anak-pa/${person.anak_pa.id}/edit`}
                  >
                    Peran Anak PA
                  </Link>
                )}
              </div>
              {person.disciples?.map(
                (d) =>
                  d.jemaat && (
                    <p key={d.id} className="mt-2 text-sm">
                      <Link to={`/jemaat/${d.jemaat.id}`}>
                        Membimbing: {d.jemaat.nama}
                      </Link>
                    </p>
                  ),
              )}
            </SectionCard>
          </div>
          <SectionCard>
            <h2 className="font-display text-2xl">Riwayat Ignite Service</h2>
            <p className="mt-2 text-sm text-slate-500">
              Pertama tercatat:{' '}
              {profile.data?.first_recorded ?? 'Belum ada catatan'}. Ini bukan
              penanda kunjungan pertama.
            </p>
            <div className="mt-4 flex flex-wrap gap-3">
              {profile.data?.attendance.map((a) => (
                <Link
                  key={a.id}
                  to={`/ignite?date=${a.session?.tanggal}`}
                  className="rounded-full bg-emerald-50 px-4 py-3 text-sm"
                >
                  {a.session?.tanggal} · Hadir
                </Link>
              ))}
              {!profile.data?.attendance.length && (
                <p>Belum ada kehadiran tercatat.</p>
              )}
            </div>
          </SectionCard>
          {canWrite && (
            <SectionCard>
              <details>
                <summary className="cursor-pointer py-2 font-semibold">
                  Pengaturan profil
                </summary>
                <p className="my-3 text-sm">
                  Arsipkan setelah mengakhiri keanggotaan dan peran aktif.
                  Riwayat tetap tersimpan.
                </p>
                <SecondaryButton
                  disabled={busy}
                  onClick={() => action(`/jemaat/${id}`, 'delete')}
                >
                  Arsipkan Jemaat
                </SecondaryButton>
                {user?.role === 'super_admin' && (
                  <div className="mt-6 space-y-3">
                    <RegionField value={target} onChange={setTarget} />
                    <label className="flex gap-2 text-sm">
                      <input
                        type="checkbox"
                        checked={confirmTransfer}
                        onChange={(e) => setConfirmTransfer(e.target.checked)}
                      />
                      Saya menyetujui perpindahan wilayah dan mengakhiri semua
                      penugasan Blesscomn serta hubungan PA aktif.
                    </label>
                    <PrimaryButton
                      disabled={!target || !confirmTransfer || busy}
                      onClick={() =>
                        action(`/jemaat/${id}/transfer`, 'post', {
                          wilayah_id: Number(target),
                          end_affiliations: true,
                        })
                      }
                    >
                      Pindahkan Wilayah
                    </PrimaryButton>
                  </div>
                )}
              </details>
            </SectionCard>
          )}
        </>
      )}
    </div>
  );
}
