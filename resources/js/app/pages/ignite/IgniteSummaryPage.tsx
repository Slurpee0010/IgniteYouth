import { useState } from 'react';
import { Link } from 'react-router-dom';
import {
  useLoad,
  todayJakarta,
  type Analytics,
  type Distribution,
} from '../../api/unified';
import { RegionField } from '../../components/JemaatPicker';
import {
  InlineError,
  InputField,
  LoadingState,
  PageHeader,
  SectionCard,
  SelectField,
  SummaryCard,
} from '../../components/ui';
function Bars({
  title,
  data,
  unit,
}: {
  title: string;
  data: Distribution;
  unit: string;
}) {
  const max = Math.max(1, ...data.map((d) => d.value));
  return (
    <SectionCard>
      <h2 className="font-display text-2xl">{title}</h2>
      <p className="mt-1 text-xs text-slate-500">{unit}</p>
      <div className="mt-5 space-y-4">
        {data.map((d) => (
          <div key={d.label}>
            <div className="mb-1 flex justify-between gap-4 text-sm">
              <span>
                {d.href ? (
                  <Link
                    className="text-ember-600 underline underline-offset-4"
                    to={d.href}
                  >
                    {d.label} →
                  </Link>
                ) : (
                  d.label
                )}
              </span>
              <strong>{d.value}</strong>
            </div>
            <div className="h-3 rounded-full bg-slate-100" aria-hidden="true">
              <div
                className="h-3 rounded-full bg-ember-500"
                style={{ width: `${(d.value / max) * 100}%` }}
              />
            </div>
          </div>
        ))}
        {!data.length && (
          <p className="text-sm text-slate-500">
            Belum ada data untuk periode ini.
          </p>
        )}
      </div>
    </SectionCard>
  );
}
export default function IgniteSummaryPage() {
  const today = todayJakarta();
  const monthEnd = new Date(
    Number(today.slice(0, 4)),
    Number(today.slice(5, 7)),
    0,
    12,
  ).toLocaleDateString('en-CA');
  const [mode, setMode] = useState('month');
  const [start, setStart] = useState(`${today.slice(0, 7)}-01`);
  const [end, setEnd] = useState(monthEnd);
  const [region, setRegion] = useState('');
  const report = useLoad<{ data: Analytics }>(
    start && end && start <= end
      ? `/ignite/analytics?start=${start}&end=${end}&wilayah_id=${region}`
      : null,
  );
  const d = report.data?.data;
  function period(value: string) {
    setMode(value);
    if (value === 'month') {
      setStart(`${today.slice(0, 7)}-01`);
      setEnd(
        new Date(
          Number(today.slice(0, 4)),
          Number(today.slice(5, 7)),
          0,
          12,
        ).toLocaleDateString('en-CA'),
      );
    }
    if (value === 'year') {
      setStart(`${today.slice(0, 4)}-01-01`);
      setEnd(`${today.slice(0, 4)}-12-31`);
    }
  }
  return (
    <div className="space-y-6">
      <PageHeader
        title="Ringkasan Ignite Service"
        subtitle="Kenali pola kehadiran dan jangkauan pelayanan dari catatan yang telah diselesaikan."
        action={
          <Link className="font-semibold text-ember-600" to="/ignite">
            Kembali ke kehadiran →
          </Link>
        }
      />
      <SectionCard>
        <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
          <SelectField
            label="Periode"
            value={mode}
            onChange={(e) => period(e.target.value)}
            options={[
              { value: 'month', label: 'Bulanan' },
              { value: 'year', label: 'Tahunan' },
              { value: 'custom', label: 'Rentang khusus' },
            ]}
          />
          <InputField
            type="date"
            label="Dari"
            value={start}
            onChange={(e) => {
              setStart(e.target.value);
              setMode('custom');
            }}
          />
          <InputField
            type="date"
            label="Sampai"
            min={start}
            value={end}
            onChange={(e) => {
              setEnd(e.target.value);
              setMode('custom');
            }}
          />
          <RegionField global all value={region} onChange={setRegion} />
        </div>
        <p className="mt-3 text-sm text-slate-500">
          Semua wilayah menampilkan angka agregat. Profil individu tetap
          mengikuti akses wilayah Anda.
        </p>
      </SectionCard>
      <InlineError
        message={
          report.error ||
          (start > end ? 'Tanggal akhir harus setelah tanggal awal.' : null)
        }
      />
      {report.loading && <LoadingState label="Menghitung ringkasan…" />}
      {d && !report.loading && (
        <>
          <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <SummaryCard
              label="Total kunjungan"
              value={d.visits}
              hint="Setiap kehadiran dihitung satu kunjungan"
            />
            <SummaryCard
              label="Jemaat unik"
              value={d.unique_attendees}
              hint="Satu orang dihitung sekali per periode"
            />
            <SummaryCard
              label="Rata-rata per ibadah"
              value={d.average ?? '—'}
              hint={`${d.completed_services} ibadah selesai dicatat`}
            />
            <SummaryCard
              label="Pertumbuhan rata-rata"
              value={
                d.growth_percent === null
                  ? '—'
                  : `${d.growth_percent > 0 ? '+' : ''}${d.growth_percent}%`
              }
              hint={`Perbandingan ${d.previous_start} s.d. ${d.previous_end}`}
            />
          </div>
          <SectionCard>
            <div className="flex flex-wrap gap-6">
              <p>
                <strong>{d.incomplete_services}</strong> ibadah belum selesai ·{' '}
                {d.incomplete_visits} kunjungan sementara
              </p>
              <p>
                <strong>{d.pending_visits}</strong> kehadiran menunggu
                verifikasi identitas
              </p>
            </div>
            <p className="mt-3 text-sm text-slate-500">
              Angka utama hanya mencakup identitas terkonfirmasi pada ibadah
              yang selesai dicatat oleh semua wilayah yang termasuk dalam
              filter. Pencatatan belum selesai dan pendaftaran tertunda tidak
              masuk total utama.
            </p>
          </SectionCard>
          <Bars
            title="Tren kehadiran"
            unit="Kunjungan per ibadah · tanda * berarti pencatatan belum selesai"
            data={d.trend.map((t) => ({
              label: `${t.tanggal}${t.completed ? '' : ' *'}`,
              value: t.value,
              href: `/ignite?date=${t.tanggal}`,
            }))}
          />
          <div className="grid gap-4 lg:grid-cols-2">
            <Bars
              title="Wilayah pelayanan"
              unit="Kunjungan · wilayah pada saat ibadah"
              data={d.wilayah}
            />
            <Bars
              title="Domisili"
              unit="Kunjungan · kota/kabupaten pada saat ibadah"
              data={d.domicile}
            />
            <Bars
              title="Rentang usia"
              unit="Jemaat unik dengan tanggal lahir diketahui"
              data={d.age}
            />
            <SectionCard>
              <h2 className="font-display text-2xl">Usia rata-rata</h2>
              <p className="mt-5 text-4xl font-bold">
                {d.average_age ?? '—'}{' '}
                <span className="text-lg font-normal">tahun</span>
              </p>
              <p className="mt-4 text-sm">
                Cakupan: {d.known_age_count} dari {d.unique_attendees} jemaat
                unik ({d.age_coverage_percent}%).
              </p>
              <p className="mt-3 text-sm text-slate-500">
                Usia dihitung pada akhir periode yang dipilih. Tanggal lahir
                yang belum diketahui tidak dimasukkan dalam rata-rata.
              </p>
            </SectionCard>
          </div>
          <SectionCard>
            <h2 className="font-semibold">Cara membaca data</h2>
            <p className="mt-2 text-sm leading-6 text-slate-500">
              Pertumbuhan membandingkan rata-rata kunjungan per ibadah yang
              selesai pada periode sebelumnya. Perbedaan jumlah ibadah selesai
              dapat memengaruhi perbandingan. Wilayah dan domisili memakai
              lokasi saat pencatatan ibadah; perubahan profil tidak menulis
              ulang sejarah. “Pertama tercatat” pada profil adalah catatan
              paling awal yang tersedia, bukan otomatis kunjungan pertama.
            </p>
          </SectionCard>
        </>
      )}
    </div>
  );
}
