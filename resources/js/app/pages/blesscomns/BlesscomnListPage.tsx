import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  deleteBlesscomn,
  fetchBlesscomns,
  fetchWilayahs,
  restoreBlesscomn,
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
  StatusBadge,
} from '../../components/ui';
import type { Blesscomn, PaginationMeta, Wilayah } from '../../types';
import { formatDate, formatDateTime } from '../../utils/format';

const defaultMeta: PaginationMeta = {
  current_page: 1,
  from: null,
  last_page: 1,
  per_page: 15,
  to: null,
  total: 0,
};

export default function BlesscomnListPage() {
  const { hasAbility } = useAuth();
  const canManage = hasAbility('manage-blesscomns');
  const [items, setItems] = useState<Blesscomn[]>([]);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>(defaultMeta);
  const [page, setPage] = useState(1);
  const [showDeleted, setShowDeleted] = useState(false);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [target, setTarget] = useState<Blesscomn | null>(null);
  const [filters, setFilters] = useState({
    search: '',
    status_blesscomn: '',
    wilayah_id: '',
  });

  useEffect(() => {
    const loadData = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [response, wilayahResponse] = await Promise.all([
          fetchBlesscomns(
            {
              page,
              per_page: 12,
              ...filters,
            },
            showDeleted,
          ),
          fetchWilayahs(),
        ]);
        setItems(response.data);
        setMeta(response.meta);
        setWilayahs(wilayahResponse);
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadData();
  }, [filters, page, showDeleted]);

  const refresh = async () => {
    const response = await fetchBlesscomns(
      { page, per_page: 12, ...filters },
      showDeleted,
    );
    setItems(response.data);
    setMeta(response.meta);
  };

  const handleDeleteOrRestore = async () => {
    if (!target) {
      return;
    }

    try {
      if (showDeleted) {
        await restoreBlesscomn(target.id);
      } else {
        await deleteBlesscomn(target.id);
      }
      setTarget(null);
      await refresh();
    } catch (actionError) {
      setError(getErrorMessage(actionError));
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat data Blesscomn..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Data Master Blesscomn"
        subtitle="Kelola data master komunitas, jaga jejak relasi hasil split, dan pulihkan data yang dihapus sementara saat diperlukan."
        action={
          canManage ? (
            <Link to="/blesscomns/new">
              <PrimaryButton>Tambah Blesscomn</PrimaryButton>
            </Link>
          ) : null
        }
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 lg:grid-cols-[2fr_1fr_1fr_auto]">
          <InputField
            label="Cari"
            placeholder="Kode, nama, ketua, atau wilayah"
            value={filters.search}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, search: event.target.value }));
            }}
          />
          <SelectField
            label="Status"
            value={filters.status_blesscomn}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({
                ...current,
                status_blesscomn: event.target.value,
              }));
            }}
            options={[
              { label: 'Semua Status', value: '' },
              { label: 'Aktif', value: 'aktif' },
              { label: 'Kurang Aktif', value: 'kurang_aktif' },
              { label: 'Tidak Aktif', value: 'tidak_aktif' },
            ]}
          />
          <SelectField
            label="Wilayah"
            value={filters.wilayah_id}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({
                ...current,
                wilayah_id: event.target.value,
              }));
            }}
            options={[
              { label: 'Semua Wilayah', value: '' },
              ...wilayahs.map((item) => ({
                label: `${item.kode} - ${item.nama}`,
                value: item.id,
              })),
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
            ? 'Tidak ada Blesscomn terhapus untuk filter saat ini.'
            : 'Tidak ada Blesscomn untuk filter saat ini.'
        }
        columns={[
          {
            label: 'Kode',
            render: (item) => (
              <div>
                <p className="font-semibold text-slatefire">{item.id_blesscomn}</p>
                <p className="mt-1 text-xs text-slate-500">
                  Terbentuk {formatDate(item.tanggal_blesscomn_terbentuk)}
                </p>
              </div>
            ),
          },
          {
            label: 'Blesscomn',
            render: (item) => (
              <div>
                <Link className="font-semibold text-ember-600" to={`/blesscomns/${item.id}/members`}>{item.nama_blesscomn} →</Link>
                <p className="mt-1 text-xs text-slate-500">{item.ketua_blesscomn}</p>
              </div>
            ),
          },
          {
            label: 'Wilayah',
            render: (item) => item.wilayah?.nama ?? item.wilayah_blesscomn,
          },
          {
            label: 'Status',
            render: (item) => <StatusBadge value={item.status_blesscomn} />,
          },
          {
            label: 'Sumber',
            render: (item) => <StatusBadge value={item.created_source} />,
          },
          {
            label: 'Induk',
            render: (item) => item.parent?.nama_blesscomn ?? '-',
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
                <p className="text-xs text-slate-500">
                  {item.children_count ?? 0} Blesscomn turunan
                </p>
              ),
          },
          {
            label: 'Aksi',
            render: (item) => (
              <div className="flex flex-wrap gap-2">
                {!showDeleted && canManage ? (
                  <>
                    <Link
                      to={`/blesscomns/${item.id}/edit`}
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
        title={showDeleted ? 'Pulihkan Blesscomn' : 'Hapus Blesscomn'}
        onClose={() => setTarget(null)}
      >
        <p className="text-sm leading-6 text-slate-500">
          {showDeleted
            ? `Pulihkan ${target?.nama_blesscomn} kembali ke daftar data master aktif?`
            : `Hapus sementara ${target?.nama_blesscomn}? Data tetap bisa dipulihkan dan jejak auditnya akan tetap tersimpan.`}
        </p>
        <div className="mt-6 flex justify-end gap-3">
          <SecondaryButton type="button" onClick={() => setTarget(null)}>
            Batal
          </SecondaryButton>
          <PrimaryButton type="button" onClick={handleDeleteOrRestore}>
            {showDeleted ? 'Pulihkan Blesscomn' : 'Hapus Blesscomn'}
          </PrimaryButton>
        </div>
      </Modal>
    </div>
  );
}
