import { FormEvent, useState } from 'react';
import { api, getErrorMessage } from '../../api/client';
import { useLoad } from '../../api/unified';
import {
  InlineError,
  PageHeader,
  SectionCard,
  PrimaryButton,
} from '../../components/ui';
export default function PostalPage() {
  const imports = useLoad<{
    data: {
      id: number;
      filename: string;
      row_count: number;
      created_at: string;
    }[];
  }>('/postal/imports');
  const [file, setFile] = useState<File | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [notice, setNotice] = useState('');
  async function upload(e: FormEvent) {
    e.preventDefault();
    if (!file) return;
    setBusy(true);
    setError(null);
    try {
      const form = new FormData();
      form.append('file', file);
      await api.post('/postal/imports', form);
      imports.reload();
      setNotice('Referensi kode pos berhasil diimpor.');
    } catch (e) {
      setError(getErrorMessage(e));
    } finally {
      setBusy(false);
    }
  }
  return (
    <div className="space-y-6">
      <PageHeader
        title="Referensi Kode Pos"
        subtitle="Impor CSV lokal yang telah diverifikasi. Versi sebelumnya tetap tersimpan untuk riwayat kehadiran."
      />
      <InlineError message={error || imports.error} />
      {notice && <p role="status">{notice}</p>}
      <SectionCard>
        <form className="space-y-4" onSubmit={upload}>
          <p className="text-sm">
            Gunakan header:{' '}
            <code>
              kode_pos,kelurahan_desa,kecamatan,kota_kabupaten,provinsi
            </code>
          </p>
          <p className="text-sm text-slate-500">
            Satu kode pos boleh memiliki beberapa kelurahan. Seluruh file
            divalidasi sebelum disimpan. File yang sama tidak diimpor dua kali.
          </p>
          <label className="block font-semibold">
            File CSV (maks. 20 MB)
            <input
              className="mt-3 block w-full rounded-xl border p-3"
              required
              type="file"
              accept=".csv,text/csv"
              onChange={(e) => setFile(e.target.files?.[0] ?? null)}
            />
          </label>
          <PrimaryButton disabled={busy || !file}>
            {busy ? 'Mengimpor…' : 'Impor referensi'}
          </PrimaryButton>
        </form>
      </SectionCard>
      <SectionCard>
        <h2 className="font-display text-2xl">Riwayat impor</h2>
        {imports.data?.data.map((i) => (
          <p className="border-b py-3 text-sm" key={i.id}>
            Versi #{i.id} · {i.filename} · {i.row_count} lokasi · {i.created_at}
          </p>
        ))}
        {!imports.data?.data.length && (
          <p className="mt-4">Belum ada referensi lokal.</p>
        )}
      </SectionCard>
    </div>
  );
}
