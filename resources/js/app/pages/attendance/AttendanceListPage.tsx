import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import {
  deleteAttendance,
  fetchAttendance,
  fetchBlesscomns,
  fetchWilayahs,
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
import type {
  AttendanceReport,
  Blesscomn,
  PaginationMeta,
  Wilayah,
} from '../../types';
import { formatDate } from '../../utils/format';

const defaultMeta: PaginationMeta = {
  current_page: 1,
  from: null,
  last_page: 1,
  per_page: 15,
  to: null,
  total: 0,
};

export default function AttendanceListPage() {
  const { hasAbility } = useAuth();
  const canManage = hasAbility('manage-attendance');
  const [items, setItems] = useState<AttendanceReport[]>([]);
  const [options, setOptions] = useState<Blesscomn[]>([]);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>(defaultMeta);
  const [page, setPage] = useState(1);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [target, setTarget] = useState<AttendanceReport | null>(null);
  const [filters, setFilters] = useState({
    search: '',
    blesscomn_id: '',
    wilayah_id: '',
    start_date: '',
    end_date: '',
  });

  useEffect(() => {
    const loadData = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [attendanceResponse, blesscomnResponse, wilayahResponse] = await Promise.all([
          fetchAttendance({ page, per_page: 12, ...filters }),
          fetchBlesscomns({ per_page: 100 }),
          fetchWilayahs(),
        ]);

        setItems(attendanceResponse.data);
        setMeta(attendanceResponse.meta);
        setOptions(blesscomnResponse.data);
        setWilayahs(wilayahResponse);
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadData();
  }, [filters, page]);

  const refresh = async () => {
    const attendanceResponse = await fetchAttendance({
      page,
      per_page: 12,
      ...filters,
    });

    setItems(attendanceResponse.data);
    setMeta(attendanceResponse.meta);
  };

  const handleDelete = async () => {
    if (!target) {
      return;
    }

    try {
      await deleteAttendance(target.id);
      setTarget(null);
      await refresh();
    } catch (deleteError) {
      setError(getErrorMessage(deleteError));
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat laporan kehadiran..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Laporan Kehadiran"
        subtitle="Pantau kehadiran, orang baru, dan aktivitas wilayah dengan pelaporan harian per Blesscomn yang aman dari duplikasi."
        action={
          canManage ? (
            <Link to="/attendance/new">
              <PrimaryButton>Tambah Laporan</PrimaryButton>
            </Link>
          ) : null
        }
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 lg:grid-cols-[2fr_1fr_1fr_1fr_1fr]">
          <InputField
            label="Cari"
            placeholder="Kode atau nama Blesscomn"
            value={filters.search}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, search: event.target.value }));
            }}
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
              ...options.map((item) => ({
                label: `${item.id_blesscomn} - ${item.nama_blesscomn}`,
                value: item.id,
              })),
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
        </div>
      </SectionCard>

      <DataTable
        items={items}
        emptyText="Tidak ada laporan kehadiran untuk filter saat ini."
        columns={[
          {
            label: 'Blesscomn',
            render: (item) => (
              <div>
                <p className="font-semibold text-slatefire">
                  {item.blesscomn?.nama_blesscomn ?? '-'}
                </p>
                <p className="mt-1 text-xs text-slate-500">
                  {item.blesscomn?.id_blesscomn ?? '-'}
                </p>
              </div>
            ),
          },
          {
            label: 'Tanggal',
            render: (item) => formatDate(item.tanggal_blesscomn),
          },
          {
            label: 'Snapshot Wilayah',
            render: (item) => item.wilayah?.nama ?? item.wilayah_blesscomn_snapshot,
          },
          {
            label: 'Kehadiran',
            render: (item) => `${item.jumlah_kehadiran_pria} / ${item.jumlah_kehadiran_wanita}`,
          },
          {
            label: 'Total',
            render: (item) => item.total_priadanwanita,
          },
          {
            label: 'Orang Baru',
            render: (item) => item.total_orangbaru_priadanwanita,
          },
          {
            label: 'Aksi',
            render: (item) => (
              <div className="flex flex-wrap gap-2">
                {canManage ? (
                  <>
                    <Link
                      to={`/attendance/${item.id}/edit`}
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
                ) : (
                  <span className="text-xs text-slate-400">Hanya baca</span>
                )}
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
        title="Hapus laporan kehadiran"
        onClose={() => setTarget(null)}
      >
        <p className="text-sm leading-6 text-slate-500">
          Hapus laporan kehadiran untuk {target?.blesscomn?.nama_blesscomn} pada{' '}
          {formatDate(target?.tanggal_blesscomn)}?
        </p>
        <div className="mt-6 flex justify-end gap-3">
          <SecondaryButton type="button" onClick={() => setTarget(null)}>
            Batal
          </SecondaryButton>
          <PrimaryButton type="button" onClick={handleDelete}>
            Hapus Laporan
          </PrimaryButton>
        </div>
      </Modal>
    </div>
  );
}
