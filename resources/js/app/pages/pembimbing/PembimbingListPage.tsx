import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  deletePembimbing,
  fetchBlesscomns,
  fetchPembimbings,
  fetchWilayahs,
  restorePembimbing,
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
import type { Blesscomn, PaginationMeta, Pembimbing, Wilayah } from '../../types';
import { formatDateTime } from '../../utils/format';

const defaultMeta: PaginationMeta = {
  current_page: 1,
  from: null,
  last_page: 1,
  per_page: 15,
  to: null,
  total: 0,
};

export default function PembimbingListPage() {
  const { hasAbility } = useAuth();
  const canManage = hasAbility('manage-pembimbing');
  const [items, setItems] = useState<Pembimbing[]>([]);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [blesscomns, setBlesscomns] = useState<Blesscomn[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>(defaultMeta);
  const [page, setPage] = useState(1);
  const [showDeleted, setShowDeleted] = useState(false);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [target, setTarget] = useState<Pembimbing | null>(null);
  const [filters, setFilters] = useState({
    search: '',
    wilayah_id: '',
    blesscomn_id: '',
    sort_by: 'nama',
    sort_direction: 'asc',
  });

  useEffect(() => {
    const loadData = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [response, wilayahData, blesscomnData] = await Promise.all([
          fetchPembimbings(
            {
              page,
              per_page: 12,
              ...filters,
            },
            showDeleted,
          ),
          fetchWilayahs(),
          fetchBlesscomns({ per_page: 100 }),
        ]);
        setItems(response.data);
        setMeta(response.meta);
        setWilayahs(wilayahData);
        setBlesscomns(blesscomnData.data);
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadData();
  }, [filters, page, showDeleted]);

  const refresh = async () => {
    const response = await fetchPembimbings({ page, per_page: 12, ...filters }, showDeleted);
    setItems(response.data);
    setMeta(response.meta);
  };

  const handleDeleteOrRestore = async () => {
    if (!target) {
      return;
    }

    try {
      if (showDeleted) {
        await restorePembimbing(target.id);
      } else {
        await deletePembimbing(target.id);
      }
      setTarget(null);
      await refresh();
    } catch (actionError) {
      setError(getErrorMessage(actionError));
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat data pembimbing..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Data Pembimbing"
        subtitle="Kelola mentor, relasi mentor bertingkat, dan sinkronisasi Anak PA langsung dari halaman pembimbing."
        action={
          canManage ? (
            <Link to="/pembimbing/new">
              <PrimaryButton>Tambah Pembimbing</PrimaryButton>
            </Link>
          ) : null
        }
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 xl:grid-cols-[2fr_1fr_1fr_1fr_1fr_auto]">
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
            ? 'Tidak ada pembimbing terhapus untuk filter saat ini.'
            : 'Belum ada pembimbing untuk filter saat ini.'
        }
        columns={[
          {
            label: 'Pembimbing',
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
            label: 'Blesscomn',
            render: (item) => item.blesscomn?.nama_blesscomn ?? '-',
          },
          {
            label: 'Mentor',
            render: (item) => item.parent?.nama ?? '-',
          },
          {
            label: 'Buku',
            render: (item) => item.buku?.nama_buku ?? item.buku_lainnya ?? '-',
          },
          {
            label: 'Anak PA',
            render: (item) => item.anak_pa_count ?? 0,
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
                <p className="text-xs text-slate-500">Siap untuk laporan pemuridan</p>
              ),
          },
          {
            label: 'Aksi',
            render: (item) => (
              <div className="flex flex-wrap gap-2">
                {!showDeleted && canManage ? (
                  <>
                    <Link
                      to={`/pembimbing/${item.id}/edit`}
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
        title={showDeleted ? 'Pulihkan Pembimbing' : 'Hapus Pembimbing'}
        onClose={() => setTarget(null)}
      >
        <p className="text-sm leading-6 text-slate-500">
          {showDeleted
            ? `Pulihkan ${target?.nama} ke daftar aktif?`
            : `Hapus sementara ${target?.nama}? Seluruh relasi tetap tercatat dan bisa dipulihkan.`}
        </p>
        <div className="mt-6 flex justify-end gap-3">
          <SecondaryButton type="button" onClick={() => setTarget(null)}>
            Batal
          </SecondaryButton>
          <PrimaryButton type="button" onClick={handleDeleteOrRestore}>
            {showDeleted ? 'Pulihkan Pembimbing' : 'Hapus Pembimbing'}
          </PrimaryButton>
        </div>
      </Modal>
    </div>
  );
}
