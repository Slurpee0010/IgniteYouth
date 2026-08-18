import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { fetchSplits, fetchWilayahs } from '../../api';
import { getErrorMessage } from '../../api/client';
import { useAuth } from '../../auth/AuthContext';
import {
  DataTable,
  InlineError,
  InputField,
  LoadingState,
  PageHeader,
  PaginationControls,
  PrimaryButton,
  SectionCard,
  SelectField,
} from '../../components/ui';
import type { BlesscomnSplit, PaginationMeta, Wilayah } from '../../types';
import { formatDate } from '../../utils/format';

const defaultMeta: PaginationMeta = {
  current_page: 1,
  from: null,
  last_page: 1,
  per_page: 15,
  to: null,
  total: 0,
};

export default function SplitListPage() {
  const { hasAbility } = useAuth();
  const canManage = hasAbility('manage-splits');
  const [items, setItems] = useState<BlesscomnSplit[]>([]);
  const [wilayahs, setWilayahs] = useState<Wilayah[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>(defaultMeta);
  const [page, setPage] = useState(1);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [filters, setFilters] = useState({
    search: '',
    wilayah_id: '',
    start_date: '',
    end_date: '',
  });

  useEffect(() => {
    const loadData = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const [response, wilayahResponse] = await Promise.all([
          fetchSplits({
            page,
            per_page: 12,
            ...filters,
          }),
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
  }, [filters, page]);

  if (isLoading) {
    return <LoadingState label="Memuat riwayat split Blesscomn..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Riwayat Split Blesscomn"
        subtitle="Tinjau Blesscomn mana yang melahirkan kelompok baru dan telusuri data turunannya."
        action={
          canManage ? (
            <Link to="/splits/new">
              <PrimaryButton>Buat Split</PrimaryButton>
            </Link>
          ) : null
        }
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 lg:grid-cols-[2fr_1fr_1fr_1fr]">
          <InputField
            label="Cari"
            placeholder="Blesscomn asal atau baru"
            value={filters.search}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, search: event.target.value }));
            }}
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
        </div>
      </SectionCard>

      <DataTable
        items={items}
        emptyText="Tidak ada riwayat split untuk filter saat ini."
        columns={[
          {
            label: 'Blesscomn Asal',
            render: (item) =>
              item.source_blesscomn?.nama_blesscomn
                ? `${item.source_blesscomn.id_blesscomn} - ${item.source_blesscomn.nama_blesscomn}`
                : '-',
          },
          {
            label: 'Blesscomn Baru',
            render: (item) =>
              item.new_blesscomn?.nama_blesscomn
                ? `${item.new_blesscomn.id_blesscomn} - ${item.new_blesscomn.nama_blesscomn}`
                : item.nama_blesscomn_baru,
          },
          {
            label: 'Wilayah',
            render: (item) => item.wilayah?.nama ?? item.wilayah_blesscomn_baru,
          },
          {
            label: 'Ketua',
            render: (item) => item.ketua_blesscomn_baru,
          },
          {
            label: 'Terbentuk',
            render: (item) => formatDate(item.tanggal_blesscomn_terbentuk),
          },
        ]}
      />

      <PaginationControls
        currentPage={meta.current_page}
        lastPage={meta.last_page}
        onChange={setPage}
      />
    </div>
  );
}
