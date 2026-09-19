import { RegionField } from '../components/JemaatPicker';
import { FormEvent, useEffect, useState } from 'react';
import { deactivateUser, fetchUsers, saveUser } from '../api';
import { getErrorMessage, getValidationErrors } from '../api/client';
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
  StatusBadge,
} from '../components/ui';
import type { ApiUser, PaginationMeta } from '../types';
import { formatDateTime } from '../utils/format';

const defaultMeta: PaginationMeta = {
  current_page: 1,
  from: null,
  last_page: 1,
  per_page: 15,
  to: null,
  total: 0,
};

const initialForm = {
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
  role: 'viewer',
  wilayah_id: '',
  is_active: '1',
};

export default function UsersPage() {
  const [items, setItems] = useState<ApiUser[]>([]);
  const [meta, setMeta] = useState<PaginationMeta>(defaultMeta);
  const [page, setPage] = useState(1);
  const [isLoading, setIsLoading] = useState(true);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [filters, setFilters] = useState({
    search: '',
    role: '',
  });
  const [form, setForm] = useState(initialForm);
  const [formErrors, setFormErrors] = useState<Record<string, string[]>>({});
  const [editingUser, setEditingUser] = useState<ApiUser | null>(null);
  const [modalOpen, setModalOpen] = useState(false);

  useEffect(() => {
    const loadUsers = async () => {
      setIsLoading(true);
      setError(null);

      try {
        const response = await fetchUsers({ page, per_page: 12, ...filters });
        setItems(response.data);
        setMeta(response.meta);
      } catch (loadError) {
        setError(getErrorMessage(loadError));
      } finally {
        setIsLoading(false);
      }
    };

    loadUsers();
  }, [filters, page]);

  const openCreate = () => {
    setEditingUser(null);
    setForm(initialForm);
    setFormErrors({});
    setModalOpen(true);
  };

  const openEdit = (user: ApiUser) => {
    setEditingUser(user);
    setForm({
      name: user.name,
      email: user.email,
      password: '',
      password_confirmation: '',
      role: user.role,
      wilayah_id: String(user.wilayah_id ?? ''),
      is_active: user.is_active ? '1' : '0',
    });
    setFormErrors({});
    setModalOpen(true);
  };

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    setIsSubmitting(true);
    setError(null);
    setFormErrors({});

    try {
      await saveUser(
        {
          ...form,
          wilayah_id: form.wilayah_id ? Number(form.wilayah_id) : null,
          is_active: form.is_active === '1',
          password: form.password || undefined,
          password_confirmation: form.password_confirmation || undefined,
        },
        editingUser?.id,
      );
      setModalOpen(false);
      const response = await fetchUsers({ page, per_page: 12, ...filters });
      setItems(response.data);
      setMeta(response.meta);
    } catch (submitError) {
      setError(getErrorMessage(submitError));
      setFormErrors(getValidationErrors(submitError));
    } finally {
      setIsSubmitting(false);
    }
  };

  const handleDeactivate = async (user: ApiUser) => {
    try {
      await deactivateUser(user.id);
      const response = await fetchUsers({ page, per_page: 12, ...filters });
      setItems(response.data);
      setMeta(response.meta);
    } catch (deactivateError) {
      setError(getErrorMessage(deactivateError));
    }
  };

  if (isLoading) {
    return <LoadingState label="Memuat pengguna..." />;
  }

  return (
    <div className="space-y-6">
      <PageHeader
        title="Manajemen Pengguna"
        subtitle="Kelola akses berbasis peran untuk super admin, admin pusat, admin wilayah, operator input, dan pemantau."
        action={<PrimaryButton onClick={openCreate}>Tambah Pengguna</PrimaryButton>}
      />

      <InlineError message={error} />

      <SectionCard>
        <div className="grid gap-4 lg:grid-cols-[2fr_1fr]">
          <InputField
            label="Cari"
            placeholder="Nama atau email"
            value={filters.search}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, search: event.target.value }));
            }}
          />
          <SelectField
            label="Peran"
            value={filters.role}
            onChange={(event) => {
              setPage(1);
              setFilters((current) => ({ ...current, role: event.target.value }));
            }}
            options={[
              { label: 'Semua Peran', value: '' },
              { label: 'Super Admin', value: 'super_admin' },
              { label: 'Admin Pusat', value: 'admin_pusat' },
              { label: 'Admin Wilayah', value: 'admin_wilayah' },
              { label: 'Operator Input', value: 'operator_input' },
              { label: 'Pemantau', value: 'viewer' },
            ]}
          />
        </div>
      </SectionCard>

      <DataTable
        items={items}
        emptyText="Tidak ada pengguna untuk filter saat ini."
        columns={[
          {
            label: 'Pengguna',
            render: (item) => (
              <div>
                <p className="font-semibold text-slatefire">{item.name}</p>
                <p className="mt-1 text-xs text-slate-500">{item.email}</p>
              </div>
            ),
          },
          {
            label: 'Peran',
            render: (item) => <StatusBadge value={item.role} />,
          },
          {
            label: 'Aktif',
            render: (item) => <StatusBadge value={item.is_active ? 'aktif' : 'tidak_aktif'} />,
          },
          {
            label: 'Login Terakhir',
            render: (item) => formatDateTime(item.last_login_at),
          },
          {
            label: 'Aksi',
            render: (item) => (
              <div className="flex flex-wrap gap-2">
                <button
                  type="button"
                  onClick={() => openEdit(item)}
                  className="rounded-full border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-600"
                >
                  Ubah
                </button>
                {item.is_active ? (
                  <button
                    type="button"
                    onClick={() => handleDeactivate(item)}
                    className="rounded-full border border-red-200 px-3 py-2 text-xs font-semibold text-red-600"
                  >
                    Nonaktifkan
                  </button>
                ) : null}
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
        open={modalOpen}
        title={editingUser ? 'Ubah Pengguna' : 'Tambah Pengguna'}
        onClose={() => setModalOpen(false)}
      >
        <form className="space-y-4" onSubmit={handleSubmit}>
          <InputField
            label="Nama"
            value={form.name}
            error={formErrors.name?.[0]}
            onChange={(event) =>
              setForm((current) => ({ ...current, name: event.target.value }))
            }
          />
          <InputField
            label="Email"
            type="email"
            value={form.email}
            error={formErrors.email?.[0]}
            onChange={(event) =>
              setForm((current) => ({ ...current, email: event.target.value }))
            }
          />
          <div className="grid gap-4 md:grid-cols-2">
            <RegionField all value={form.wilayah_id} onChange={v => setForm(f => ({ ...f, wilayah_id: v }))} />
            <p className="text-sm text-slate-500">Akun selain superadmin hanya dapat mengakses wilayah yang ditugaskan.</p>
            <InputField
              label="Kata Sandi"
              type="password"
              value={form.password}
              error={formErrors.password?.[0]}
              onChange={(event) =>
                setForm((current) => ({ ...current, password: event.target.value }))
              }
            />
            <InputField
              label="Konfirmasi Kata Sandi"
              type="password"
              value={form.password_confirmation}
              onChange={(event) =>
                setForm((current) => ({
                  ...current,
                  password_confirmation: event.target.value,
                }))
              }
            />
          </div>
          <div className="grid gap-4 md:grid-cols-2">
            <SelectField
              label="Peran"
              value={form.role}
              error={formErrors.role?.[0]}
              onChange={(event) =>
                setForm((current) => ({ ...current, role: event.target.value }))
              }
              options={[
                { label: 'Super Admin', value: 'super_admin' },
                { label: 'Admin Pusat', value: 'admin_pusat' },
                { label: 'Admin Wilayah', value: 'admin_wilayah' },
                { label: 'Operator Input', value: 'operator_input' },
                { label: 'Pemantau', value: 'viewer' },
              ]}
            />
            <SelectField
              label="Status"
              value={form.is_active}
              onChange={(event) =>
                setForm((current) => ({ ...current, is_active: event.target.value }))
              }
              options={[
                { label: 'Aktif', value: '1' },
                { label: 'Tidak Aktif', value: '0' },
              ]}
            />
          </div>

          <div className="flex justify-end gap-3">
            <SecondaryButton type="button" onClick={() => setModalOpen(false)}>
              Batal
            </SecondaryButton>
            <PrimaryButton type="submit" disabled={isSubmitting}>
              {isSubmitting ? 'Menyimpan...' : editingUser ? 'Simpan Perubahan' : 'Buat Pengguna'}
            </PrimaryButton>
          </div>
        </form>
      </Modal>
    </div>
  );
}
