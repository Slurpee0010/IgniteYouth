import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  deleteAnakPa,
  fetchAnakPa,
  fetchBlesscomns,
  fetchPembimbings,
  fetchWilayahs,
  restoreAnakPa,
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
import type { AnakPa, Blesscomn, PaginationMeta, Pembimbing, Wilayah } from '../../types';
import { formatDateTime } from '../../utils/format';

const defaultMeta: PaginationMeta = {
  current_page: 1,
  from: null,
  last_page: 1,
  per_page: 15,
  to: null,
  total: 0,
};

export default function AnakPaListPage() {
  const { hasAbility } = useAuth();
  const canManage = hasAbility('manage-anak-pa');
  const [items, setItems] = useState<AnakPa[]>([]);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [blesscomns, setBlesscomns] = useState<Blesscomn[]>([]);
  const [pembimbings, setPembimbings] = useState<Pembimbing[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>(defaultMeta);
  const [page, setPage] = useState(1);
  const [showDeleted, setShowDeleted] = useState(false);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [target, setTarget] = useState<AnakPa | null>(null);
  const [filters, setFilters] = useState({
    search: '',
    wilayah_id: '',
    blesscomn_id: '',
    pembimbing_id: '',
    sort_by: 'nama',
    sort_direction: 'asc',
  });

  useEffect(() => {
    const loadData = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [response, wilayahData, blesscomnData, pembimbingData] = await Promise.all([
          fetchAnakPa(
            {
              page,
              per_page: 12,
              ...filters,
            },
            showDeleted,
          ),
          fetchWilayahs(),
          fetchBlesscomns({ per_page: 100 }),
          fetchPembimbings({ per_page: 100, sort_by: 'nama', sort_direction: 'asc' }),
        ]);
        setItems(response.data);
        setMeta(response.meta);
        setWilayahs(wilayahData);
        setBlesscomns(blesscomnData.data);
        setPembimbings(pembimbingData.data);
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadData();
  }, [filters, page, showDeleted]);

  const refresh = async () => {
    const response = await fetchAnakPa({ page, per_page: 12, ...filters }, showDeleted);
    setItems(response.data);
    setMeta(response.meta);
  };

  const handleDeleteOrRestore = async () => {
    if (!target) {
      return;
    }

    try {
      if (showDeleted) {
        await restoreAnakPa(target.id);
      } else {
        await deleteAnakPa(target.id);
      }
      setTarget(null);
      await refresh();
    } catch (actionError) {
      setError(getErrorMessage(actionError));
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat data Anak PA..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Data Anak PA"
        subtitle="Kelola murid yang dibimbing, mentor utamanya, dan buku yang sedang dipakai untuk memudahkan pemetaan pemuridan."
        action={
          canManage ? (
            <Link to="/anak-pa/new">
              <PrimaryButton>Tambah Anak PA</PrimaryButton>
            </Link>
          ) : null
        }
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 xl:grid-cols-[2fr_1fr_1fr_1fr_1fr_1fr_auto]">
          <InputField
            label="Cari"
            placeholder="Nama, email, atau nomor WA"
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
              setFilters((current) => ({ ...current, wilayah_id: event.target.value }));
            }}
            options={[
              { label: 'Semua Wilayah', value: '' },
              ...wilayahs.map((item) => ({ label: item.nama, value: item.id })),
            ]}
          />
          <SelectField
            label="Blesscomn"
            value={filters.blesscomn_id}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({
                ...current,
                blesscomn_id: event.target.value,
              }));
            }}
            options={[
              { label: 'Semua Blesscomn', value: '' },
              ...blesscomns.map((item) => ({
                label: item.nama_blesscomn,
                value: item.id,
              })),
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
              ...pembimbings.map((item) => ({
                label: item.nama,
                value: item.id,
              })),
            ]}
          />
          <SelectField
            label="Urutkan"
            value={filters.sort_by}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, sort_by: event.target.value }));
            }}
            options={[
              { label: 'Nama', value: 'nama' },
              { label: 'Email', value: 'email' },
              { label: 'Nomor WA', value: 'nomor_wa' },
              { label: 'Terbaru', value: 'created_at' },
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
              { label: 'Ascending', value: 'asc' },
              { label: 'Descending', value: 'desc' },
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
            ? 'Tidak ada Anak PA terhapus untuk filter saat ini.'
            : 'Belum ada Anak PA untuk filter saat ini.'
        }
        columns={[
          {
            label: 'Anak PA',
            render: (item) => (
              <div>
                <p className="font-semibold text-slatefire">{item.nama}</p>
                <p className="mt-1 text-xs text-slate-500">{item.email ?? item.nomor_wa ?? '-'}</p>
              </div>
            ),
          },
          {
            label: 'Wilayah',
            render: (item) => item.wilayah?.nama ?? '-',
          },
          {
            label: 'Pembimbing',
            render: (item) => item.pembimbing?.nama ?? '-',
          },
          {
            label: 'Blesscomn',
            render: (item) => item.blesscomn?.nama_blesscomn ?? '-',
          },
          {
            label: 'Buku',
            render: (item) => item.buku?.nama_buku ?? item.buku_lainnya ?? '-',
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
                <p className="text-xs text-slate-500">Siap dipetakan ke laporan PA</p>
              ),
          },
          {
            label: 'Aksi',
            render: (item) => (
              <div className="flex flex-wrap gap-2">
                {!showDeleted && canManage ? (
                  <>
                    <Link
                      to={`/anak-pa/${item.id}/edit`}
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
        title={showDeleted ? 'Pulihkan Anak PA' : 'Hapus Anak PA'}
        onClose={() => setTarget(null)}
      >
        <p className="text-sm leading-6 text-slate-500">
          {showDeleted
            ? `Pulihkan ${target?.nama} ke daftar aktif?`
            : `Hapus sementara ${target?.nama}? Data tetap dapat dipulihkan sewaktu-waktu.`}
        </p>
        <div className="mt-6 flex justify-end gap-3">
          <SecondaryButton type="button" onClick={() => setTarget(null)}>
            Batal
          </SecondaryButton>
          <PrimaryButton type="button" onClick={handleDeleteOrRestore}>
            {showDeleted ? 'Pulihkan Anak PA' : 'Hapus Anak PA'}
          </PrimaryButton>
        </div>
      </Modal>
    </div>
  );
}
