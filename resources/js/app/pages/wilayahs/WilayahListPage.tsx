import { FormEvent, useEffect, useState } from 'react';
import {
  deleteWilayah,
  fetchWilayahs,
  saveWilayah,
} from '../../api';
import { getErrorMessage, getValidationErrors } from '../../api/client';
import { useAuth } from '../../auth/AuthContext';
import {
  DataTable,
  InlineError,
  InputField,
  LoadingState,
  Modal,
  PageHeader,
  PrimaryButton,
  SectionCard,
  SecondaryButton,
} from '../../components/ui';
import type { Wilayah } from '../../types';

const initialForm = {
  kode: '',
  nama: '',
};

export default function WilayahListPage() {
  const { hasAbility } = useAuth();
  const canManage = hasAbility('manage-wilayahs');
  const [items, setItems] = useState<Wilayah[]>([]);
  const [search, setSearch] = useState('');
  const [form, setForm] = useState(initialForm);
  const [editing, setEditing] = useState<Wilayah | null>(null);
  const [target, setTarget] = useState<Wilayah | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});

  const loadItems = async () => {
    setIsLoading(true);
    setError(null);

    try {
      setItems(await fetchWilayahs({ search: search || undefined }));
    } catch (loadError) {
      setError(getErrorMessage(loadError));
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    loadItems();
  }, [search]);

  const resetForm = () => {
    setForm(initialForm);
    setEditing(null);
    setErrors({});
  };

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setIsSubmitting(true);
    setError(null);
    setErrors({});

    try {
      await saveWilayah(form, editing?.id);
      resetForm();
      await loadItems();
    } catch (submitError) {
      setError(getErrorMessage(submitError));
      setErrors(getValidationErrors(submitError));
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleDelete = async () => {
    if (!target) {
      return;
    }

    try {
      await deleteWilayah(target.id);
      setTarget(null);
      await loadItems();
    } catch (deleteError) {
      setError(getErrorMessage(deleteError));
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat master wilayah..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Master Wilayah"
        subtitle="Gunakan master wilayah sebagai sumber tunggal untuk Blesscomn dan Pemuridan agar filter, relasi, dan dashboard selalu memakai referensi yang sama."
        action={
          canManage ? (
            <PrimaryButton
              type="button"
              onClick={() => {
                resetForm();
                setEditing({ id: 0, kode: '', nama: '' });
              }}
            >
              Tambah Wilayah
            </PrimaryButton>
          ) : null
        }
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 lg:grid-cols-[2fr_1fr_1fr]">
          <InputField
            label="Cari"
            placeholder="Kode atau nama wilayah"
            value={search}
            onChange={(event) => setSearch(event.target.value)}
          />
          <InputField label="Total Wilayah" value={String(items.length)} readOnly />
          <InputField
            label="Total Relasi Blesscomn"
            value={String(items.reduce((total, item) => total + (item.blesscomns_count ?? 0), 0))}
            readOnly
          />
        </div>
      </SectionCard>

      <DataTable
        items={items}
        emptyText="Belum ada master wilayah."
        columns={[
          {
            label: 'Wilayah',
            render: (item) => (
              <div>
                <p className="font-semibold text-slatefire">{item.nama}</p>
                <p className="mt-1 text-xs text-slate-500">{item.kode}</p>
              </div>
            ),
          },
          {
            label: 'Blesscomn',
            render: (item) => item.blesscomns_count ?? 0,
          },
          {
            label: 'Pembimbing',
            render: (item) => item.pembimbings_count ?? 0,
          },
          {
            label: 'Anak PA',
            render: (item) => item.anak_pas_count ?? 0,
          },
          {
            label: 'Aktivitas',
            render: (item) => (
              <div className="text-sm text-slate-500">
                <p>{item.attendance_reports_count ?? 0} laporan kehadiran</p>
                <p>{item.laporan_pas_count ?? 0} laporan PA</p>
              </div>
            ),
          },
          {
            label: 'Aksi',
            render: (item) =>
              canManage ? (
                <div className="flex flex-wrap gap-2">
                  <button
                    type="button"
                    onClick={() => {
                      setEditing(item);
                      setForm({
                        kode: item.kode,
                        nama: item.nama,
                      });
                    }}
                    className="rounded-full border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600"
                  >
                    Ubah
                  </button>
                  <button
                    type="button"
                    onClick={() => setTarget(item)}
                    className="rounded-full border border-red-200 px-3 py-2 text-xs font-semibold text-red-600"
                  >
                    Hapus
                  </button>
                </div>
              ) : (
                <span className="text-xs text-slate-400">Hanya baca</span>
              ),
          },
        ]}
      />

      <Modal
        open={editing !== null}
        title={editing?.id ? 'Ubah Wilayah' : 'Tambah Wilayah'}
        onClose={() => resetForm()}
      >
        <form className="space-y-4" onSubmit={handleSubmit}>
          <InputField
            label="Kode Wilayah"
            value={form.kode}
            error={errors.kode?.[0]}
            onChange={(event) =>
              setForm((current) => ({ ...current, kode: event.target.value.toUpperCase() }))
            }
          />
          <InputField
            label="Nama Wilayah"
            value={form.nama}
            error={errors.nama?.[0]}
            onChange={(event) =>
              setForm((current) => ({ ...current, nama: event.target.value }))
            }
          />

          <div className="flex justify-end gap-3">
            <SecondaryButton type="button" onClick={() => resetForm()}>
              Batal
            </SecondaryButton>
            <PrimaryButton type="submit" disabled={isSubmitting}>
              {isSubmitting ? 'Menyimpan...' : editing?.id ? 'Simpan Perubahan' : 'Buat Wilayah'}
            </PrimaryButton>
          </div>
        </form>
      </Modal>

      <Modal
        open={Boolean(target)}
        title="Hapus Wilayah"
        onClose={() => setTarget(null)}
      >
        <p className="text-sm leading-6 text-slate-500">
          Hapus wilayah {target?.nama}? Penghapusan hanya bisa dilakukan jika wilayah belum dipakai data operasional.
        </p>
        <div className="mt-6 flex justify-end gap-3">
          <SecondaryButton type="button" onClick={() => setTarget(null)}>
            Batal
          </SecondaryButton>
          <PrimaryButton type="button" onClick={handleDelete}>
            Hapus Wilayah
          </PrimaryButton>
        </div>
      </Modal>
    </div>
  );
}
