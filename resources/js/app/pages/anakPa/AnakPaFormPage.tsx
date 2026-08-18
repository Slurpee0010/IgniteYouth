import { FormEvent, useEffect, useMemo, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import {
  fetchAnakPaDetail,
  fetchBlesscomns,
  fetchBuku,
  fetchPembimbingOptions,
  fetchWilayahs,
  saveAnakPa,
} from '../../api';
import { getErrorMessage, getValidationErrors } from '../../api/client';
import {
  InlineError,
  InputField,
  LoadingState,
  PageHeader,
  PrimaryButton,
  SearchableSelectField,
  SectionCard,
  SecondaryButton,
  SelectField,
} from '../../components/ui';
import type { Blesscomn, Buku, Wilayah } from '../../types';

const initialForm = {
  nama: '',
  email: '',
  nomor_wa: '',
  wilayah_id: '',
  blesscomn_id: '',
  pembimbing_id: '',
  buku_id: '',
  buku_lainnya: '',
};

export default function AnakPaFormPage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);
  const [form, setForm] = useState(initialForm);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [blesscomns, setBlesscomns] = useState<Blesscomn[]>([]);
  const [books, setBooks] = useState<Buku[]>([]);
  const [selectedPembimbingLabel, setSelectedPembimbingLabel] = useState('');
  const [error, setError] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    const loadPage = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [wilayahData, blesscomnData, bukuData, anakPa] = await Promise.all([
          fetchWilayahs(),
          fetchBlesscomns({ per_page: 100 }),
          fetchBuku({ per_page: 100 }),
          id ? fetchAnakPaDetail(id) : Promise.resolve(null),
        ]);

        setWilayahs(wilayahData);
        setBlesscomns(blesscomnData.data);
        setBooks(bukuData.data);

        if (anakPa) {
          setForm({
            nama: anakPa.nama,
            email: anakPa.email ?? '',
            nomor_wa: anakPa.nomor_wa ?? '',
            wilayah_id: anakPa.wilayah_id.toString(),
            blesscomn_id: anakPa.blesscomn_id.toString(),
            pembimbing_id: anakPa.pembimbing_id?.toString() ?? '',
            buku_id: anakPa.buku_id?.toString() ?? (anakPa.buku_lainnya ? 'lainnya' : ''),
            buku_lainnya: anakPa.buku_lainnya ?? '',
          });
          setSelectedPembimbingLabel(anakPa.pembimbing?.nama ?? '');
        }
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadPage();
  }, [id]);

  const filteredBlesscomns = useMemo(() => {
    if (!form.wilayah_id) {
      return blesscomns;
    }

    return blesscomns.filter((item) => `${item.wilayah_id}` === form.wilayah_id);
  }, [blesscomns, form.wilayah_id]);

  const bookOptions = useMemo(
    () => [
      { label: 'Tanpa Buku', value: '' },
      ...books.map((item) => ({
        label: `${item.id_buku} - ${item.nama_buku}`,
        value: item.id.toString(),
      })),
      { label: 'Lainnya', value: 'lainnya' },
    ],
    [books],
  );

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setIsSubmitting(true);
    setError(null);
    setErrors({});

    try {
      await saveAnakPa(
        {
          ...form,
          wilayah_id: Number(form.wilayah_id),
          blesscomn_id: Number(form.blesscomn_id),
          pembimbing_id: form.pembimbing_id ? Number(form.pembimbing_id) : null,
          buku_id:
            form.buku_id === 'lainnya'
              ? 'lainnya'
              : form.buku_id
                ? Number(form.buku_id)
                : null,
        },
        id,
      );
      navigate('/anak-pa');
    } catch (submitError) {
      setError(getErrorMessage(submitError));
      setErrors(getValidationErrors(submitError));
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat formulir Anak PA..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={isEdit ? 'Ubah Anak PA' : 'Tambah Anak PA'}
        subtitle="Tetapkan wilayah, blesscomn, mentor utama, dan buku supaya setiap murid bisa langsung dipakai pada laporan pemuridan."
      />

      <SectionCard>
        <form className="space-y-6" onSubmit={handleSubmit}>
          <InlineError message={error} />

          <div className="grid gap-4 md:grid-cols-2">
            <InputField
              label="Nama"
              value={form.nama}
              error={errors.nama?.[0]}
              onChange={(event) =>
                setForm((current) => ({ ...current, nama: event.target.value }))
              }
            />
            <InputField
              label="Email"
              value={form.email}
              error={errors.email?.[0]}
              onChange={(event) =>
                setForm((current) => ({ ...current, email: event.target.value }))
              }
            />
            <InputField
              label="Nomor WhatsApp"
              value={form.nomor_wa}
              error={errors.nomor_wa?.[0]}
              onChange={(event) =>
                setForm((current) => ({ ...current, nomor_wa: event.target.value }))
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
                  blesscomn_id: '',
                  pembimbing_id: '',
                }))
              }
              options={[
                { label: 'Pilih Wilayah', value: '' },
                ...wilayahs.map((item) => ({ label: item.nama, value: item.id })),
              ]}
            />
            <SelectField
              label="Blesscomn"
              value={form.blesscomn_id}
              error={errors.blesscomn_id?.[0]}
              onChange={(event) =>
                setForm((current) => ({ ...current, blesscomn_id: event.target.value }))
              }
              options={[
                { label: 'Pilih Blesscomn', value: '' },
                ...filteredBlesscomns.map((item) => ({
                  label: item.nama_blesscomn,
                  value: item.id,
                })),
              ]}
            />
            <SelectField
              label="Buku"
              value={form.buku_id}
              error={errors.buku_id?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  buku_id: event.target.value,
                  buku_lainnya: event.target.value === 'lainnya' ? current.buku_lainnya : '',
                }))
              }
              options={bookOptions}
            />
          </div>

          {form.buku_id === 'lainnya' ? (
            <InputField
              label="Buku Lainnya"
              value={form.buku_lainnya}
              error={errors.buku_lainnya?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  buku_lainnya: event.target.value,
                }))
              }
            />
          ) : null}

          <SearchableSelectField
            label="Pembimbing Utama"
            value={form.pembimbing_id || null}
            selectedLabel={selectedPembimbingLabel}
            error={errors.pembimbing_id?.[0]}
            loadOptions={async (query) => {
              const options = await fetchPembimbingOptions({
                search: query || undefined,
                wilayah_id: form.wilayah_id ? Number(form.wilayah_id) : undefined,
              });

              return options.map((item) => ({
                value: item.id,
                label: item.nama ?? item.label,
                description: item.email ?? undefined,
              }));
            }}
            onChange={(value, option) => {
              setForm((current) => ({
                ...current,
                pembimbing_id: value ? `${value}` : '',
              }));
              setSelectedPembimbingLabel(option?.label ?? '');
            }}
          />

          <div className="flex flex-wrap justify-end gap-3">
            <Link to="/anak-pa">
              <SecondaryButton type="button">Batal</SecondaryButton>
            </Link>
            <PrimaryButton type="submit" disabled={isSubmitting}>
              {isSubmitting ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Buat Anak PA'}
            </PrimaryButton>
          </div>
        </form>
      </SectionCard>
    </div>
  );
}
