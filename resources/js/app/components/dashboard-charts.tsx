import { useMemo, useState } from 'react';

type TrendSeries = {
  key: string;
  label: string;
  color: string;
};

type DistributionItem = {
  key: string;
  label: string;
  value: number;
};

type WilayahMetricItem = {
  wilayah_id: number;
  nama: string;
  blesscomns_total: number;
  pembimbing_total: number;
  anak_pa_total: number;
  attendance_reports_total: number;
  attendance_total: number;
  newcomers_total: number;
  laporan_pa_total: number;
};

const numberFormatter = new Intl.NumberFormat('id-ID');

function formatNumber(value: number) {
  return numberFormatter.format(value);
}

export function TrendSeriesChart({
  items,
  series,
}: {
  items: Array<Record<string, unknown>>;
  series: TrendSeries[];
}) {
  const [activeKeys, setActiveKeys] = useState<string[]>(series.map((item) => item.key));
  const [hoveredIndex, setHoveredIndex] = useState<number>(items.length - 1);
  const width = 720;
  const height = 280;
  const padding = { top: 16, right: 24, bottom: 36, left: 24 };

  const activeSeries = series.filter((item) => activeKeys.includes(item.key));
  const chartItems = useMemo(
    () => (items.length ? items : [{ label: 'Belum Ada Data' }]),
    [items],
  );

  const maxValue = Math.max(
    ...chartItems.flatMap((item) =>
      activeSeries.map((entry) => Number(item[entry.key] ?? 0)),
    ),
    1,
  );

  const pointsForSeries = (seriesKey: string) =>
    chartItems
      .map((item, index) => {
        const value = Number(item[seriesKey] ?? 0);
        const x =
          padding.left +
          (index * (width - padding.left - padding.right)) /
            Math.max(chartItems.length - 1, 1);
        const y =
          height -
          padding.bottom -
          (value / maxValue) * (height - padding.top - padding.bottom);

        return { x, y, value };
      })
      .map((point) => `${point.x},${point.y}`)
      .join(' ');

  const hoveredItem = chartItems[hoveredIndex] ?? null;

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap gap-2">
        {series.map((item) => {
          const active = activeKeys.includes(item.key);

          return (
            <button
              key={item.key}
              type="button"
              onClick={() =>
                setActiveKeys((current) => {
                  if (current.includes(item.key)) {
                    return current.length === 1
                      ? current
                      : current.filter((value) => value !== item.key);
                  }

                  return [...current, item.key];
                })
              }
              className={`rounded-full border px-3 py-2 text-xs font-semibold transition ${
                active
                  ? 'border-transparent text-white'
                  : 'border-slate-200 text-slate-500'
              }`}
              style={active ? { backgroundColor: item.color } : undefined}
            >
              {item.label}
            </button>
          );
        })}
      </div>

      <div className="rounded-[28px] border border-slate-100 bg-slate-50/80 p-4">
        <svg viewBox={`0 0 ${width} ${height}`} className="w-full">
          {[0, 1, 2, 3].map((index) => {
            const y =
              padding.top +
              (index * (height - padding.top - padding.bottom)) / 3;

            return (
              <line
                key={index}
                x1={padding.left}
                y1={y}
                x2={width - padding.right}
                y2={y}
                stroke="rgba(148, 163, 184, 0.25)"
                strokeDasharray="4 6"
              />
            );
          })}

          {activeSeries.map((entry) => (
            <g key={entry.key}>
              <polyline
                fill="none"
                stroke={entry.color}
                strokeWidth="3"
                strokeLinecap="round"
                strokeLinejoin="round"
                points={pointsForSeries(entry.key)}
              />
              {chartItems.map((item, index) => {
                const value = Number(item[entry.key] ?? 0);
                const x =
                  padding.left +
                  (index * (width - padding.left - padding.right)) /
                    Math.max(chartItems.length - 1, 1);
                const y =
                  height -
                  padding.bottom -
                  (value / maxValue) * (height - padding.top - padding.bottom);

                return (
                  <circle
                    key={`${entry.key}-${index}`}
                    cx={x}
                    cy={y}
                    r={hoveredIndex === index ? 6 : 4}
                    fill={entry.color}
                    className="cursor-pointer transition-all"
                    onMouseEnter={() => setHoveredIndex(index)}
                  />
                );
              })}
            </g>
          ))}

          {chartItems.map((item, index) => {
            const x =
              padding.left +
              (index * (width - padding.left - padding.right)) /
                Math.max(chartItems.length - 1, 1);

            return (
              <g key={`label-${index}`}>
                <line
                  x1={x}
                  y1={padding.top}
                  x2={x}
                  y2={height - padding.bottom}
                  stroke={hoveredIndex === index ? 'rgba(249, 115, 22, 0.28)' : 'transparent'}
                />
                <text
                  x={x}
                  y={height - 10}
                  textAnchor="middle"
                  className="fill-slate-500 text-[10px] font-semibold uppercase tracking-[0.16em]"
                >
                  {String(item.label ?? '')}
                </text>
              </g>
            );
          })}
        </svg>
      </div>

      {hoveredItem ? (
        <div className="grid gap-3 rounded-[28px] border border-amber-100 bg-amber-50/70 p-4 md:grid-cols-2 xl:grid-cols-4">
          <div>
            <p className="text-xs font-semibold uppercase tracking-[0.2em] text-amber-700">
              Periode
            </p>
            <p className="mt-2 text-lg font-semibold text-slatefire">
              {String(hoveredItem.label ?? '-')}
            </p>
          </div>
          {activeSeries.map((item) => (
            <div key={`hover-${item.key}`}>
              <p className="text-xs font-semibold uppercase tracking-[0.2em] text-slate-500">
                {item.label}
              </p>
              <p className="mt-2 text-lg font-semibold text-slatefire">
                {formatNumber(Number(hoveredItem[item.key] ?? 0))}
              </p>
            </div>
          ))}
        </div>
      ) : null}
    </div>
  );
}

export function DistributionRingChart({
  title,
  subtitle,
  items,
  colors,
}: {
  title: string;
  subtitle: string;
  items: DistributionItem[];
  colors: string[];
}) {
  const [hoveredKey, setHoveredKey] = useState<string | null>(items[0]?.key ?? null);
  const radius = 64;
  const circumference = 2 * Math.PI * radius;
  const total = items.reduce((sum, item) => sum + item.value, 0);
  const activeItem =
    items.find((item) => item.key === hoveredKey) ??
    items.find((item) => item.value > 0) ??
    items[0];

  let offset = 0;

  return (
    <div className="space-y-5">
      <div>
        <p className="text-xs font-semibold uppercase tracking-[0.24em] text-slate-400">
          {subtitle}
        </p>
        <h3 className="mt-2 font-display text-2xl text-slatefire">{title}</h3>
      </div>

      <div className="flex flex-col gap-5 lg:flex-row lg:items-center">
        <div className="relative mx-auto h-44 w-44">
          <svg viewBox="0 0 180 180" className="h-full w-full">
            <circle
              cx="90"
              cy="90"
              r={radius}
              fill="none"
              stroke="rgba(226, 232, 240, 0.8)"
              strokeWidth="18"
            />
            {items.map((item, index) => {
              const value = total > 0 ? item.value : 0;
              const segmentLength = total > 0 ? (value / total) * circumference : 0;
              const dashArray = `${segmentLength} ${circumference}`;
              const segmentOffset = offset;
              offset += segmentLength;

              return (
                <circle
                  key={item.key}
                  cx="90"
                  cy="90"
                  r={radius}
                  fill="none"
                  stroke={colors[index % colors.length]}
                  strokeWidth={hoveredKey === item.key ? 22 : 18}
                  strokeLinecap="round"
                  strokeDasharray={dashArray}
                  strokeDashoffset={-segmentOffset}
                  transform="rotate(-90 90 90)"
                  className="cursor-pointer transition-all"
                  onMouseEnter={() => setHoveredKey(item.key)}
                />
              );
            })}
          </svg>
          <div className="absolute inset-0 flex flex-col items-center justify-center text-center">
            <p className="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">
              {activeItem?.label ?? 'Tidak Ada'}
            </p>
            <p className="mt-2 text-3xl font-extrabold text-slatefire">
              {formatNumber(activeItem?.value ?? 0)}
            </p>
          </div>
        </div>

        <div className="flex-1 space-y-2">
          {items.map((item, index) => {
            const totalPercent = total > 0 ? Math.round((item.value / total) * 100) : 0;

            return (
              <button
                key={item.key}
                type="button"
                onMouseEnter={() => setHoveredKey(item.key)}
                className={`flex w-full items-center justify-between rounded-2xl border px-4 py-3 text-left transition ${
                  hoveredKey === item.key
                    ? 'border-slate-200 bg-slate-50'
                    : 'border-transparent hover:border-slate-100 hover:bg-slate-50'
                }`}
              >
                <span className="flex items-center gap-3">
                  <span
                    className="h-3 w-3 rounded-full"
                    style={{ backgroundColor: colors[index % colors.length] }}
                  />
                  <span className="text-sm font-semibold text-slatefire">{item.label}</span>
                </span>
                <span className="text-right">
                  <span className="block text-sm font-semibold text-slatefire">
                    {formatNumber(item.value)}
                  </span>
                  <span className="text-xs text-slate-500">{totalPercent}%</span>
                </span>
              </button>
            );
          })}
        </div>
      </div>
    </div>
  );
}

export function WilayahMetricChart({
  items,
}: {
  items: WilayahMetricItem[];
}) {
  const metricOptions = [
    { key: 'attendance_total', label: 'Total Kehadiran' },
    { key: 'newcomers_total', label: 'Orang Baru' },
    { key: 'laporan_pa_total', label: 'Laporan PA' },
    { key: 'anak_pa_total', label: 'Anak PA' },
    { key: 'pembimbing_total', label: 'Pembimbing' },
    { key: 'blesscomns_total', label: 'Blesscomn' },
  ] as const;
  const [metricKey, setMetricKey] =
    useState<(typeof metricOptions)[number]['key']>('attendance_total');
  const [hoveredId, setHoveredId] = useState<number | null>(items[0]?.wilayah_id ?? null);

  const sortedItems = useMemo(() => {
    return [...items].sort(
      (left, right) => Number(right[metricKey]) - Number(left[metricKey]),
    );
  }, [items, metricKey]);

  const maxValue = Math.max(...sortedItems.map((item) => Number(item[metricKey])), 1);

  return (
    <div className="space-y-5">
      <div className="flex flex-wrap gap-2">
        {metricOptions.map((item) => (
          <button
            key={item.key}
            type="button"
            onClick={() => setMetricKey(item.key)}
            className={`rounded-full px-3 py-2 text-xs font-semibold transition ${
              metricKey === item.key
                ? 'bg-slatefire text-white'
                : 'border border-slate-200 text-slate-500 hover:bg-slate-50'
            }`}
          >
            {item.label}
          </button>
        ))}
      </div>

      <div className="space-y-4">
        {sortedItems.map((item) => {
          const value = Number(item[metricKey]);
          const width = Math.max((value / maxValue) * 100, value > 0 ? 6 : 0);

          return (
            <button
              key={item.wilayah_id}
              type="button"
              onMouseEnter={() => setHoveredId(item.wilayah_id)}
              className={`w-full rounded-[24px] border px-4 py-4 text-left transition ${
                hoveredId === item.wilayah_id
                  ? 'border-ember-100 bg-ember-50/60'
                  : 'border-slate-100 bg-slate-50/60 hover:border-slate-200'
              }`}
            >
              <div className="flex items-center justify-between gap-3">
                <div>
                  <p className="font-semibold text-slatefire">{item.nama}</p>
                  <p className="mt-1 text-xs text-slate-500">
                    {formatNumber(item.blesscomns_total)} blesscomn,{' '}
                    {formatNumber(item.pembimbing_total)} pembimbing,{' '}
                    {formatNumber(item.anak_pa_total)} Anak PA
                  </p>
                </div>
                <p className="text-2xl font-extrabold text-slatefire">
                  {formatNumber(value)}
                </p>
              </div>
              <div className="mt-3 h-3 rounded-full bg-white">
                <div
                  className="h-3 rounded-full bg-gradient-to-r from-ember-400 via-amber-400 to-mint"
                  style={{ width: `${width}%` }}
                />
              </div>
            </button>
          );
        })}
      </div>
    </div>
  );
}
