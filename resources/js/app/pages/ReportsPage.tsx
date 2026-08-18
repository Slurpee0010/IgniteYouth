import { useEffect, useMemo, useState } from 'react';
import { fetchReport, fetchWilayahs } from '../api';
import { getErrorMessage } from '../api/client';
import {
  DataTable,
  InlineError,
  InputField,
  LoadingState,
  PageHeader,
  SectionCard,
  SelectField,
  StatusBadge,
} from '../components/ui';
import type { Wilayah } from '../types';
import { formatDate, formatDateTime } from '../utils/format';

type ReportTab =
  | 'activity'
  | 'splits'
  | 'average-attendance'
  | 'newcomers'
  | 'inactive'
  | 'deleted'
  | 'new-blesscomn';

const tabOptions: Array<{ label: string; value: ReportTab }> = [
  { label: 'Frekuensi Aktivitas', value: 'activity' },
  { label: 'Riwayat Split', value: 'splits' },
  { label: 'Rata-rata Kehadiran', value: 'average-attendance' },
  { label: 'Orang Baru', value: 'newcomers' },
  { label: 'Kurang Aktif / Tidak Aktif', value: 'inactive' },
  { label: 'Blesscomn Dihapus', value: 'deleted' },
  { label: 'Blesscomn Baru', value: 'new-blesscomn' },
];

const endpointMap: Record<ReportTab, string> = {
  activity: '/reports/activity',
  splits: '/reports/splits',
  'average-attendance': '/reports/average-attendance',
  newcomers: '/reports/newcomers',
  inactive: '/reports/inactive',
  deleted: '/reports/deleted',
  'new-blesscomn': '/reports/new-blesscomn',
};

export default function ReportsPage() {
  const [tab, setTab] = useState<ReportTab>('activity');
  const [rows, setRows] = useState<Array<Record<string, unknown>>>([]);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [meta, setMeta] = useState<Record<string, unknown> | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [filters, setFilters] = useState({
    search: '',
    wilayah_id: '',
    start_date: '',
    end_date: '',
    created_source: '',
    less_active_min_days: '30',
    less_active_max_days: '60',
    inactive_days: '60',
  });

  useEffect(() => {
    const loadReport = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [payload, wilayahData] = await Promise.all([
          fetchReport(endpointMap[tab], {
            search: filters.search || undefined,
            wilayah_id: filters.wilayah_id ? Number(filters.wilayah_id) : undefined,
            start_date: filters.start_date || undefined,
            end_date: filters.end_date || undefined,
            created_source:
              tab === 'new-blesscomn' ? filters.created_source || undefined : undefined,
            less_active_min_days:
              tab === 'inactive' ? Number(filters.less_active_min_days) : undefined,
            less_active_max_days:
              tab === 'inactive' ? Number(filters.less_active_max_days) : undefined,
            inactive_days: tab === 'inactive' ? Number(filters.inactive_days) : undefined,
          }),
          fetchWilayahs(),
        ]);
        setRows(payload.data);
        setMeta((payload.meta as Record<string, unknown> | undefined) ?? null);
        setWilayahs(wilayahData);
      } catch (reportError) {
        setError(getErrorMessage(reportError));
      } finally {
        setIsLoading(false);
      }
    };

    loadReport();
  }, [filters, tab]);

  const columns = useMemo(() => {
    switch (tab) {
      case 'activity':
        return [
          { label: 'Blesscomn', render: (item: Record<string, unknown>) => item.nama_blesscomn as string },
          { label: 'Wilayah', render: (item: Record<string, unknown>) => item.wilayah_blesscomn as string },
          { label: 'Jumlah Aktivitas', render: (item: Record<string, unknown>) => item.activity_count as number },
          { label: 'Kehadiran Terakhir', render: (item: Record<string, unknown>) => formatDate(item.last_attendance_date as string) },
          { label: 'Turunan', render: (item: Record<string, unknown>) => item.children_count as number },
        ];
      case 'splits':
        return [
          {
            label: 'Blesscomn Asal',
            render: (item: Record<string, unknown>) =>
              ((item.parent_blesscomn as { nama_blesscomn?: string })?.nama_blesscomn as string) ??
              '-',
          },
          {
            label: 'Blesscomn Baru',
            render: (item: Record<string, unknown>) =>
              ((item.new_blesscomn as { nama_blesscomn?: string })?.nama_blesscomn as string) ??
              (item.nama_blesscomn_baru as string),
          },
          { label: 'Wilayah', render: (item: Record<string, unknown>) => item.wilayah_blesscomn_baru as string },
          { label: 'Terbentuk', render: (item: Record<string, unknown>) => formatDate(item.tanggal_blesscomn_terbentuk as string) },
          { label: 'Dibuat Oleh', render: (item: Record<string, unknown>) => (item.created_by as string) ?? '-' },
        ];
      case 'average-attendance':
        return [
          { label: 'Blesscomn', render: (item: Record<string, unknown>) => item.nama_blesscomn as string },
          { label: 'Wilayah', render: (item: Record<string, unknown>) => item.wilayah_blesscomn as string },
          { label: 'Rata-rata Kehadiran', render: (item: Record<string, unknown>) => item.average_grandtotal as number },
          { label: 'Jumlah Laporan', render: (item: Record<string, unknown>) => item.reports_count as number },
        ];
      case 'newcomers':
        return [
          { label: 'Blesscomn', render: (item: Record<string, unknown>) => item.nama_blesscomn as string },
          { label: 'Wilayah', render: (item: Record<string, unknown>) => item.wilayah_blesscomn as string },
          { label: 'Orang Baru', render: (item: Record<string, unknown>) => item.newcomers_total as number },
          { label: 'Jumlah Laporan', render: (item: Record<string, unknown>) => item.reports_count as number },
        ];
      case 'inactive':
        return [
          { label: 'Blesscomn', render: (item: Record<string, unknown>) => item.nama_blesscomn as string },
          { label: 'Wilayah', render: (item: Record<string, unknown>) => item.wilayah_blesscomn as string },
          { label: 'Kehadiran Terakhir', render: (item: Record<string, unknown>) => formatDate(item.last_attendance_date as string) },
          { label: 'Hari Sejak Kehadiran Terakhir', render: (item: Record<string, unknown>) => item.days_since_last_attendance as number },
          {
            label: 'Kategori',
            render: (item: Record<string, unknown>) => (
              <StatusBadge value={(item.activity_category as string) ?? 'inactive'} />
            ),
          },
        ];
      case 'deleted':
        return [
          { label: 'Blesscomn', render: (item: Record<string, unknown>) => item.nama_blesscomn as string },
          { label: 'Wilayah', render: (item: Record<string, unknown>) => item.wilayah_blesscomn as string },
          { label: 'Dihapus Pada', render: (item: Record<string, unknown>) => formatDateTime(item.deleted_at as string) },
          { label: 'Dihapus Oleh', render: (item: Record<string, unknown>) => (item.deleted_by as string) ?? '-' },
          { label: 'Induk', render: (item: Record<string, unknown>) => (item.parent_blesscomn as string) ?? '-' },
        ];
      case 'new-blesscomn':
      default:
        return [
          { label: 'Blesscomn', render: (item: Record<string, unknown>) => item.nama_blesscomn as string },
          { label: 'Wilayah', render: (item: Record<string, unknown>) => item.wilayah_blesscomn as string },
          { label: 'Dibuat Pada', render: (item: Record<string, unknown>) => formatDateTime(item.created_at as string) },
          {
            label: 'Sumber',
            render: (item: Record<string, unknown>) => (
              <StatusBadge value={(item.created_source as string) ?? 'manual'} />
            ),
          },
          { label: 'Induk', render: (item: Record<string, unknown>) => (item.parent_blesscomn as string) ?? '-' },
        ];
    }
  }, [tab]);

  const thresholds = (meta?.thresholds as Record<string, number> | undefined) ?? {};

  if (isLoading) {
    return <LoadingState label="Memuat laporan..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Laporan & Analitik"
        subtitle="Bandingkan frekuensi aktivitas, hasil split, kualitas kehadiran, pertumbuhan orang baru, dan status siklus hidup di seluruh jaringan Blesscomn."
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 xl:grid-cols-[1.6fr_1fr_1fr_1fr]">
          <SelectField
            label="Laporan"
            value={tab}
            onChange={(event) => setTab(event.target.value as ReportTab)}
            options={tabOptions}
          />
          <SelectField
            label="Wilayah"
            value={filters.wilayah_id}
            onChange={(event) =>
              setFilters((current) => ({ ...current, wilayah_id: event.target.value }))
            }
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
            onChange={(event) =>
              setFilters((current) => ({ ...current, start_date: event.target.value }))
            }
          />
          <InputField
            label="Tanggal Selesai"
            type="date"
            value={filters.end_date}
            onChange={(event) =>
              setFilters((current) => ({ ...current, end_date: event.target.value }))
            }
          />
        </div>

        <div className="mt-4 grid gap-4 xl:grid-cols-[2fr_1fr_1fr_1fr]">
          <InputField
            label="Cari"
            placeholder="Saring laporan saat ini"
            value={filters.search}
            onChange={(event) =>
              setFilters((current) => ({ ...current, search: event.target.value }))
            }
          />

          {tab === 'new-blesscomn' ? (
            <SelectField
              label="Sumber Pembuatan"
              value={filters.created_source}
              onChange={(event) =>
                setFilters((current) => ({
                  ...current,
                  created_source: event.target.value,
                }))
              }
              options={[
                { label: 'Semua Sumber', value: '' },
                { label: 'Manual', value: 'manual' },
                { label: 'Split', value: 'split' },
              ]}
            />
          ) : null}

          {tab === 'inactive' ? (
            <>
              <InputField
                label="Batas Minimum Kurang Aktif (Hari)"
                type="number"
                min={1}
                value={filters.less_active_min_days}
                onChange={(event) =>
                  setFilters((current) => ({
                    ...current,
                    less_active_min_days: event.target.value,
                  }))
                }
              />
              <InputField
                label="Batas Maksimum Kurang Aktif (Hari)"
                type="number"
                min={1}
                value={filters.less_active_max_days}
                onChange={(event) =>
                  setFilters((current) => ({
                    ...current,
                    less_active_max_days: event.target.value,
                  }))
                }
              />
              <InputField
                label="Batas Tidak Aktif (Hari)"
                type="number"
                min={1}
                value={filters.inactive_days}
                onChange={(event) =>
                  setFilters((current) => ({
                    ...current,
                    inactive_days: event.target.value,
                  }))
                }
              />
            </>
          ) : null}
        </div>

        {tab === 'inactive' && meta ? (
          <div className="mt-4 rounded-2xl border border-amber-100 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Ambang yang digunakan: kurang aktif {thresholds.less_active_min_days ?? '-'}-
            {thresholds.less_active_max_days ?? '-'} hari, tidak aktif mulai{' '}
            {thresholds.inactive_days ?? '-'} hari.
          </div>
        ) : null}
      </SectionCard>

      <DataTable
        items={rows}
        emptyText="Tidak ada data laporan untuk filter saat ini."
        columns={columns}
      />
    </div>
  );
}
