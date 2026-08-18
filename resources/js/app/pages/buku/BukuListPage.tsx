import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { deleteBuku, fetchBuku, restoreBuku } from '../../api';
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
import type { Buku, PaginationMeta } from '../../types';
import { formatDateTime } from '../../utils/format';

const defaultMeta: PaginationMeta = {
  current_page: 1,
  from: null,
  last_page: 1,
  per_page: 15,
  to: null,
  total: 0,
};

export default function BukuListPage() {
  const { hasAbility } = useAuth();
  const canManage = hasAbility('manage-books');
  const [items, setItems] = useState<Buku[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>(defaultMeta);
  const [page, setPage] = useState(1);
  const [showDeleted, setShowDeleted] = useState(false);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [target, setTarget] = useState<Buku | null>(null);
  const [filters, setFilters] = useState({
    search: '',
    jenis_buku: '',
    sort_by: 'created_at',
    sort_direction: 'desc',
  });

  useEffect(() => {
    const loadData = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const response = await fetchBuku(
          {
            page,
            per_page: 12,
            ...filters,
          },
          showDeleted,
        );
        setItems(response.data);
        setMeta(response.meta);
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadData();
  }, [filters, page, showDeleted]);

  const refresh = async () => {
    const response = await fetchBuku({ page, per_page: 12, ...filters }, showDeleted);
    setItems(response.data);
    setMeta(response.meta);
  };

  const handleDeleteOrRestore = async () => {
    if (!target) {
      return;
    }

    try {
      if (showDeleted) {
        await restoreBuku(target.id);
      } else {
        await deleteBuku(target.id);
      }

      setTarget(null);
      await refresh();
    } catch (actionError) {
      setError(getErrorMessage(actionError));
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat data buku..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Data Buku Pemuridan"
        subtitle="Kelola master buku resmi dan buku tambahan yang dipakai pada proses pemuridan beserta jumlah bab untuk form laporan dinamis."
        action={
          canManage ? (
            <Link to="/buku/new">
              <PrimaryButton>Tambah Buku</PrimaryButton>
            </Link>
          ) : null
        }
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 xl:grid-cols-[2fr_1fr_1fr_1fr_auto]">
          <InputField
            label="Cari"
            placeholder="Kode atau nama buku"
            value={filters.search}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, search: event.target.value }));
            }}
          />
          <SelectField
            label="Jenis Buku"
            value={filters.jenis_buku}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, jenis_buku: event.target.value }));
            }}
            options={[
              { label: 'Semua Jenis', value: '' },
              { label: 'Pemuridan Resmi GKKD', value: 'Pemuridan Resmi GKKD' },
              { label: 'Buku Lainnya', value: 'Buku Lainnya' },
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
              { label: 'Terbaru', value: 'created_at' },
              { label: 'Kode Buku', value: 'id_buku' },
              { label: 'Nama Buku', value: 'nama_buku' },
              { label: 'Jumlah Bab', value: 'jumlah_bab' },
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
            ? 'Tidak ada buku terhapus untuk filter saat ini.'
            : 'Belum ada buku untuk filter saat ini.'
        }
        columns={[
          {
            label: 'Kode',
            render: (item) => item.id_buku,
          },
          {
            label: 'Nama Buku',
            render: (item) => item.nama_buku,
          },
          {
            label: 'Jenis',
            render: (item) => item.jenis_buku,
          },
          {
            label: 'Jumlah Bab',
            render: (item) => item.jumlah_bab,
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
                <p className="text-xs text-slate-500">Siap dipakai di form laporan</p>
              ),
          },
          {
            label: 'Aksi',
            render: (item) => (
              <div className="flex flex-wrap gap-2">
                {!showDeleted && canManage ? (
                  <>
                    <Link
                      to={`/buku/${item.id}/edit`}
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
        title={showDeleted ? 'Pulihkan Buku' : 'Hapus Buku'}
        onClose={() => setTarget(null)}
      >
        <p className="text-sm leading-6 text-slate-500">
          {showDeleted
            ? `Pulihkan ${target?.nama_buku} ke daftar buku aktif?`
            : `Hapus sementara ${target?.nama_buku}? Buku tetap dapat dipulihkan bersama jejak auditnya.`}
        </p>
        <div className="mt-6 flex justify-end gap-3">
          <SecondaryButton type="button" onClick={() => setTarget(null)}>
            Batal
          </SecondaryButton>
          <PrimaryButton type="button" onClick={handleDeleteOrRestore}>
            {showDeleted ? 'Pulihkan Buku' : 'Hapus Buku'}
          </PrimaryButton>
        </div>
      </Modal>
    </div>
  );
}
