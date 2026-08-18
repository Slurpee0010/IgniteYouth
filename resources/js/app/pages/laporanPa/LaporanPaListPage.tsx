import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  deleteLaporanPa,
  fetchAnakPaOptions,
  fetchBuku,
  fetchLaporanPa,
  fetchPembimbingOptions,
  fetchWilayahs,
  restoreLaporanPa,
} from '../../api';
import { getErrorMessage } from '../../api/client';
import { useAuth } from '../../auth/AuthContext';
import {
  DataTable,
  InlineError,
  InputField,
  LoadingState,
  Modal,
  PageHeader,
  PaginationControls,
  PrimaryButton,
  SectionCard,
  SecondaryButton,
  SelectField,
} from '../../components/ui';
import type { AsyncOption, Buku, LaporanPa, PaginationMeta, Wilayah } from '../../types';
import { formatDate, formatDateTime } from '../../utils/format';

const defaultMeta: PaginationMeta = {
  current_page: 1,
  from: null,
  last_page: 1,
  per_page: 15,
  to: null,
  total: 0,
};

export default function LaporanPaListPage() {
  const { hasAbility } = useAuth();
  const canManage = hasAbility('manage-laporan-pa');
  const [items, setItems] = useState<LaporanPa[]>([]);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [books, setBooks] = useState<Buku[]>([]);
  const [pembimbingOptions, setPembimbingOptions] = useState<AsyncOption[]>([]);
  const [anakPaOptions, setAnakPaOptions] = useState<AsyncOption[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>(defaultMeta);
  const [page, setPage] = useState(1);
  const [showDeleted, setShowDeleted] = useState(false);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [target, setTarget] = useState<LaporanPa | null>(null);
  const [filters, setFilters] = useState({
    search: '',
    wilayah_id: '',
    pembimbing_id: '',
    anak_pa_id: '',
    buku_id: '',
    start_date: '',
    end_date: '',
    sort_by: 'tanggal_pa',
    sort_direction: 'desc',
  });

  useEffect(() => {
    const loadData = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [response, wilayahData, bukuData, pembimbingData, anakData] = await Promise.all([
          fetchLaporanPa(
            {
              page,
              per_page: 12,
              ...filters,
            },
            showDeleted,
          ),
          fetchWilayahs(),
          fetchBuku({ per_page: 100 }),
          fetchPembimbingOptions({
            wilayah_id: filters.wilayah_id ? Number(filters.wilayah_id) : undefined,
            limit: 100,
          }),
          fetchAnakPaOptions({
            wilayah_id: filters.wilayah_id ? Number(filters.wilayah_id) : undefined,
            limit: 100,
          }),
        ]);

        setItems(response.data);
        setMeta(response.meta);
        setWilayahs(wilayahData);
        setBooks(bukuData.data);
        setPembimbingOptions(pembimbingData);
        setAnakPaOptions(anakData);
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadData();
  }, [filters, page, showDeleted]);

  const refresh = async () => {
    const response = await fetchLaporanPa({ page, per_page: 12, ...filters }, showDeleted);
    setItems(response.data);
    setMeta(response.meta);
  };

  const handleDeleteOrRestore = async () => {
    if (!target) {
      return;
    }

    try {
      if (showDeleted) {
        await restoreLaporanPa(target.id);
      } else {
        await deleteLaporanPa(target.id);
      }
      setTarget(null);
      await refresh();
    } catch (actionError) {
      setError(getErrorMessage(actionError));
    }
  };

  const getAnakPaLabel = (item: LaporanPa) => {
    if (item.anak_pas?.length) {
      return item.anak_pas.map((anakPa) => anakPa.nama).join(', ');
    }

    return item.anak_pa?.nama ?? '-';
  };

  if (isLoading) {
    return <LoadingState label="Memuat laporan pemuridan..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Laporan Pemuridan"
        subtitle="Pantau setiap sesi pemuridan per wilayah, pembimbing, Anak PA, dan buku yang dipakai sekaligus menjaga data terhapus tetap terlacak."
        action={
          canManage ? (
            <Link to="/laporan-pa/new">
              <PrimaryButton>Tambah Laporan PA</PrimaryButton>
            </Link>
          ) : null
        }
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 xl:grid-cols-[2fr_1fr_1fr_1fr_1fr]">
          <InputField
            label="Cari"
            placeholder="Pembimbing, Anak PA, buku, wilayah, tanggal"
            value={filters.search}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, search: event.target.value }));
            }}
          />
          <SelectField
            label="Wilayah"
            value={filters.wilayah_id}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({
                ...current,
                wilayah_id: event.target.value,
                pembimbing_id: '',
                anak_pa_id: '',
              }));
            }}
            options={[
              { label: 'Semua Wilayah', value: '' },
              ...wilayahs.map((item) => ({ label: item.nama, value: item.id })),
            ]}
          />
          <SelectField
            label="Pembimbing"
            value={filters.pembimbing_id}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({
                ...current,
                pembimbing_id: event.target.value,
              }));
            }}
            options={[
              { label: 'Semua Pembimbing', value: '' },
              ...pembimbingOptions.map((item) => ({
                label: item.nama ?? item.label,
                value: item.id,
              })),
            ]}
          />
          <SelectField
            label="Anak PA"
            value={filters.anak_pa_id}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({
                ...current,
                anak_pa_id: event.target.value,
              }));
            }}
            options={[
              { label: 'Semua Anak PA', value: '' },
              ...anakPaOptions.map((item) => ({
                label: item.nama ?? item.label,
                value: item.id,
              })),
            ]}
          />
          <SelectField
            label="Buku"
            value={filters.buku_id}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, buku_id: event.target.value }));
            }}
            options={[
              { label: 'Semua Buku', value: '' },
              ...books.map((item) => ({
                label: item.nama_buku,
                value: item.id,
              })),
            ]}
          />
        </div>

        <div className="mt-4 grid gap-4 xl:grid-cols-[1fr_1fr_1fr_1fr_auto]">
          <InputField
            label="Tanggal Mulai"
            type="date"
            value={filters.start_date}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({
                ...current,
                start_date: event.target.value,
              }));
            }}
          />
          <InputField
            label="Tanggal Selesai"
            type="date"
            value={filters.end_date}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({
                ...current,
                end_date: event.target.value,
              }));
            }}
          />
          <SelectField
            label="Urutkan"
            value={filters.sort_by}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, sort_by: event.target.value }));
            }}
            options={[
              { label: 'Tanggal PA', value: 'tanggal_pa' },
              { label: 'Bab', value: 'bab' },
              { label: 'Terbaru Dibuat', value: 'created_at' },
            ]}
          />
          <SelectField
            label="Arah"
            value={filters.sort_direction}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({
                ...current,
                sort_direction: event.target.value,
              }));
            }}
            options={[
              { label: 'Descending', value: 'desc' },
              { label: 'Ascending', value: 'asc' },
            ]}
          />
          <div className="flex items-end">
            <SecondaryButton
              type="button"
              className="w-full"
              onClick={() => {
                setPage(1);
                setShowDeleted((current) => !current);
              }}
            >
              {showDeleted ? 'Lihat Aktif' : 'Lihat Dihapus'}
            </SecondaryButton>
          </div>
        </div>
      </SectionCard>

      <DataTable
        items={items}
        emptyText={
          showDeleted
            ? 'Tidak ada laporan PA terhapus untuk filter saat ini.'
            : 'Belum ada laporan PA untuk filter saat ini.'
        }
        columns={[
          {
            label: 'Wilayah',
            render: (item) => item.wilayah?.nama ?? '-',
          },
          {
            label: 'Pembimbing',
            render: (item) => item.pembimbing?.nama ?? '-',
          },
          {
            label: 'Anak PA',
            render: (item) => getAnakPaLabel(item),
          },
          {
            label: 'Buku / Bab',
            render: (item) => (
              <div>
                <p className="font-semibold text-slatefire">{item.buku?.nama_buku ?? '-'}</p>
                <p className="mt-1 text-xs text-slate-500">Bab {item.bab}</p>
              </div>
            ),
          },
          {
            label: 'Tanggal PA',
            render: (item) => formatDate(item.tanggal_pa),
          },
          {
            label: 'Info',
            render: (item) =>
              showDeleted ? (
                <div>
                  <p className="text-xs font-semibold text-slatefire">Dihapus</p>
                  <p className="mt-1 text-xs text-slate-500">
                    {formatDateTime(item.deleted_at)}
                  </p>
                </div>
              ) : (
                <p className="text-xs text-slate-500">Tervalidasi oleh backend</p>
              ),
          },
          {
            label: 'Aksi',
            render: (item) => (
              <div className="flex flex-wrap gap-2">
                {!showDeleted && canManage ? (
                  <>
                    <Link
                      to={`/laporan-pa/${item.id}/edit`}
                      className="rounded-full border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600"
                    >
                      Ubah
                    </Link>
                    <button
                      type="button"
                      onClick={() => setTarget(item)}
                      className="rounded-full border border-red-200 px-3 py-2 text-xs font-semibold text-red-600"
                    >
                      Hapus
                    </button>
                  </>
                ) : null}
                {showDeleted && canManage ? (
                  <button
                    type="button"
                    onClick={() => setTarget(item)}
                    className="rounded-full border border-emerald-200 px-3 py-2 text-xs font-semibold text-emerald-700"
                  >
                    Pulihkan
                  </button>
                ) : null}
              </div>
            ),
          },
        ]}
      />

      <PaginationControls
        currentPage={meta.current_page}
        lastPage={meta.last_page}
        onChange={setPage}
      />

      <Modal
        open={Boolean(target)}
        title={showDeleted ? 'Pulihkan Laporan PA' : 'Hapus Laporan PA'}
        onClose={() => setTarget(null)}
      >
        <p className="text-sm leading-6 text-slate-500">
          {showDeleted
            ? `Pulihkan laporan PA ${target?.pembimbing?.nama ?? '-'} untuk ${target ? getAnakPaLabel(target) : '-'}?`
            : `Hapus sementara laporan PA ${target?.pembimbing?.nama ?? '-'} untuk ${target ? getAnakPaLabel(target) : '-'}?`}
        </p>
        <div className="mt-6 flex justify-end gap-3">
          <SecondaryButton type="button" onClick={() => setTarget(null)}>
            Batal
          </SecondaryButton>
          <PrimaryButton type="button" onClick={handleDeleteOrRestore}>
            {showDeleted ? 'Pulihkan Laporan' : 'Hapus Laporan'}
          </PrimaryButton>
        </div>
      </Modal>
    </div>
  );
}
