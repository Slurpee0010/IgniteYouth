import { FormEvent, useEffect, useMemo, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import {
  fetchAnakPa,
  fetchBuku,
  fetchBukuDetail,
  fetchLaporanPaDetail,
  fetchPembimbingOptions,
  fetchWilayahs,
  saveLaporanPa,
} from '../../api';
import { getErrorMessage, getValidationErrors } from '../../api/client';
import {
  CheckboxMultiSelectField,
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
import type { Buku, Wilayah } from '../../types';

const initialForm = {
  wilayah_id: '',
  pembimbing_id: '',
  anak_pa_ids: [] as Array<string | number>,
  buku_id: '',
  bab: '',
  tanggal_pa: '',
};

export default function LaporanPaFormPage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);
  const [form, setForm] = useState(initialForm);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [books, setBooks] = useState<Buku[]>([]);
  const [childOptions, setChildOptions] = useState<
    Array<{ value: string | number; label: string; description?: string }>
  >([]);
  const [selectedPembimbingLabel, setSelectedPembimbingLabel] = useState('');
  const [currentBook, setCurrentBook] = useState<Buku | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    const loadPage = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [wilayahData, bukuData, laporan] = await Promise.all([
          fetchWilayahs(),
          fetchBuku({ per_page: 100 }),
          id ? fetchLaporanPaDetail(id) : Promise.resolve(null),
        ]);

        setWilayahs(wilayahData);
        setBooks(bukuData.data);

        if (laporan) {
          const selectedAnakPaIds =
            laporan.anak_pa_ids && laporan.anak_pa_ids.length
              ? laporan.anak_pa_ids.map((item) => item.toString())
              : laporan.anak_pas && laporan.anak_pas.length
                ? laporan.anak_pas.map((item) => item.id.toString())
                : [laporan.anak_pa_id.toString()];

          setForm({
            wilayah_id: laporan.wilayah_id.toString(),
            pembimbing_id: laporan.pembimbing_id.toString(),
            anak_pa_ids: selectedAnakPaIds,
            buku_id: laporan.buku_id.toString(),
            bab: laporan.bab.toString(),
            tanggal_pa: laporan.tanggal_pa,
          });
          setSelectedPembimbingLabel(laporan.pembimbing?.nama ?? '');
          const fetchedBook = await fetchBukuDetail(laporan.buku_id);
          setCurrentBook(fetchedBook);
        }
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadPage();
  }, [id]);

  useEffect(() => {
    const loadChildren = async () => {
      if (!form.wilayah_id || !form.pembimbing_id) {
        setChildOptions([]);
        return;
      }

      try {
        const response = await fetchAnakPa({
          per_page: 100,
          wilayah_id: Number(form.wilayah_id),
          pembimbing_id: Number(form.pembimbing_id),
          sort_by: 'nama',
          sort_direction: 'asc',
        });

        setChildOptions(
          response.data.map((item) => ({
            value: item.id,
            label: item.nama,
            description: item.pembimbing?.nama
              ? `Pembimbing utama: ${item.pembimbing.nama}`
              : item.email ?? item.nomor_wa ?? 'Belum punya pembimbing utama',
          })),
        );
      } catch (childError) {
        setError(getErrorMessage(childError));
      }
    };

    loadChildren();
  }, [form.wilayah_id, form.pembimbing_id]);

  useEffect(() => {
    if (!form.buku_id) {
      setCurrentBook(null);
      return;
    }

    const selectedBook = books.find((item) => `${item.id}` === form.buku_id);

    if (selectedBook) {
      setCurrentBook(selectedBook);
    }
  }, [books, form.buku_id]);

  const babOptions = useMemo(() => {
    const jumlahBab = currentBook?.jumlah_bab ?? 0;

    return [{ label: 'Pilih Bab', value: '' }].concat(
      Array.from({ length: jumlahBab }, (_, index) => ({
        label: `Bab ${index + 1}`,
        value: `${index + 1}`,
      })),
    );
  }, [currentBook]);

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setIsSubmitting(true);
    setError(null);
    setErrors({});

    try {
      await saveLaporanPa(
        {
          wilayah_id: Number(form.wilayah_id),
          pembimbing_id: Number(form.pembimbing_id),
          anak_pa_ids: form.anak_pa_ids.map((item) => Number(item)),
          buku_id: Number(form.buku_id),
          bab: Number(form.bab),
          tanggal_pa: form.tanggal_pa,
        },
        id,
      );
      navigate('/laporan-pa');
    } catch (submitError) {
      setError(getErrorMessage(submitError));
      setErrors(getValidationErrors(submitError));
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat formulir laporan pemuridan..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={isEdit ? 'Ubah Laporan Pemuridan' : 'Tambah Laporan Pemuridan'}
        subtitle="Pilih wilayah lebih dulu agar pembimbing dan Anak PA otomatis terfilter, lalu pilih buku untuk menghasilkan opsi bab yang sesuai."
      />

      <SectionCard>
        <form className="space-y-6" onSubmit={handleSubmit}>
          <InlineError message={error} />

          <div className="grid gap-4 md:grid-cols-2">
            <SelectField
              label="Wilayah"
              value={form.wilayah_id}
              error={errors.wilayah_id?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  wilayah_id: event.target.value,
                  pembimbing_id: '',
                  anak_pa_ids: [],
                }))
              }
              options={[
                { label: 'Pilih Wilayah', value: '' },
                ...wilayahs.map((item) => ({ label: item.nama, value: item.id })),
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
                  bab: '',
                }))
              }
              options={[
                { label: 'Pilih Buku', value: '' },
                ...books.map((item) => ({
                  label: `${item.id_buku} - ${item.nama_buku}`,
                  value: item.id,
                })),
              ]}
            />
          </div>

          <div className="grid gap-4 md:grid-cols-2">
            <SearchableSelectField
              label="Pembimbing"
              value={form.pembimbing_id || null}
              selectedLabel={selectedPembimbingLabel}
              error={errors.pembimbing_id?.[0]}
              disabled={!form.wilayah_id}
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
                  anak_pa_ids: [],
                }));
                setSelectedPembimbingLabel(option?.label ?? '');
              }}
            />
            <SelectField
              label="Bab"
              value={form.bab}
              error={errors.bab?.[0]}
              onChange={(event) =>
                setForm((current) => ({ ...current, bab: event.target.value }))
              }
              options={babOptions}
            />
            <InputField
              label="Tanggal PA"
              type="date"
              value={form.tanggal_pa}
              error={errors.tanggal_pa?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  tanggal_pa: event.target.value,
                }))
              }
            />
          </div>

          <CheckboxMultiSelectField
            label="Anak PA"
            value={form.anak_pa_ids}
            error={errors.anak_pa_ids?.[0] ?? errors.anak_pa_id?.[0]}
            options={childOptions}
            onChange={(value) =>
              setForm((current) => ({
                ...current,
                anak_pa_ids: value,
              }))
            }
            searchPlaceholder="Cari Anak PA dari wilayah terpilih..."
          />
          {!form.pembimbing_id ? (
            <div className="rounded-3xl border border-dashed border-slate-200 bg-slate-50 px-4 py-4 text-sm text-slate-600">
              Pilih pembimbing terlebih dulu. Setelah itu daftar Anak PA hanya akan menampilkan murid yang memang berada di bawah pembimbing tersebut.
            </div>
          ) : null}

          {currentBook ? (
            <div className="rounded-3xl border border-sky-100 bg-sky-50 px-4 py-4 text-sm text-sky-800">
              Buku terpilih memiliki {currentBook.jumlah_bab} bab, sehingga pilihan bab akan dibatasi secara otomatis. Anda bisa memilih lebih dari satu Anak PA untuk satu pertemuan bila sesi dilakukan bersama.
            </div>
          ) : null}

          <div className="flex flex-wrap justify-end gap-3">
            <Link to="/laporan-pa">
              <SecondaryButton type="button">Batal</SecondaryButton>
            </Link>
            <PrimaryButton type="submit" disabled={isSubmitting}>
              {isSubmitting ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Buat Laporan'}
            </PrimaryButton>
          </div>
        </form>
      </SectionCard>
    </div>
  );
}
