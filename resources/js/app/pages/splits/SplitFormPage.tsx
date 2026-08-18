import { FormEvent, useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { createSplit, fetchBlesscomns, fetchWilayahs } from '../../api';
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
  blesscomn_asal_id: '',
  nama_blesscomn_baru: '',
  wilayah_id: '',
  tanggal_blesscomn_terbentuk: '',
  ketua_blesscomn_baru: '',
  assistent_blesscomn_baru: '',
};

export default function SplitFormPage() {
  const navigate = useNavigate();
  const [form, setForm] = useState(initialForm);
  const [options, setOptions] = useState<Blesscomn[]>([]);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    const loadOptions = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [response, wilayahResponse] = await Promise.all([
          fetchBlesscomns({ per_page: 100 }),
          fetchWilayahs(),
        ]);
        setOptions(response.data);
        setWilayahs(wilayahResponse);
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadOptions();
  }, []);

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setIsSubmitting(true);
    setError(null);
    setErrors({});

    try {
      await createSplit({
        ...form,
        blesscomn_asal_id: Number(form.blesscomn_asal_id),
        wilayah_id: Number(form.wilayah_id),
      });
      navigate('/splits');
    } catch (submitError) {
      setError(getErrorMessage(submitError));
      setErrors(getValidationErrors(submitError));
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat formulir split..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Buat Split Blesscomn"
        subtitle="Pilih Blesscomn asal yang sudah ada lalu definisikan Blesscomn barunya satu kali. Backend akan menangani transaksi dan membuat data Blesscomn baru secara otomatis."
      />

      <SectionCard>
        <form className="space-y-6" onSubmit={handleSubmit}>
          <InlineError message={error} />

          <SelectField
            label="Blesscomn Asal"
            value={form.blesscomn_asal_id}
            error={errors.blesscomn_asal_id?.[0]}
            onChange={(event) =>
              setForm((current) => ({
                ...current,
                blesscomn_asal_id: event.target.value,
              }))
            }
            options={[
              { label: 'Pilih Blesscomn Asal', value: '' },
              ...options.map((item) => ({
                label: `${item.id_blesscomn} - ${item.nama_blesscomn}`,
                value: item.id,
              })),
            ]}
          />

          <div className="grid gap-4 md:grid-cols-2">
            <InputField
              label="Nama Blesscomn Baru"
              value={form.nama_blesscomn_baru}
              error={errors.nama_blesscomn_baru?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  nama_blesscomn_baru: event.target.value,
                }))
              }
            />
            <SelectField
              label="Wilayah Blesscomn Baru"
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
            <InputField
              label="Ketua Blesscomn Baru"
              value={form.ketua_blesscomn_baru}
              error={errors.ketua_blesscomn_baru?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  ketua_blesscomn_baru: event.target.value,
                }))
              }
            />
          </div>

          <InputField
            label="Asisten Blesscomn Baru"
            value={form.assistent_blesscomn_baru}
            error={errors.assistent_blesscomn_baru?.[0]}
            onChange={(event) =>
              setForm((current) => ({
                ...current,
                assistent_blesscomn_baru: event.target.value,
              }))
            }
          />

          <div className="flex flex-wrap justify-end gap-3">
            <Link to="/splits">
              <SecondaryButton type="button">Batal</SecondaryButton>
            </Link>
            <PrimaryButton type="submit" disabled={isSubmitting}>
              {isSubmitting ? 'Menyimpan...' : 'Buat Split'}
            </PrimaryButton>
          </div>
        </form>
      </SectionCard>
    </div>
  );
}
