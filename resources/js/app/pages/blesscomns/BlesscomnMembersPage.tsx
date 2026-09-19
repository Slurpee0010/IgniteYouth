import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { api, getErrorMessage } from '../../api/client';
import { useLoad, type Person } from '../../api/unified';
import type { Blesscomn } from '../../types';
import { useAuth } from '../../auth/AuthContext';
import { JemaatPicker } from '../../components/JemaatPicker';
import {
  InlineError,
  PageHeader,
  PrimaryButton,
  SecondaryButton,
  SectionCard,
  SelectField,
} from '../../components/ui';
type Member = { id: number; jemaat: Person; peran: string };
export default function BlesscomnMembersPage() {
  const { id } = useParams();
  const { hasAbility } = useAuth();
  const write = hasAbility('manage-blesscomns');
  const group = useLoad<{ data: Blesscomn }>(`/blesscomns/${id}`);
  const members = useLoad<{ data: Member[] }>(`/blesscomns/${id}/members`);
  const [person, setPerson] = useState<Person | null>(null);
  const [role, setRole] = useState('anggota');
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  async function save(p: Person, peran: string, remove = false) {
    setBusy(true);
    setError(null);
    try {
      await api.post(`/blesscomns/${id}/members`, {
        jemaat_id: p.id,
        peran,
        remove,
      });
      members.reload();
      setPerson(null);
    } catch (e) {
      setError(getErrorMessage(e));
    } finally {
      setBusy(false);
    }
  }
  return (
    <div className="space-y-6">
      <PageHeader
        title={group.data?.data.nama_blesscomn ?? 'Anggota Blesscomn'}
        subtitle="Kelola anggota, ketua, dan asisten dari satu Data Jemaat."
        action={
          <Link className="text-ember-600" to="/blesscomns">
            Semua Blesscomn →
          </Link>
        }
      />
      <InlineError message={error || members.error || group.error} />
      <SectionCard>
        <h2 className="font-display text-2xl">Keanggotaan aktif</h2>
        {members.data?.data.map((m) => (
          <div
            className="flex flex-wrap items-center justify-between gap-3 border-b py-4"
            key={m.id}
          >
            <div>
              <Link
                className="font-semibold text-ember-600"
                to={`/jemaat/${m.jemaat.id}`}
              >
                {m.jemaat.nama}
              </Link>
              <p className="text-sm text-slate-500">{m.peran}</p>
            </div>
            {write && (
              <div className="flex gap-3">
                <SecondaryButton
                  disabled={busy}
                  onClick={() => {
                    setPerson(m.jemaat);
                    setRole(m.peran);
                  }}
                >
                  Ubah peran
                </SecondaryButton>
                <SecondaryButton
                  disabled={busy}
                  onClick={() => save(m.jemaat, m.peran, true)}
                >
                  Akhiri keanggotaan
                </SecondaryButton>
              </div>
            )}
          </div>
        ))}
        {!members.data?.data.length && (
          <p className="mt-4 text-sm text-slate-500">
            Belum ada anggota yang dipetakan. Referensi ketua lama akan tersedia
            setelah migrasi ditinjau.
          </p>
        )}
      </SectionCard>
      {write && group.data && (
        <SectionCard>
          <h2 className="mb-4 font-display text-2xl">Tambah / ubah anggota</h2>
          <JemaatPicker
            region={group.data.data.wilayah_id}
            value={person}
            onSelect={(p) => setPerson(p)}
          />
          <div className="mt-4">
            <SelectField
              label="Peran di Blesscomn"
              value={role}
              onChange={(e) => setRole(e.target.value)}
              options={[
                { value: 'anggota', label: 'Anggota' },
                { value: 'ketua', label: 'Ketua' },
                { value: 'asisten', label: 'Asisten' },
              ]}
            />
          </div>
          {person?.membership &&
            person.membership.blesscomn_id !== Number(id) && (
              <p className="mt-3 rounded-xl bg-amber-50 p-3 text-sm">
                Menyimpan akan mengakhiri keanggotaan{' '}
                {person.membership.blesscomn?.nama_blesscomn} dan memindahkan
                jemaat ke Blesscomn ini. Riwayat tetap disimpan.
              </p>
            )}
          <PrimaryButton
            className="mt-4"
            disabled={!person || busy}
            onClick={() => person && save(person, role)}
          >
            Simpan keanggotaan
          </PrimaryButton>
        </SectionCard>
      )}
    </div>
  );
}
