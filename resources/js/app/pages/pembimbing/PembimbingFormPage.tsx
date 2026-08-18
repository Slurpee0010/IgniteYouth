import { FormEvent, useEffect, useMemo, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import {
  fetchAnakPa,
  fetchBlesscomns,
  fetchBuku,
  fetchPembimbing,
  fetchPembimbingOptions,
  fetchWilayahs,
  saveAnakPa,
  savePembimbing,
} from '../../api';
import { getErrorMessage, getValidationErrors } from '../../api/client';
import {
  CheckboxMultiSelectField,
  InlineError,
  InputField,
  LoadingState,
  Modal,
  PageHeader,
  PrimaryButton,
  SearchableOption,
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
  parent_pembimbing_id: '',
  buku_id: '',
  buku_lainnya: '',
  anak_pa_ids: [] as Array<string | number>,
};

const createQuickAnakPaForm = (wilayahId = '', blesscomnId = '') => ({
  nama: '',
  email: '',
  nomor_wa: '',
  wilayah_id: wilayahId,
  blesscomn_id: blesscomnId,
  buku_id: '',
  buku_lainnya: '',
});

export default function PembimbingFormPage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);
  const [form, setForm] = useState(initialForm);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [blesscomns, setBlesscomns] = useState<Blesscomn[]>([]);
  const [books, setBooks] = useState<Buku[]>([]);
  const [childOptions, setChildOptions] = useState<SearchableOption[]>([]);
  const [selectedParentLabel, setSelectedParentLabel] = useState('');
  const [isChildModalOpen, setIsChildModalOpen] = useState(false);
  const [quickAnakPaForm, setQuickAnakPaForm] = useState(() =>
    createQuickAnakPaForm(),
  );
  const [quickAnakPaError, setQuickAnakPaError] = useState<string | null>(null);
  const [quickAnakPaErrors, setQuickAnakPaErrors] = useState<
    Record<string, string[]>
  >({});
  const [isSavingQuickAnakPa, setIsSavingQuickAnakPa] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    const loadPage = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [wilayahData, blesscomnData, bukuData, pembimbing] = await Promise.all([
          fetchWilayahs(),
          fetchBlesscomns({ per_page: 100 }),
          fetchBuku({ per_page: 100 }),
          id ? fetchPembimbing(id) : Promise.resolve(null),
        ]);

        setWilayahs(wilayahData);
        setBlesscomns(blesscomnData.data);
        setBooks(bukuData.data);

        if (pembimbing) {
          setForm({
            nama: pembimbing.nama,
            email: pembimbing.email ?? '',
            nomor_wa: pembimbing.nomor_wa ?? '',
            wilayah_id: pembimbing.wilayah_id.toString(),
            blesscomn_id: pembimbing.blesscomn_id.toString(),
            parent_pembimbing_id: pembimbing.parent_pembimbing_id?.toString() ?? '',
            buku_id: pembimbing.buku_id?.toString() ?? (pembimbing.buku_lainnya ? 'lainnya' : ''),
            buku_lainnya: pembimbing.buku_lainnya ?? '',
            anak_pa_ids: (pembimbing.anak_pa ?? []).map((item) => item.id.toString()),
          });
          setSelectedParentLabel(pembimbing.parent?.nama ?? '');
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
      if (!form.wilayah_id) {
        setChildOptions([]);
        return;
      }

      try {
        const response = await fetchAnakPa({
          per_page: 100,
          wilayah_id: Number(form.wilayah_id),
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
  }, [form.wilayah_id]);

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

  const selectedWilayahName = useMemo(
    () => wilayahs.find((item) => `${item.id}` === form.wilayah_id)?.nama ?? '',
    [form.wilayah_id, wilayahs],
  );

  const openQuickAnakPaModal = () => {
    setQuickAnakPaForm(createQuickAnakPaForm(form.wilayah_id, form.blesscomn_id));
    setQuickAnakPaError(null);
    setQuickAnakPaErrors({});
    setIsChildModalOpen(true);
  };

  const closeQuickAnakPaModal = () => {
    setIsChildModalOpen(false);
    setQuickAnakPaForm(createQuickAnakPaForm(form.wilayah_id, form.blesscomn_id));
    setQuickAnakPaError(null);
    setQuickAnakPaErrors({});
  };

  const handleQuickAnakPaSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setIsSavingQuickAnakPa(true);
    setQuickAnakPaError(null);
    setQuickAnakPaErrors({});

    try {
      const created = await saveAnakPa({
        ...quickAnakPaForm,
        wilayah_id: Number(quickAnakPaForm.wilayah_id),
        blesscomn_id: Number(quickAnakPaForm.blesscomn_id),
        pembimbing_id: null,
        buku_id:
          quickAnakPaForm.buku_id === 'lainnya'
            ? 'lainnya'
            : quickAnakPaForm.buku_id
              ? Number(quickAnakPaForm.buku_id)
              : null,
      });

      const newOption = {
        value: created.id,
        label: created.nama,
        description:
          created.email ?? created.nomor_wa ?? 'Belum punya pembimbing utama',
      } satisfies SearchableOption;

      setChildOptions((current) =>
        [...current, newOption].sort((left, right) =>
          left.label.localeCompare(right.label, 'id'),
        ),
      );
      setForm((current) => ({
        ...current,
        anak_pa_ids: current.anak_pa_ids.some(
          (item) => `${item}` === `${created.id}`,
        )
          ? current.anak_pa_ids
          : [...current.anak_pa_ids, created.id],
      }));
      closeQuickAnakPaModal();
    } catch (submitError) {
      setQuickAnakPaError(getErrorMessage(submitError));
      setQuickAnakPaErrors(getValidationErrors(submitError));
    } finally {
      setIsSavingQuickAnakPa(false);
    }
  };

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setIsSubmitting(true);
    setError(null);
    setErrors({});

    try {
      await savePembimbing(
        {
          ...form,
          anak_pa_ids: form.anak_pa_ids.map((item) => Number(item)),
          wilayah_id: Number(form.wilayah_id),
          blesscomn_id: Number(form.blesscomn_id),
          parent_pembimbing_id: form.parent_pembimbing_id
            ? Number(form.parent_pembimbing_id)
            : null,
          buku_id:
            form.buku_id === 'lainnya'
              ? 'lainnya'
              : form.buku_id
                ? Number(form.buku_id)
                : null,
        },
        id,
      );
      navigate('/pembimbing');
    } catch (submitError) {
      setError(getErrorMessage(submitError));
      setErrors(getValidationErrors(submitError));
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat formulir pembimbing..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={isEdit ? 'Ubah Pembimbing' : 'Tambah Pembimbing'}
        subtitle="Gunakan data pembimbing untuk menetapkan mentor utama, relasi mentor bertingkat, buku yang dipakai, dan Anak PA yang dibimbing langsung."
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
                  anak_pa_ids: [],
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
            label="Mentor / Parent Pembimbing"
            value={form.parent_pembimbing_id || null}
            selectedLabel={selectedParentLabel}
            error={errors.parent_pembimbing_id?.[0]}
            loadOptions={async (query) => {
              const options = await fetchPembimbingOptions({
                search: query || undefined,
                exclude_id: id || undefined,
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
                parent_pembimbing_id: value ? `${value}` : '',
              }));
              setSelectedParentLabel(option?.label ?? '');
            }}
          />

          <CheckboxMultiSelectField
            label="Anak PA yang Dibimbing"
            value={form.anak_pa_ids}
            error={errors.anak_pa_ids?.[0]}
            options={childOptions}
            onChange={(value) =>
              setForm((current) => ({
                ...current,
                anak_pa_ids: value,
              }))
            }
            searchPlaceholder="Cari Anak PA di wilayah terpilih..."
          />
          <div className="flex flex-wrap items-center justify-between gap-3 rounded-3xl border border-dashed border-slate-200 px-4 py-4">
            <div className="space-y-1">
              <p className="text-sm font-semibold text-slatefire">
                Anak PA belum terdaftar?
              </p>
              <p className="text-sm text-slate-500">
                Tambahkan cepat lewat modal, lalu pilih langsung tanpa keluar dari form ini.
              </p>
            </div>
            <PrimaryButton
              type="button"
              disabled={!form.wilayah_id}
              onClick={openQuickAnakPaModal}
            >
              Tambah Anak PA
            </PrimaryButton>
          </div>
          {!form.wilayah_id ? (
            <p className="text-xs text-slate-500">
              Pilih wilayah pembimbing terlebih dulu agar form tambah cepat Anak PA bisa dibuka.
            </p>
          ) : null}

          <div className="flex flex-wrap justify-end gap-3">
            <Link to="/pembimbing">
              <SecondaryButton type="button">Batal</SecondaryButton>
            </Link>
            <PrimaryButton type="submit" disabled={isSubmitting}>
              {isSubmitting
                ? 'Menyimpan...'
                : isEdit
                  ? 'Simpan Perubahan'
                  : 'Buat Pembimbing'}
            </PrimaryButton>
          </div>
        </form>
      </SectionCard>

      <Modal open={isChildModalOpen} title="Tambah Anak PA Cepat" onClose={closeQuickAnakPaModal}>
        <form className="space-y-6" onSubmit={handleQuickAnakPaSubmit}>
          <InlineError message={quickAnakPaError} />

          <div className="grid gap-4 md:grid-cols-2">
            <InputField
              label="Nama"
              value={quickAnakPaForm.nama}
              error={quickAnakPaErrors.nama?.[0]}
              onChange={(event) =>
                setQuickAnakPaForm((current) => ({
                  ...current,
                  nama: event.target.value,
                }))
              }
            />
            <InputField
              label="Email"
              value={quickAnakPaForm.email}
              error={quickAnakPaErrors.email?.[0]}
              onChange={(event) =>
                setQuickAnakPaForm((current) => ({
                  ...current,
                  email: event.target.value,
                }))
              }
            />
            <InputField
              label="Nomor WhatsApp"
              value={quickAnakPaForm.nomor_wa}
              error={quickAnakPaErrors.nomor_wa?.[0]}
              onChange={(event) =>
                setQuickAnakPaForm((current) => ({
                  ...current,
                  nomor_wa: event.target.value,
                }))
              }
            />
            <InputField
              label="Wilayah"
              value={selectedWilayahName}
              disabled
              readOnly
            />
            <SelectField
              label="Blesscomn"
              value={quickAnakPaForm.blesscomn_id}
              error={quickAnakPaErrors.blesscomn_id?.[0]}
              onChange={(event) =>
                setQuickAnakPaForm((current) => ({
                  ...current,
                  blesscomn_id: event.target.value,
                }))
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
              value={quickAnakPaForm.buku_id}
              error={quickAnakPaErrors.buku_id?.[0]}
              onChange={(event) =>
                setQuickAnakPaForm((current) => ({
                  ...current,
                  buku_id: event.target.value,
                  buku_lainnya:
                    event.target.value === 'lainnya' ? current.buku_lainnya : '',
                }))
              }
              options={bookOptions}
            />
          </div>

          {quickAnakPaForm.buku_id === 'lainnya' ? (
            <InputField
              label="Buku Lainnya"
              value={quickAnakPaForm.buku_lainnya}
              error={quickAnakPaErrors.buku_lainnya?.[0]}
              onChange={(event) =>
                setQuickAnakPaForm((current) => ({
                  ...current,
                  buku_lainnya: event.target.value,
                }))
              }
            />
          ) : null}

          <div className="rounded-3xl border border-sky-100 bg-sky-50 px-4 py-4 text-sm text-sky-900">
            Anak PA baru akan langsung masuk ke daftar pilihan di form pembimbing ini. Relasi pembimbing utamanya akan disimpan saat form pembimbing disimpan.
          </div>

          <div className="flex justify-end gap-3">
            <SecondaryButton type="button" onClick={closeQuickAnakPaModal}>
              Batal
            </SecondaryButton>
            <PrimaryButton
              type="submit"
              disabled={isSavingQuickAnakPa}
            >
              {isSavingQuickAnakPa ? 'Menyimpan...' : 'Tambah Anak PA'}
            </PrimaryButton>
          </div>
        </form>
      </Modal>
    </div>
  );
}
