import { FormEvent, useEffect, useMemo, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import {
  fetchBlesscomn,
  fetchBlesscomns,
  fetchWilayahs,
  saveBlesscomn,
} from '../../api';
import { getErrorMessage, getValidationErrors } from '../../api/client';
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
import type { Blesscomn, Wilayah } from '../../types';

const initialForm = {
  nama_blesscomn: '',
  wilayah_id: '',
  tanggal_blesscomn_terbentuk: '',
  ketua_blesscomn: '',
  assistent_blesscomn: '',
  parent_blesscomn_id: '',
  status_blesscomn: 'aktif',
};

export default function BlesscomnFormPage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);
  const [form, setForm] = useState(initialForm);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [options, setOptions] = useState<Blesscomn[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    const loadPage = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [optionResponse, wilayahResponse, blesscomn] = await Promise.all([
          fetchBlesscomns({ per_page: 100 }),
          fetchWilayahs(),
          id ? fetchBlesscomn(id) : Promise.resolve(null),
        ]);

        setOptions(optionResponse.data);
        setWilayahs(wilayahResponse);

        if (blesscomn) {
          setForm({
            nama_blesscomn: blesscomn.nama_blesscomn,
            wilayah_id: blesscomn.wilayah_id.toString(),
            tanggal_blesscomn_terbentuk: blesscomn.tanggal_blesscomn_terbentuk,
            ketua_blesscomn: blesscomn.ketua_blesscomn,
            assistent_blesscomn: blesscomn.assistent_blesscomn ?? '',
            parent_blesscomn_id: blesscomn.parent_blesscomn_id?.toString() ?? '',
            status_blesscomn: blesscomn.status_blesscomn,
          });
        }
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadPage();
  }, [id]);

  const parentOptions = useMemo(
    () =>
      [{ label: 'Tanpa Blesscomn Induk', value: '' }].concat(
        options
          .filter((item) => item.id.toString() !== id)
          .map((item) => ({
            label: `${item.id_blesscomn} - ${item.nama_blesscomn}`,
            value: item.id,
          })),
      ),
    [id, options],
  );

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setIsSubmitting(true);
    setError(null);
    setErrors({});

    try {
      await saveBlesscomn(
        {
          ...form,
          wilayah_id: Number(form.wilayah_id),
          parent_blesscomn_id: form.parent_blesscomn_id || null,
        },
        id,
      );
      navigate('/blesscomns');
    } catch (submitError) {
      setError(getErrorMessage(submitError));
      setErrors(getValidationErrors(submitError));
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat formulir Blesscomn..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={isEdit ? 'Ubah Blesscomn' : 'Tambah Blesscomn'}
        subtitle="Gunakan relasi numerik di belakang layar sambil tetap mempertahankan kode referensi Blesscomn yang mudah dibaca dan dibuat otomatis oleh backend."
      />

      <SectionCard>
        <form className="space-y-6" onSubmit={handleSubmit}>
          <InlineError message={error} />

          <div className="grid gap-4 md:grid-cols-2">
            <InputField
              label="Nama Blesscomn"
              value={form.nama_blesscomn}
              error={errors.nama_blesscomn?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  nama_blesscomn: event.target.value,
                }))
              }
            />
            <SelectField
              label="Wilayah"
              value={form.wilayah_id}
              error={errors.wilayah_id?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  wilayah_id: event.target.value,
                }))
              }
              options={[
                { label: 'Pilih Wilayah', value: '' },
                ...wilayahs.map((item) => ({
                  label: `${item.kode} - ${item.nama}`,
                  value: item.id,
                })),
              ]}
            />
            <InputField
              label="Tanggal Terbentuk"
              type="date"
              value={form.tanggal_blesscomn_terbentuk}
              error={errors.tanggal_blesscomn_terbentuk?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  tanggal_blesscomn_terbentuk: event.target.value,
                }))
              }
            />
            <SelectField
              label="Status"
              value={form.status_blesscomn}
              error={errors.status_blesscomn?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  status_blesscomn: event.target.value,
                }))
              }
              options={[
                { label: 'Aktif', value: 'aktif' },
                { label: 'Kurang Aktif', value: 'kurang_aktif' },
                { label: 'Tidak Aktif', value: 'tidak_aktif' },
              ]}
            />
            <InputField
              label="Ketua Blesscomn"
              value={form.ketua_blesscomn}
              error={errors.ketua_blesscomn?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  ketua_blesscomn: event.target.value,
                }))
              }
            />
            <InputField
              label="Asisten Blesscomn"
              value={form.assistent_blesscomn}
              error={errors.assistent_blesscomn?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  assistent_blesscomn: event.target.value,
                }))
              }
            />
          </div>

          <SelectField
            label="Blesscomn Induk"
            value={form.parent_blesscomn_id}
            error={errors.parent_blesscomn_id?.[0]}
            onChange={(event) =>
              setForm((current) => ({
                ...current,
                parent_blesscomn_id: event.target.value,
              }))
            }
            options={parentOptions}
          />

          <div className="flex flex-wrap justify-end gap-3">
            <Link to="/blesscomns">
              <SecondaryButton type="button">Batal</SecondaryButton>
            </Link>
            <PrimaryButton type="submit" disabled={isSubmitting}>
              {isSubmitting ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Buat Blesscomn'}
            </PrimaryButton>
          </div>
        </form>
      </SectionCard>
    </div>
  );
}
