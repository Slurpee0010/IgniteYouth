import { useEffect, useState } from 'react';
import { fetchAuditLogs } from '../api';
import { getErrorMessage } from '../api/client';
import {
  DataTable,
  InlineError,
  InputField,
  LoadingState,
  PageHeader,
  PaginationControls,
  SectionCard,
  SelectField,
  StatusBadge,
} from '../components/ui';
import type { AuditLog, PaginationMeta } from '../types';
import { formatDateTime } from '../utils/format';

const defaultMeta: PaginationMeta = {
  current_page: 1,
  from: null,
  last_page: 1,
  per_page: 20,
  to: null,
  total: 0,
};

export default function AuditLogsPage() {
  const [items, setItems] = useState<AuditLog[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>(defaultMeta);
  const [page, setPage] = useState(1);
  const [isLoading, setIsLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [filters, setFilters] = useState({
    search: '',
    action: '',
    event: '',
  });

  useEffect(() => {
    const loadLogs = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const response = await fetchAuditLogs({
          page,
          per_page: 15,
          ...filters,
        });
        setItems(response.data);
        setMeta(response.meta);
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadLogs();
  }, [filters, page]);

  if (isLoading) {
    return <LoadingState label="Memuat log audit..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Log Audit"
        subtitle="Lacak siapa mengubah apa, kapan itu terjadi, dan entitas domain mana yang terlibat."
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 lg:grid-cols-[2fr_1fr_1fr]">
          <InputField
            label="Cari"
            placeholder="Deskripsi atau jenis entitas"
            value={filters.search}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, search: event.target.value }));
            }}
          />
          <SelectField
            label="Aksi"
            value={filters.action}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, action: event.target.value }));
            }}
            options={[
              { label: 'Semua Aksi', value: '' },
              { label: 'Autentikasi', value: 'auth' },
              { label: 'Blesscomn', value: 'blesscomn' },
              { label: 'Kehadiran', value: 'attendance' },
              { label: 'Split', value: 'split' },
              { label: 'Pengguna', value: 'user' },
            ]}
          />
          <InputField
            label="Kejadian"
            placeholder="dibuat / diperbarui / login"
            value={filters.event}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, event: event.target.value }));
            }}
          />
        </div>
      </SectionCard>

      <DataTable
        items={items}
        emptyText="Tidak ada log audit untuk filter saat ini."
        columns={[
          {
            label: 'Waktu',
            render: (item) => formatDateTime(item.created_at),
          },
          {
            label: 'Pelaku',
            render: (item) => item.user?.name ?? 'Sistem',
          },
          {
            label: 'Aksi',
            render: (item) => <StatusBadge value={item.action} />,
          },
          {
            label: 'Kejadian',
            render: (item) => <StatusBadge value={item.event} />,
          },
          {
            label: 'Deskripsi',
            render: (item) => item.description ?? '-',
          },
          {
            label: 'Entitas',
            render: (item) => `${item.auditable_type ?? '-'} #${item.auditable_id ?? '-'}`,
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
