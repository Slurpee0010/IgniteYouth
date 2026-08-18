import { FormEvent, useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { fetchBukuDetail, saveBuku } from '../../api';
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

const initialForm = {
  id_buku: '',
  nama_buku: '',
  jenis_buku: 'Pemuridan Resmi GKKD',
  jumlah_bab: '1',
};

export default function BukuFormPage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);
  const [form, setForm] = useState(initialForm);
  const [error, setError] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    const loadPage = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const buku = id ? await fetchBukuDetail(id) : null;

        if (buku) {
          setForm({
            id_buku: buku.id_buku,
            nama_buku: buku.nama_buku,
            jenis_buku: buku.jenis_buku,
            jumlah_bab: buku.jumlah_bab.toString(),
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

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setIsSubmitting(true);
    setError(null);
    setErrors({});

    try {
      await saveBuku(
        {
          ...form,
          jumlah_bab: Number(form.jumlah_bab),
        },
        id,
      );
      navigate('/buku');
    } catch (submitError) {
      setError(getErrorMessage(submitError));
      setErrors(getValidationErrors(submitError));
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat formulir buku..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={isEdit ? 'Ubah Buku' : 'Tambah Buku'}
        subtitle="Jumlah bab yang disimpan di sini akan dipakai backend dan frontend untuk membatasi pilihan bab pada laporan pemuridan."
      />

      <SectionCard>
        <form className="space-y-6" onSubmit={handleSubmit}>
          <InlineError message={error} />

          <div className="grid gap-4 md:grid-cols-2">
            <InputField
              label="Kode Buku"
              value={form.id_buku}
              error={errors.id_buku?.[0]}
              onChange={(event) =>
                setForm((current) => ({ ...current, id_buku: event.target.value }))
              }
            />
            <InputField
              label="Nama Buku"
              value={form.nama_buku}
              error={errors.nama_buku?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  nama_buku: event.target.value,
                }))
              }
            />
            <SelectField
              label="Jenis Buku"
              value={form.jenis_buku}
              error={errors.jenis_buku?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  jenis_buku: event.target.value,
                }))
              }
              options={[
                { label: 'Pemuridan Resmi GKKD', value: 'Pemuridan Resmi GKKD' },
                { label: 'Buku Lainnya', value: 'Buku Lainnya' },
              ]}
            />
            <InputField
              label="Jumlah Bab"
              type="number"
              min={1}
              value={form.jumlah_bab}
              error={errors.jumlah_bab?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  jumlah_bab: event.target.value,
                }))
              }
            />
          </div>

          <div className="flex flex-wrap justify-end gap-3">
            <Link to="/buku">
              <SecondaryButton type="button">Batal</SecondaryButton>
            </Link>
            <PrimaryButton type="submit" disabled={isSubmitting}>
              {isSubmitting ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Buat Buku'}
            </PrimaryButton>
          </div>
        </form>
      </SectionCard>
    </div>
  );
}
