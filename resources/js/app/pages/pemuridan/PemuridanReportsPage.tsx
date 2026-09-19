import type { JSX } from 'react';
import { useEffect, useMemo, useState } from 'react';
import { fetchPemuridanReports, fetchWilayahs } from '../../api';
import { getErrorMessage } from '../../api/client';
import {
  DataTable,
  InlineError,
  InputField,
  LoadingState,
  MiniBarChart,
  PageHeader,
  SecondaryButton,
  SectionCard,
  SelectField,
  StatusBadge,
  SummaryCard,
} from '../../components/ui';
import { DistributionRingChart } from '../../components/dashboard-charts';
import type { PemuridanReports, Wilayah } from '../../types';
import { formatDate, formatDateTime } from '../../utils/format';

const quickRanges = [
  { label: '30 Hari', days: 30 },
  { label: '90 Hari', days: 90 },
  { label: '180 Hari', days: 180 },
  { label: '365 Hari', days: 365 },
] as const;

type LeaderboardMode =
  | 'frequency'
  | 'most_diligent'
  | 'most_children'
  | 'new_children';
type ActivityMode = 'all' | 'active' | 'less_active' | 'inactive';
type DeletedMode = 'pembimbing' | 'anak_pa' | 'laporan_pa';
type NewRangeMode =
  | 'pembimbing_baru'
  | 'anak_pa_baru'
  | 'relasi_pemuridan_baru'
  | 'laporan_pa_baru';

function todayOffset(days: number) {
  const end = new Date();
  const start = new Date();
  start.setDate(end.getDate() - days);

  return {
    start: start.toISOString().slice(0, 10),
    end: end.toISOString().slice(0, 10),
  };
}

export default function PemuridanReportsPage() {
  const [reports, setReports] = useState<PemuridanReports | null>(null);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [leaderboardMode, setLeaderboardMode] =
    useState<LeaderboardMode>('frequency');
  const [activityMode, setActivityMode] = useState<ActivityMode>('all');
  const [deletedMode, setDeletedMode] = useState<DeletedMode>('pembimbing');
  const [newRangeMode, setNewRangeMode] =
    useState<NewRangeMode>('pembimbing_baru');
  const [filters, setFilters] = useState(() => {
    const defaultRange = todayOffset(90);

    return {
      wilayah_id: '',
      start_date: defaultRange.start,
      end_date: defaultRange.end,
    };
  });

  useEffect(() => {
    const loadReport = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [reportData, wilayahData] = await Promise.all([
          fetchPemuridanReports({
            wilayah_id: filters.wilayah_id || undefined,
            start_date: filters.start_date || undefined,
            end_date: filters.end_date || undefined,
          }),
          fetchWilayahs(),
        ]);

        setReports(reportData);
        setWilayahs(wilayahData);
      } catch (reportError) {
        setError(getErrorMessage(reportError));
      } finally {
        setIsLoading(false);
      }
    };

    loadReport();
  }, [filters]);

  const activityDistribution = useMemo(
    () =>
      reports
        ? [
            {
              key: 'active',
              label: 'Aktif',
              value: reports.activity_status.summary.active,
            },
            {
              key: 'less_active',
              label: 'Kurang Aktif',
              value: reports.activity_status.summary.less_active,
            },
            {
              key: 'inactive',
              label: 'Tidak Aktif',
              value: reports.activity_status.summary.inactive,
            },
          ]
        : [],
    [reports],
  );

  const growthDistribution = useMemo(
    () =>
      reports
        ? [
            {
              key: 'pembimbing_baru',
              label: 'Pembimbing Baru',
              value: reports.new_range.summary.pembimbing_baru,
            },
            {
              key: 'anak_pa_baru',
              label: 'Anak PA Baru',
              value: reports.new_range.summary.anak_pa_baru,
            },
            {
              key: 'relasi_pemuridan_baru',
              label: 'Relasi Baru',
              value: reports.new_range.summary.relasi_pemuridan_baru,
            },
            {
              key: 'laporan_pa_baru',
              label: 'Laporan Baru',
              value: reports.new_range.summary.laporan_pa_baru,
            },
          ]
        : [],
    [reports],
  );

  const leaderboardData = useMemo(() => {
    if (!reports) {
      return null;
    }

    const configs = {
      frequency: {
        title: 'Pembimbing Paling Aktif',
        subtitle:
          'Fokus pada intensitas sesi pemuridan berdasarkan jumlah laporan yang benar-benar masuk.',
        items: reports.frequency,
        valueKey: 'jumlah_laporan',
      },
      most_diligent: {
        title: 'Ranking Pembimbing Terajin',
        subtitle:
          'Bandingkan ranking pembimbing berdasarkan total laporan tertinggi pada periode aktif.',
        items: reports.most_diligent,
        valueKey: 'total_laporan',
      },
      most_children: {
        title: 'Pembimbing dengan Anak PA Terbanyak',
        subtitle:
          'Sorot pembimbing yang saat ini memegang jumlah murid langsung paling banyak.',
        items: reports.most_children,
        valueKey: 'jumlah_anak_pa',
      },
      new_children: {
        title: 'Pembimbing yang Menumbuhkan Murid Baru',
        subtitle:
          'Tampilkan pembimbing yang menghasilkan Anak PA baru pada periode terpilih.',
        items: reports.new_children,
        valueKey: 'jumlah_anak_pa_baru',
      },
    } satisfies Record<
      LeaderboardMode,
      {
        title: string;
        subtitle: string;
        items: Array<Record<string, unknown>>;
        valueKey: string;
      }
    >;

    return configs[leaderboardMode];
  }, [leaderboardMode, reports]);

  const activityItems = useMemo(() => {
    if (!reports) {
      return [];
    }

    if (activityMode === 'all') {
      return reports.activity_status.items;
    }

    return reports.activity_status.items.filter(
      (item) => item.kategori === activityMode,
    );
  }, [activityMode, reports]);

  const newRangeDetail = useMemo(() => {
    if (!reports) {
      return null;
    }

    const configs = {
      pembimbing_baru: {
        title: 'Pembimbing Baru',
        items: reports.new_range.pembimbing_baru,
        emptyText: 'Belum ada pembimbing baru pada range ini.',
        columns: [
          {
            label: 'Pembimbing',
            render: (item: Record<string, unknown>) => item.nama as string,
          },
          {
            label: 'Wilayah',
            render: (item: Record<string, unknown>) => item.wilayah as string,
          },
          {
            label: 'Dibuat',
            render: (item: Record<string, unknown>) =>
              formatDateTime(item.created_at as string),
          },
        ],
      },
      anak_pa_baru: {
        title: 'Anak PA Baru',
        items: reports.new_range.anak_pa_baru,
        emptyText: 'Belum ada Anak PA baru pada range ini.',
        columns: [
          {
            label: 'Nama',
            render: (item: Record<string, unknown>) => item.nama as string,
          },
          {
            label: 'Wilayah',
            render: (item: Record<string, unknown>) => item.wilayah as string,
          },
          {
            label: 'Pembimbing',
            render: (item: Record<string, unknown>) =>
              (item.pembimbing as string) ?? '-',
          },
          {
            label: 'Dibuat',
            render: (item: Record<string, unknown>) =>
              formatDateTime(item.created_at as string),
          },
        ],
      },
      relasi_pemuridan_baru: {
        title: 'Relasi Pemuridan Baru',
        items: reports.new_range.relasi_pemuridan_baru,
        emptyText: 'Belum ada relasi pemuridan baru pada range ini.',
        columns: [
          {
            label: 'Anak PA',
            render: (item: Record<string, unknown>) => item.nama as string,
          },
          {
            label: 'Wilayah',
            render: (item: Record<string, unknown>) => item.wilayah as string,
          },
          {
            label: 'Pembimbing',
            render: (item: Record<string, unknown>) =>
              item.pembimbing as string,
          },
          {
            label: 'Dibuat',
            render: (item: Record<string, unknown>) =>
              formatDateTime(item.created_at as string),
          },
        ],
      },
      laporan_pa_baru: {
        title: 'Laporan PA Baru',
        items: reports.new_range.laporan_pa_baru,
        emptyText: 'Belum ada laporan pemuridan baru pada range ini.',
        columns: [
          {
            label: 'Pembimbing',
            render: (item: Record<string, unknown>) =>
              item.pembimbing as string,
          },
          {
            label: 'Anak PA',
            render: (item: Record<string, unknown>) => item.anak_pa as string,
          },
          {
            label: 'Tanggal PA',
            render: (item: Record<string, unknown>) =>
              formatDate(item.tanggal_pa as string),
          },
          {
            label: 'Dibuat',
            render: (item: Record<string, unknown>) =>
              formatDateTime(item.created_at as string),
          },
        ],
      },
    } satisfies Record<
      NewRangeMode,
      {
        title: string;
        items: Array<Record<string, unknown>>;
        emptyText: string;
        columns: Array<{
          label: string;
          render: (item: Record<string, unknown>) => JSX.Element | string | number;
        }>;
      }
    >;

    return configs[newRangeMode];
  }, [newRangeMode, reports]);

  const deletedDetail = useMemo(() => {
    if (!reports) {
      return null;
    }

    const configs = {
      pembimbing: {
        title: 'Pembimbing Dihapus',
        items: reports.deleted.pembimbing,
        emptyText: 'Belum ada pembimbing yang dihapus.',
        columns: [
          {
            label: 'Nama',
            render: (item: Record<string, unknown>) => item.nama as string,
          },
          {
            label: 'Wilayah',
            render: (item: Record<string, unknown>) => item.wilayah as string,
          },
          {
            label: 'Mentor',
            render: (item: Record<string, unknown>) =>
              (item.mentor as string) ?? '-',
          },
          {
            label: 'Deleted At',
            render: (item: Record<string, unknown>) =>
              formatDateTime(item.deleted_at as string),
          },
        ],
      },
      anak_pa: {
        title: 'Anak PA Dihapus',
        items: reports.deleted.anak_pa,
        emptyText: 'Belum ada Anak PA yang dihapus.',
        columns: [
          {
            label: 'Nama',
            render: (item: Record<string, unknown>) => item.nama as string,
          },
          {
            label: 'Wilayah',
            render: (item: Record<string, unknown>) => item.wilayah as string,
          },
          {
            label: 'Pembimbing',
            render: (item: Record<string, unknown>) =>
              (item.pembimbing as string) ?? '-',
          },
          {
            label: 'Deleted At',
            render: (item: Record<string, unknown>) =>
              formatDateTime(item.deleted_at as string),
          },
        ],
      },
      laporan_pa: {
        title: 'Laporan PA Dihapus',
        items: reports.deleted.laporan_pa,
        emptyText: 'Belum ada laporan PA yang dihapus.',
        columns: [
          {
            label: 'Pembimbing',
            render: (item: Record<string, unknown>) =>
              item.pembimbing as string,
          },
          {
            label: 'Anak PA',
            render: (item: Record<string, unknown>) => item.anak_pa as string,
          },
          {
            label: 'Buku',
            render: (item: Record<string, unknown>) => item.buku as string,
          },
          {
            label: 'Tanggal PA',
            render: (item: Record<string, unknown>) =>
              formatDate(item.tanggal_pa as string),
          },
          {
            label: 'Deleted At',
            render: (item: Record<string, unknown>) =>
              formatDateTime(item.deleted_at as string),
          },
        ],
      },
    } satisfies Record<
      DeletedMode,
      {
        title: string;
        items: Array<Record<string, unknown>>;
        emptyText: string;
        columns: Array<{
          label: string;
          render: (item: Record<string, unknown>) => JSX.Element | string | number;
        }>;
      }
    >;

    return configs[deletedMode];
  }, [deletedMode, reports]);

  if (isLoading) {
    return <LoadingState label="Memuat report pemuridan..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Report Pemuridan"
        subtitle="Lihat intensitas pembimbingan, pertumbuhan murid baru, ranking mentor terajin, status aktif, data yang dihapus, dan rantai mentor secara lebih interaktif."
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 xl:grid-cols-[1fr_1fr_1fr]">
          <SelectField
            label="Wilayah"
            value={filters.wilayah_id}
            onChange={(event) =>
              setFilters((current) => ({ ...current, wilayah_id: event.target.value }))
            }
            options={[
              { label: 'Semua Wilayah', value: '' },
              ...wilayahs.map((item) => ({ label: item.nama, value: item.id })),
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
        <div className="mt-4 flex flex-wrap gap-2">
          {quickRanges.map((range) => (
            <SecondaryButton
              key={range.days}
              type="button"
              className="px-4 py-2"
              onClick={() => {
                const values = todayOffset(range.days);
                setFilters((current) => ({
                  ...current,
                  start_date: values.start,
                  end_date: values.end,
                }));
              }}
            >
              {range.label}
            </SecondaryButton>
          ))}
        </div>
        {reports ? (
          <div className="mt-4 rounded-[28px] border border-sky-100 bg-sky-50/70 px-4 py-4 text-sm text-sky-900">
            Menampilkan periode {reports.meta.period.label}
            {filters.wilayah_id
              ? ` untuk wilayah ${wilayahs.find((item) => `${item.id}` === filters.wilayah_id)?.nama ?? '-'}.`
              : ' untuk seluruh wilayah.'}
          </div>
        ) : null}
      </SectionCard>

      {reports ? (
        <>
          <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <SummaryCard
              label="Periode Aktif"
              value={reports.meta.period.label}
              hint="Dipakai untuk frekuensi, ranking, dan pembimbing baru"
            />
            <SummaryCard
              label="Aktif"
              value={reports.activity_status.summary.active}
              hint={`>= ${reports.meta.thresholds.active_min_reports} laporan / ${reports.meta.thresholds.window_days} hari`}
            />
            <SummaryCard
              label="Kurang Aktif"
              value={reports.activity_status.summary.less_active}
              hint={`${reports.meta.thresholds.less_active_min_reports}-${reports.meta.thresholds.less_active_max_reports} laporan`}
            />
            <SummaryCard
              label="Tidak Aktif"
              value={reports.activity_status.summary.inactive}
              hint="Belum ada laporan dalam jendela aktivitas"
            />
          </div>

          <div className="grid gap-6 xl:grid-cols-2">
            <SectionCard>
              <DistributionRingChart
                title="Distribusi Aktivitas Pembimbing"
                subtitle={`Window ${reports.meta.thresholds.window_days} hari`}
                items={activityDistribution}
                colors={['#0f766e', '#f97316', '#94a3b8']}
              />
            </SectionCard>

            <SectionCard>
              <DistributionRingChart
                title="Komposisi Pemuridan Baru"
                subtitle={reports.meta.new_range_period.label}
                items={growthDistribution}
                colors={['#2563eb', '#22c55e', '#f59e0b', '#7c3aed']}
              />
            </SectionCard>
          </div>

          <SectionCard>
            <div className="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
              <div>
                <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                  Spotlight Interaktif
                </p>
                <h2 className="mt-2 font-display text-3xl text-slatefire">
                  {leaderboardData?.title ?? 'Insight Pembimbing'}
                </h2>
                <p className="mt-2 max-w-3xl text-sm leading-6 text-slate-500">
                  {leaderboardData?.subtitle}
                </p>
              </div>
              <div className="flex flex-wrap gap-2">
                {[
                  { key: 'frequency', label: 'Paling Aktif' },
                  { key: 'most_diligent', label: 'Terajin' },
                  { key: 'most_children', label: 'Anak PA Terbanyak' },
                  { key: 'new_children', label: 'Murid Baru' },
                ].map((item) => (
                  <button
                    key={item.key}
                    type="button"
                    onClick={() => setLeaderboardMode(item.key as LeaderboardMode)}
                    className={`rounded-full px-4 py-2 text-xs font-semibold transition ${
                      leaderboardMode === item.key
                        ? 'bg-slatefire text-white'
                        : 'border border-slate-200 text-slate-500 hover:bg-slate-50'
                    }`}
                  >
                    {item.label}
                  </button>
                ))}
              </div>
            </div>
            {leaderboardData ? (
              <div className="mt-6 grid gap-6 xl:grid-cols-[0.8fr_1.2fr]">
                <div className="space-y-6">
                  <div className="rounded-[28px] border border-slate-100 bg-slate-50/80 p-5">
                    <MiniBarChart
                      items={leaderboardData.items
                        .slice(0, 6)
                        .map((item) => ({
                          label: String(item.nama_pembimbing ?? item.nama ?? '-'),
                          value: Number(item[leaderboardData.valueKey] ?? 0),
                        }))}
                    />
                  </div>
                  <div className="grid gap-3">
                    {leaderboardData.items.slice(0, 3).map((item, index) => (
                      <div
                        key={`${item.nama_pembimbing ?? item.nama ?? 'item'}-${index}`}
                        className="rounded-[28px] border border-amber-100 bg-amber-50/70 px-4 py-4"
                      >
                        <p className="text-xs font-semibold uppercase tracking-[0.18em] text-amber-700">
                          Spotlight #{index + 1}
                        </p>
                        <div className="mt-3 flex items-start justify-between gap-4">
                          <div>
                            <p className="font-semibold text-slatefire">
                              {String(item.nama_pembimbing ?? item.nama ?? '-')}
                            </p>
                            <p className="mt-1 text-sm text-slate-500">
                              {String(item.wilayah ?? '-')}
                            </p>
                          </div>
                          <p className="text-3xl font-extrabold text-slatefire">
                            {Number(item[leaderboardData.valueKey] ?? 0)}
                          </p>
                        </div>
                      </div>
                    ))}
                  </div>
                </div>

                <DataTable
                  items={leaderboardData.items}
                  emptyText="Belum ada data leaderboard untuk filter ini."
                  columns={[
                    {
                      label: 'Pembimbing',
                      render: (item) =>
                        String(item.nama_pembimbing ?? item.nama ?? '-'),
                    },
                    {
                      label: 'Wilayah',
                      render: (item) => String(item.wilayah ?? '-'),
                    },
                    {
                      label:
                        leaderboardMode === 'new_children'
                          ? 'Anak PA Baru'
                          : leaderboardMode === 'most_children'
                            ? 'Jumlah Anak PA'
                            : 'Jumlah Laporan',
                      render: (item) => Number(item[leaderboardData.valueKey] ?? 0),
                    },
                    {
                      label: 'Info',
                      render: (item) =>
                        leaderboardMode === 'most_diligent'
                          ? `Ranking #${Number(item.ranking ?? 0)}`
                          : String(item.periode ?? item.mentor ?? '-'),
                    },
                  ]}
                />
              </div>
            ) : null}
          </SectionCard>

          <div className="grid gap-6 xl:grid-cols-2">
            <SectionCard>
              <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                Aktivitas
              </p>
              <h2 className="mt-2 font-display text-3xl text-slatefire">
                Fokus Pembimbing Aktif sampai Tidak Aktif
              </h2>
              <div className="mt-4 flex flex-wrap gap-2">
                {[
                  { key: 'all', label: 'Semua' },
                  { key: 'active', label: 'Aktif' },
                  { key: 'less_active', label: 'Kurang Aktif' },
                  { key: 'inactive', label: 'Tidak Aktif' },
                ].map((item) => (
                  <button
                    key={item.key}
                    type="button"
                    onClick={() => setActivityMode(item.key as ActivityMode)}
                    className={`rounded-full px-4 py-2 text-xs font-semibold transition ${
                      activityMode === item.key
                        ? 'bg-ember-500 text-white'
                        : 'border border-slate-200 text-slate-500 hover:bg-slate-50'
                    }`}
                  >
                    {item.label}
                  </button>
                ))}
              </div>
              <div className="mt-6">
                <DataTable
                  items={activityItems}
                  emptyText="Belum ada data status aktivitas."
                  columns={[
                    {
                      label: 'Pembimbing',
                      render: (item) => item.nama_pembimbing as string,
                    },
                    {
                      label: 'Wilayah',
                      render: (item) => item.wilayah as string,
                    },
                    {
                      label: 'Total Laporan',
                      render: (item) => item.total_laporan as number,
                    },
                    {
                      label: 'Kategori',
                      render: (item) => (
                        <StatusBadge value={String(item.kategori ?? '')} />
                      ),
                    },
                  ]}
                />
              </div>
            </SectionCard>

            <SectionCard>
              <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                Mentor Bertingkat
              </p>
              <h2 className="mt-2 font-display text-3xl text-slatefire">
                Pembimbing Tetap Dihitung Walau Punya Mentor
              </h2>
              <div className="mt-6">
                <DataTable
                  items={reports.mentor_chain}
                  emptyText="Belum ada relasi mentor bertingkat."
                  columns={[
                    {
                      label: 'Pembimbing',
                      render: (item) => item.nama_pembimbing as string,
                    },
                    {
                      label: 'Mentor',
                      render: (item) => (item.mentor as string) ?? '-',
                    },
                    {
                      label: 'Wilayah',
                      render: (item) => item.wilayah as string,
                    },
                    {
                      label: 'Anak PA Langsung',
                      render: (item) => item.jumlah_anak_pa_langsung as number,
                    },
                  ]}
                />
              </div>
            </SectionCard>
          </div>

          <SectionCard>
            <div className="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
              <div>
                <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                  Pemuridan Baru
                </p>
                <h2 className="mt-2 font-display text-3xl text-slatefire">
                  1 Tahun Terakhir
                </h2>
              </div>
              <p className="text-sm text-slate-500">{reports.meta.new_range_period.label}</p>
            </div>
            <div className="mt-6 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
              <SummaryCard
                label="Pembimbing Baru"
                value={reports.new_range.summary.pembimbing_baru}
              />
              <SummaryCard
                label="Anak PA Baru"
                value={reports.new_range.summary.anak_pa_baru}
              />
              <SummaryCard
                label="Relasi Baru"
                value={reports.new_range.summary.relasi_pemuridan_baru}
              />
                <SummaryCard
                  label="Laporan Baru"
                  value={reports.new_range.summary.laporan_pa_baru}
                />
              </div>
            <div className="mt-6 flex flex-wrap gap-2">
              {[
                { key: 'pembimbing_baru', label: 'Pembimbing Baru' },
                { key: 'anak_pa_baru', label: 'Anak PA Baru' },
                { key: 'relasi_pemuridan_baru', label: 'Relasi Baru' },
                { key: 'laporan_pa_baru', label: 'Laporan Baru' },
              ].map((item) => (
                <button
                  key={item.key}
                  type="button"
                  onClick={() => setNewRangeMode(item.key as NewRangeMode)}
                  className={`rounded-full px-4 py-2 text-xs font-semibold transition ${
                    newRangeMode === item.key
                      ? 'bg-slatefire text-white'
                      : 'border border-slate-200 text-slate-500 hover:bg-slate-50'
                  }`}
                >
                  {item.label}
                </button>
              ))}
            </div>
            {newRangeDetail ? (
              <div className="mt-6">
                <div className="mb-4 rounded-[28px] border border-slate-100 bg-slate-50/80 px-4 py-4">
                  <p className="text-sm font-semibold text-slatefire">
                    Sedang menampilkan: {newRangeDetail.title}
                  </p>
                </div>
                <DataTable
                  items={newRangeDetail.items}
                  emptyText={newRangeDetail.emptyText}
                  columns={newRangeDetail.columns}
                />
              </div>
            ) : null}
          </SectionCard>

          <SectionCard>
            <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
              Data Dihapus
            </p>
            <h2 className="mt-2 font-display text-3xl text-slatefire">
              Jejak Soft Delete
            </h2>
            <div className="mt-6 flex flex-wrap gap-2">
              {[
                { key: 'pembimbing', label: 'Pembimbing' },
                { key: 'anak_pa', label: 'Anak PA' },
                { key: 'laporan_pa', label: 'Laporan PA' },
              ].map((item) => (
                <button
                  key={item.key}
                  type="button"
                  onClick={() => setDeletedMode(item.key as DeletedMode)}
                  className={`rounded-full px-4 py-2 text-xs font-semibold transition ${
                    deletedMode === item.key
                      ? 'bg-rose-500 text-white'
                      : 'border border-slate-200 text-slate-500 hover:bg-slate-50'
                  }`}
                >
                  {item.label}
                </button>
              ))}
            </div>
            {deletedDetail ? (
              <div className="mt-6">
                <div className="mb-4 rounded-[28px] border border-slate-100 bg-slate-50/80 px-4 py-4">
                  <p className="text-sm font-semibold text-slatefire">
                    Sedang menampilkan: {deletedDetail.title}
                  </p>
                  <p className="mt-1 text-sm text-slate-500">
                    Berpindah tab tidak mengubah filter periode dan wilayah yang sedang aktif.
                  </p>
                </div>
                <DataTable
                  items={deletedDetail.items}
                  emptyText={deletedDetail.emptyText}
                  columns={deletedDetail.columns}
                />
              </div>
            ) : null}
          </SectionCard>
        </>
      ) : null}
    </div>
  );
}
