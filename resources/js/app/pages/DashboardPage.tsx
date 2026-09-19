import { useEffect, useMemo, useState } from 'react';
import { fetchDashboard, fetchWilayahs } from '../api';
import { getErrorMessage } from '../api/client';
import {
  DataTable,
  InlineError,
  InputField,
  LoadingState,
  PageHeader,
  SectionCard,
  SecondaryButton,
  SelectField,
  SummaryCard,
} from '../components/ui';
import {
  DistributionRingChart,
  TrendSeriesChart,
  WilayahMetricChart,
} from '../components/dashboard-charts';
import type { DashboardData, Wilayah } from '../types';
import { formatDate } from '../utils/format';

const quickRanges = [
  { label: '30 Hari', days: 30 },
  { label: '90 Hari', days: 90 },
  { label: '180 Hari', days: 180 },
  { label: '365 Hari', days: 365 },
];

function todayOffset(days: number) {
  const end = new Date();
  const start = new Date();
  start.setDate(end.getDate() - days);

  return {
    start: start.toISOString().slice(0, 10),
    end: end.toISOString().slice(0, 10),
  };
}

export default function DashboardPage() {
  const [dashboard, setDashboard] = useState<DashboardData | null>(null);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [filters, setFilters] = useState(() => {
    const defaultRange = todayOffset(180);

    return {
      wilayah_id: '',
      start_date: defaultRange.start,
      end_date: defaultRange.end,
    };
  });

  const loadDashboard = async () => {
    setIsLoading(true);
    setError(null);

    try {
      const [dashboardData, wilayahData] = await Promise.all([
        fetchDashboard({
          wilayah_id: filters.wilayah_id ? Number(filters.wilayah_id) : undefined,
          start_date: filters.start_date,
          end_date: filters.end_date,
        }),
        fetchWilayahs(),
      ]);
      setDashboard(dashboardData);
      setWilayahs(wilayahData);
    } catch (dashboardError) {
      setError(getErrorMessage(dashboardError));
    } finally {
      setIsLoading(false);
    }
  };

  useEffect(() => {
    loadDashboard();
  }, [filters]);

  const summaryCards = useMemo(
    () =>
      dashboard
        ? [
            {
              label: 'Blesscomn Aktif',
              value: dashboard.summary.active_blesscomns,
              hint: `${dashboard.summary.total_blesscomns} total blesscomn aktif pada wilayah/filter ini`,
            },
            {
              label: 'Laporan Kehadiran',
              value: dashboard.summary.attendance_reports_total,
              hint: 'Jumlah input kehadiran pada periode yang dipilih',
            },
            {
              label: 'Orang Baru',
              value: dashboard.summary.newcomers_total,
              hint: 'Akumulasi orang baru dari laporan Blesscomn',
            },
            {
              label: 'Split',
              value: dashboard.summary.total_splits,
              hint: 'Riwayat split Blesscomn pada periode yang dipilih',
            },
            {
              label: 'Pembimbing',
              value: dashboard.summary.total_pembimbing,
              hint: `${dashboard.summary.active_pembimbing} pembimbing aktif berdasarkan ambang pelaporan`,
            },
            {
              label: 'Anak PA',
              value: dashboard.summary.total_anak_pa,
              hint: 'Murid aktif yang saat ini tercatat',
            },
            {
              label: 'Laporan PA',
              value: dashboard.summary.laporan_pa_total,
              hint: 'Jumlah laporan pemuridan pada periode yang dipilih',
            },
            {
              label: 'Blesscomn Dihapus',
              value: dashboard.summary.total_deleted_blesscomns,
              hint: 'Tetap tampil sebagai referensi audit dan histori',
            },
          ]
        : [],
    [dashboard],
  );

  if (isLoading) {
    return <LoadingState label="Memuat ringkasan dasbor..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Dashboard"
        subtitle="Statistik agregat seluruh wilayah. Sorotan individu dan aktivitas terbaru mengikuti akses wilayah Anda."
      />

      <InlineError message={error} />

      {dashboard ? (
        <>
          <SectionCard>
            <div className="grid gap-4 xl:grid-cols-[1.2fr_1fr_1fr]">
              <SelectField
                label="Wilayah"
                value={filters.wilayah_id}
                onChange={(event) =>
                  setFilters((current) => ({
                    ...current,
                    wilayah_id: event.target.value,
                  }))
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
                  setFilters((current) => ({
                    ...current,
                    start_date: event.target.value,
                  }))
                }
              />
              <InputField
                label="Tanggal Selesai"
                type="date"
                value={filters.end_date}
                onChange={(event) =>
                  setFilters((current) => ({
                    ...current,
                    end_date: event.target.value,
                  }))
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

            <div className="mt-4 rounded-[28px] border border-sky-100 bg-sky-50/70 px-4 py-4 text-sm text-sky-900">
              Menampilkan periode {dashboard.filters.period.label}
              {dashboard.filters.selected_wilayah
                ? ` untuk wilayah ${dashboard.filters.selected_wilayah.nama}.`
                : ' untuk seluruh wilayah.'}
            </div>
          </SectionCard>

          <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            {summaryCards.map((item) => (
              <SummaryCard
                key={item.label}
                label={item.label}
                value={item.value}
                hint={item.hint}
              />
            ))}
          </div>

          <div className="grid gap-6 xl:grid-cols-[1.3fr_0.7fr]">
            <SectionCard>
              <div>
                <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                  Tren Gabungan
                </p>
                <h2 className="mt-2 font-display text-3xl text-slatefire">
                  Blesscomn dan Pemuridan
                </h2>
              </div>
              <div className="mt-6">
                <TrendSeriesChart
                  items={dashboard.trend}
                  series={[
                    {
                      key: 'attendance_total',
                      label: 'Total Kehadiran',
                      color: '#f97316',
                    },
                    {
                      key: 'newcomers_total',
                      label: 'Orang Baru',
                      color: '#14b8a6',
                    },
                    {
                      key: 'pa_reports_total',
                      label: 'Laporan PA',
                      color: '#0f172a',
                    },
                    {
                      key: 'new_children_total',
                      label: 'Anak PA Baru',
                      color: '#2563eb',
                    },
                  ]}
                />
              </div>
            </SectionCard>

            <div className="grid gap-6">
              <SectionCard>
                <DistributionRingChart
                  title="Status Blesscomn"
                  subtitle="Distribusi saat ini"
                  items={dashboard.blesscomn_status_distribution}
                  colors={['#22c55e', '#f59e0b', '#ef4444', '#64748b']}
                />
              </SectionCard>
              <SectionCard>
                <DistributionRingChart
                  title="Aktivitas Pemuridan"
                  subtitle={`Ambang ${dashboard.thresholds.window_days} hari`}
                  items={dashboard.pemuridan_activity_distribution}
                  colors={['#0f766e', '#f97316', '#94a3b8']}
                />
              </SectionCard>
            </div>
          </div>

          <SectionCard>
            <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
              Peta Wilayah
            </p>
            <h2 className="mt-2 font-display text-3xl text-slatefire">
              Perbandingan Lintas Wilayah
            </h2>
            <div className="mt-6">
              <WilayahMetricChart items={dashboard.wilayah_breakdown} />
            </div>
          </SectionCard>

          <div className="grid gap-6 xl:grid-cols-2">
            <SectionCard>
              <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                Sorotan Blesscomn
              </p>
              <h2 className="mt-2 font-display text-3xl text-slatefire">
                Paling Aktif di Periode Ini
              </h2>
              <div className="mt-6 space-y-4">
                {dashboard.top_blesscomns.map((item) => (
                  <div
                    key={item.id}
                    className="rounded-[28px] border border-slate-100 bg-slate-50/80 px-4 py-4"
                  >
                    <div className="flex items-start justify-between gap-4">
                      <div>
                        <p className="font-semibold text-slatefire">
                          {item.id_blesscomn} - {item.nama_blesscomn}
                        </p>
                        <p className="mt-1 text-sm text-slate-500">{item.wilayah ?? '-'}</p>
                      </div>
                      <div className="text-right">
                        <p className="text-2xl font-extrabold text-ember-600">
                          {item.attendance_total}
                        </p>
                        <p className="text-xs text-slate-500">
                          {item.reports_count} laporan, {item.newcomers_total} orang baru
                        </p>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </SectionCard>

            <SectionCard>
              <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                Sorotan Pembimbing
              </p>
              <h2 className="mt-2 font-display text-3xl text-slatefire">
                Paling Produktif di Periode Ini
              </h2>
              <div className="mt-6 space-y-4">
                {dashboard.top_pembimbing.map((item) => (
                  <div
                    key={item.id}
                    className="rounded-[28px] border border-slate-100 bg-slate-50/80 px-4 py-4"
                  >
                    <div className="flex items-start justify-between gap-4">
                      <div>
                        <p className="font-semibold text-slatefire">{item.nama}</p>
                        <p className="mt-1 text-sm text-slate-500">{item.wilayah ?? '-'}</p>
                      </div>
                      <div className="text-right">
                        <p className="text-2xl font-extrabold text-slatefire">
                          {item.total_laporan}
                        </p>
                        <p className="text-xs text-slate-500">
                          {item.jumlah_anak_pa} Anak PA langsung
                        </p>
                      </div>
                    </div>
                  </div>
                ))}
              </div>
            </SectionCard>
          </div>

          <div className="grid gap-6 xl:grid-cols-2">
            <SectionCard>
              <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                Aktivitas Blesscomn
              </p>
              <h2 className="mt-2 font-display text-3xl text-slatefire">
                Kehadiran Terbaru
              </h2>
              <div className="mt-6">
                <DataTable
                  items={dashboard.recent_activity.attendance}
                  emptyText="Belum ada laporan kehadiran terbaru."
                  columns={[
                    {
                      label: 'Blesscomn',
                      render: (item) =>
                        `${(item.blesscomn as string | undefined) ?? '-'}`,
                    },
                    {
                      label: 'Wilayah',
                      render: (item) => (item.wilayah as string) ?? '-',
                    },
                    {
                      label: 'Tanggal',
                      render: (item) => formatDate(item.tanggal as string),
                    },
                    {
                      label: 'Total',
                      render: (item) => item.grandtotal as number,
                    },
                  ]}
                />
              </div>
            </SectionCard>

            <SectionCard>
              <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
                Aktivitas Pemuridan
              </p>
              <h2 className="mt-2 font-display text-3xl text-slatefire">
                Laporan PA Terbaru
              </h2>
              <div className="mt-6">
                <DataTable
                  items={dashboard.recent_activity.laporan_pa}
                  emptyText="Belum ada laporan pemuridan terbaru."
                  columns={[
                    {
                      label: 'Pembimbing',
                      render: (item) => (item.pembimbing as string) ?? '-',
                    },
                    {
                      label: 'Anak PA',
                      render: (item) => (item.anak_pa as string) ?? '-',
                    },
                    {
                      label: 'Tanggal',
                      render: (item) => formatDate(item.tanggal as string),
                    },
                    {
                      label: 'Bab',
                      render: (item) => item.bab as number,
                    },
                  ]}
                />
              </div>
            </SectionCard>
          </div>
        </>
      ) : null}
    </div>
  );
}
