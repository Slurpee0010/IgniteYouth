import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { api, getErrorMessage } from '../api/client';
import { useLoad, type Person } from '../api/unified';
import type { Buku, PaginatedResponse } from '../types';
import { JemaatPicker } from './JemaatPicker';
import {
  InlineError,
  InputField,
  LoadingState,
  PageHeader,
  PrimaryButton,
  SectionCard,
  SelectField,
} from './ui';
type Role = {
  id: number;
  jemaat_id: number | null;
  mentor_id: number | null;
  buku_id?: number;
  buku_lainnya?: string;
  nama: string;
};
export default function MinistryRoleForm({
  type,
}: {
  type: 'pembimbing' | 'anak-pa';
}) {
  const { id } = useParams();
  const navigate = useNavigate();
  const [person, setPerson] = useState<Person | null>(null);
  const [mentor, setMentor] = useState<Person | null>(null);
  const [book, setBook] = useState('');
  const [other, setOther] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [unmapped, setUnmapped] = useState(false);
  const books = useLoad<PaginatedResponse<Buku>>('/buku?per_page=100');
  useEffect(() => {
    if (!id) return;
    let alive = true;
    setBusy(true);
    api
      .get<{ data: Role }>(`/${type}/${id}`)
      .then(async (r) => {
        if (!r.data.data.jemaat_id) {
          if (alive) setUnmapped(true);
          return;
        }
        const p = await api.get<{ data: Person }>(
          `/jemaat/${r.data.data.jemaat_id}`,
        );
        if (alive) {
          setPerson(p.data.data);
          setMentor(p.data.data.mentorship?.mentor ?? null);
          setBook(
            r.data.data.buku_lainnya
              ? 'lainnya'
              : String(r.data.data.buku_id ?? ''),
          );
          setOther(r.data.data.buku_lainnya ?? '');
        }
      })
      .catch((e) => {
        if (alive) setError(getErrorMessage(e));
      })
      .finally(() => {
        if (alive) setBusy(false);
      });
    return () => {
      alive = false;
    };
  }, [id, type]);
  async function save() {
    if (!person) return;
    setBusy(true);
    setError(null);
    try {
      const payload = {
        jemaat_id: person.id,
        mentor_id: mentor?.id ?? null,
        buku_id: book || null,
        buku_lainnya: other || null,
      };
      if (id) await api.put(`/${type}/${id}`, payload);
      else await api.post(`/${type}`, payload);
      navigate(`/${type}`);
    } catch (e) {
      setError(getErrorMessage(e));
    } finally {
      setBusy(false);
    }
  }
  return (
    <div className="space-y-6">
      <PageHeader
        title={`${id ? 'Ubah' : 'Tambah'} ${type === 'pembimbing' ? 'Pembimbing' : 'Anak PA'}`}
        subtitle="Pilih identitas Jemaat yang sudah ada, lalu atur hubungan pemuridan dan buku yang dipakai."
      />
      <InlineError message={error || books.error} />
      {busy && !person && <LoadingState label="Memuat peran…" />}
      {unmapped ? (
        <SectionCard>
          Profil lama ini belum dipetakan ke Data Jemaat. Minta superadmin
          menyelesaikan peninjauan migrasi sebelum mengubahnya.
        </SectionCard>
      ) : (
        <>
          <SectionCard>
            <h2 className="mb-4 font-display text-2xl">Identitas Jemaat</h2>
            {id && person ? (
              <p>
                <Link
                  className="font-semibold text-ember-600"
                  to={`/jemaat/${person.id}`}
                >
                  {person.nama} · Buka identitas →
                </Link>
              </p>
            ) : (
              <JemaatPicker
                value={person}
                onSelect={(p) => {
                  setPerson(p);
                  setMentor(p.mentorship?.mentor ?? null);
                }}
              />
            )}
            {person && (
              <p className="mt-4 text-sm text-slate-500">
                Blesscomn:{' '}
                {person.membership?.blesscomn?.nama_blesscomn ||
                  'Belum bergabung'}
                . Keanggotaan dapat dikelola melalui bagian Blesscomn.
              </p>
            )}
          </SectionCard>
          {person && (
            <>
              <SectionCard>
                <h2 className="mb-4 font-display text-2xl">
                  Pembimbing utama (opsional)
                </h2>
                <p className="mb-4 text-sm text-slate-500">
                  Satu hubungan utama dipakai bersama oleh peran Anak PA dan
                  Pembimbing.
                </p>
                <JemaatPicker
                  region={person.wilayah_id}
                  value={mentor}
                  onSelect={(p) => setMentor(p)}
                />
                {mentor && (
                  <button
                    className="mt-4 min-h-11 text-sm text-red-600"
                    onClick={() => setMentor(null)}
                  >
                    Akhiri penugasan pembimbing
                  </button>
                )}
              </SectionCard>
              <SectionCard>
                <SelectField
                  label="Buku"
                  value={book}
                  onChange={(e) => setBook(e.target.value)}
                  options={[
                    {
                      value: '',
                      label: 'Belum memakai buku',
                    },
                    ...(books.data?.data ?? []).map((b) => ({
                      value: b.id,
                      label: b.nama_buku,
                    })),
                    {
                      value: 'lainnya',
                      label: 'Buku lainnya',
                    },
                  ]}
                />
                {book === 'lainnya' && (
                  <div className="mt-4">
                    <InputField
                      label="Nama buku lainnya"
                      value={other}
                      onChange={(e) => setOther(e.target.value)}
                    />
                  </div>
                )}
                <div className="mt-6 flex justify-end">
                  <PrimaryButton
                    disabled={busy || (book === 'lainnya' && !other.trim())}
                    onClick={save}
                  >
                    {busy ? 'Menyimpan…' : 'Simpan peran'}
                  </PrimaryButton>
                </div>
              </SectionCard>
            </>
          )}
        </>
      )}
    </div>
  );
}
