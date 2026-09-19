import { useEffect, useState } from 'react';
import { api, getErrorMessage } from './client';
import type { Wilayah } from '../types';
export type Postal = {
  id: number;
  kode_pos: string;
  kelurahan_desa: string;
  kecamatan: string;
  kota_kabupaten: string;
  provinsi: string;
};
export type Service = { id: number; tanggal: string; nama: string };
export type Mark = {
  id: number;
  hadir: boolean;
  version: number;
  session?: Service;
};
export type Person = {
  id: number;
  nama: string;
  nama_panggilan?: string;
  email?: string;
  nomor_wa?: string;
  jenis_kelamin?: string;
  tanggal_lahir?: string;
  wilayah_id: number;
  wilayah?: Wilayah;
  kode_pos?: string;
  postal_location_id?: number;
  postal_location?: Postal;
  alamat_lengkap?: string;
  deleted_at?: string;
  membership?: {
    blesscomn_id: number;
    peran: string;
    blesscomn?: { nama_blesscomn: string };
  };
  mentorship?: { mentor_id: number; mentor?: Person };
  disciples?: { id: number; jemaat: Person | null }[];
  pembimbing?: { id: number };
  anak_pa?: { id: number };
  attendances?: Mark[];
};
export type Pending = {
  id: number;
  profile: Partial<Person>;
  candidates?: Person[];
  attendance?: Mark;
};
export type Intake = { status: 'created' | 'pending'; data: Person | Pending };
export type Page<T> = {
  data: T[];
  current_page: number;
  last_page: number;
  total: number;
};
export type Roster = {
  session: Service;
  people: Page<Person>;
  pending: Pending[];
  submission: {
    revision: number;
    completed_at?: string;
    wilayah_id: number;
  } | null;
};
export type Distribution = { label: string; value: number; href?: string }[];
export type Analytics = {
  visits: number;
  unique_attendees: number;
  completed_services: number;
  incomplete_services: number;
  incomplete_visits: number;
  pending_visits: number;
  average: number | null;
  average_age: number | null;
  known_age_count: number;
  age_coverage_percent: number;
  growth_percent: number | null;
  previous_average: number | null;
  previous_start: string;
  previous_end: string;
  trend: { tanggal: string; value: number; completed: boolean }[];
  wilayah: Distribution;
  age: Distribution;
  domicile: Distribution;
};
export function useLoad<T>(url: string | null) {
  const [data, setData] = useState<T | null>(null);
  const [loadedUrl, setLoadedUrl] = useState<string | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);
  const [version, setVersion] = useState(0);
  useEffect(() => {
    if (!url) {
      setData(null);
      return;
    }
    const abort = new AbortController();
    setLoading(true);
    setError(null);
    api
      .get<T>(url, { signal: abort.signal })
      .then((r) => {
        if (!abort.signal.aborted) {
          setData(r.data);
          setLoadedUrl(url);
        }
      })
      .catch((e) => {
        if (!abort.signal.aborted) setError(getErrorMessage(e));
      })
      .finally(() => {
        if (!abort.signal.aborted) setLoading(false);
      });
    return () => abort.abort();
  }, [url, version]);
  return {
    data: loadedUrl === url ? data : null,
    error,
    loading,
    reload: () => setVersion((v) => v + 1),
  };
}
export function todayJakarta() {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Jakarta',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date());
}
