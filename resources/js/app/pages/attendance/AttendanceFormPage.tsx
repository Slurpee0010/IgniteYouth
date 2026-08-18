import { FormEvent, useEffect, useMemo, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import {
  fetchAttendanceReport,
  fetchBlesscomns,
  saveAttendance,
} from '../../api';
import { getErrorMessage, getValidationErrors } from '../../api/client';
import {
  InlineError,
  InputField,
  LoadingState,
  PageHeader,
  PrimaryButton,
  SectionCard,
  SecondaryButton,
  SelectField,
} from '../../components/ui';
import type { Blesscomn } from '../../types';
import { toNumber } from '../../utils/format';

const initialForm = {
  blesscomn_id: '',
  tanggal_blesscomn: '',
  jumlah_kehadiran_pria: '0',
  jumlah_kehadiran_wanita: '0',
  jumlah_orangbaru_pria: '0',
  jumlah_orangbaru_wanita: '0',
};

export default function AttendanceFormPage() {
  const { id } = useParams();
  const navigate = useNavigate();
  const isEdit = Boolean(id);
  const [form, setForm] = useState(initialForm);
  const [options, setOptions] = useState<Blesscomn[]>([]);
  const [error, setError] = useState<string | null>(null);
  const [errors, setErrors] = useState<Record<string, string[]>>({});
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);

  useEffect(() => {
    const loadPage = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [blesscomnResponse, attendance] = await Promise.all([
          fetchBlesscomns({ per_page: 100 }),
          id ? fetchAttendanceReport(id) : Promise.resolve(null),
        ]);

        setOptions(blesscomnResponse.data);

        if (attendance) {
          setForm({
            blesscomn_id: attendance.blesscomn_id.toString(),
            tanggal_blesscomn: attendance.tanggal_blesscomn,
            jumlah_kehadiran_pria: attendance.jumlah_kehadiran_pria.toString(),
            jumlah_kehadiran_wanita: attendance.jumlah_kehadiran_wanita.toString(),
            jumlah_orangbaru_pria: attendance.jumlah_orangbaru_pria.toString(),
            jumlah_orangbaru_wanita: attendance.jumlah_orangbaru_wanita.toString(),
          });
        }
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadPage();
  }, [id]);

  const selectedBlesscomn = useMemo(
    () => options.find((item) => item.id.toString() === form.blesscomn_id),
    [form.blesscomn_id, options],
  );

  const totalAttendance =
    toNumber(form.jumlah_kehadiran_pria) + toNumber(form.jumlah_kehadiran_wanita);
  const totalNewcomers =
    toNumber(form.jumlah_orangbaru_pria) + toNumber(form.jumlah_orangbaru_wanita);

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setIsSubmitting(true);
    setError(null);
    setErrors({});

    try {
      await saveAttendance(
        {
          ...form,
          blesscomn_id: Number(form.blesscomn_id),
          total_priadanwanita: totalAttendance,
          total_orangbaru_priadanwanita: totalNewcomers,
          grandtotal: totalAttendance,
        },
        id,
      );
      navigate('/attendance');
    } catch (submitError) {
      setError(getErrorMessage(submitError));
      setErrors(getValidationErrors(submitError));
    } finally {
      setIsSubmitting(false);
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat formulir kehadiran..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title={isEdit ? 'Ubah Laporan Kehadiran' : 'Tambah Laporan Kehadiran'}
        subtitle="Kehadiran selalu terhubung ke Blesscomn yang sudah ada agar wilayah tetap konsisten dan total tetap dapat diaudit dari backend."
      />

      <SectionCard>
        <form className="space-y-6" onSubmit={handleSubmit}>
          <InlineError message={error} />

          <div className="grid gap-4 md:grid-cols-2">
            <SelectField
              label="Blesscomn"
              value={form.blesscomn_id}
              error={errors.blesscomn_id?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  blesscomn_id: event.target.value,
                }))
              }
              options={[
                { label: 'Pilih Blesscomn', value: '' },
                ...options.map((item) => ({
                  label: `${item.id_blesscomn} - ${item.nama_blesscomn}`,
                  value: item.id,
                })),
              ]}
            />
            <InputField
              label="Snapshot Wilayah"
              value={selectedBlesscomn?.wilayah?.nama ?? selectedBlesscomn?.wilayah_blesscomn ?? ''}
              readOnly
            />
            <InputField
              label="Tanggal Blesscomn"
              type="date"
              value={form.tanggal_blesscomn}
              error={errors.tanggal_blesscomn?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  tanggal_blesscomn: event.target.value,
                }))
              }
            />
          </div>

          <div className="grid gap-4 md:grid-cols-2">
            <InputField
              label="Jumlah Kehadiran Pria"
              type="number"
              min={0}
              value={form.jumlah_kehadiran_pria}
              error={errors.jumlah_kehadiran_pria?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  jumlah_kehadiran_pria: event.target.value,
                }))
              }
            />
            <InputField
              label="Jumlah Kehadiran Wanita"
              type="number"
              min={0}
              value={form.jumlah_kehadiran_wanita}
              error={errors.jumlah_kehadiran_wanita?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  jumlah_kehadiran_wanita: event.target.value,
                }))
              }
            />
            <InputField
              label="Jumlah Orang Baru Pria"
              type="number"
              min={0}
              value={form.jumlah_orangbaru_pria}
              error={errors.jumlah_orangbaru_pria?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  jumlah_orangbaru_pria: event.target.value,
                }))
              }
            />
            <InputField
              label="Jumlah Orang Baru Wanita"
              type="number"
              min={0}
              value={form.jumlah_orangbaru_wanita}
              error={errors.jumlah_orangbaru_wanita?.[0]}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  jumlah_orangbaru_wanita: event.target.value,
                }))
              }
            />
          </div>

          <div className="grid gap-4 md:grid-cols-3">
            <InputField label="Total Kehadiran" value={String(totalAttendance)} readOnly />
            <InputField label="Total Orang Baru" value={String(totalNewcomers)} readOnly />
            <InputField label="Total Akhir" value={String(totalAttendance)} readOnly />
          </div>

          <div className="flex flex-wrap justify-end gap-3">
            <Link to="/attendance">
              <SecondaryButton type="button">Batal</SecondaryButton>
            </Link>
            <PrimaryButton type="submit" disabled={isSubmitting}>
              {isSubmitting ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Buat Laporan'}
            </PrimaryButton>
          </div>
        </form>
      </SectionCard>
    </div>
  );
}
