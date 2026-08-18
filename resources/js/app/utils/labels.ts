const labelMap: Record<string, string> = {
  aktif: 'Aktif',
  active: 'Aktif',
  kurang_aktif: 'Kurang Aktif',
  tidak_aktif: 'Tidak Aktif',
  inactive: 'Tidak Aktif',
  less_active: 'Kurang Aktif',
  dihapus: 'Dihapus',
  manual: 'Manual',
  split: 'Split',
  super_admin: 'Super Admin',
  admin_pusat: 'Admin Pusat',
  admin_wilayah: 'Admin Wilayah',
  operator_input: 'Operator Input',
  viewer: 'Pemantau',
  auth: 'Autentikasi',
  attendance: 'Kehadiran',
  buku: 'Buku',
  blesscomn: 'Blesscomn',
  pembimbing: 'Pembimbing',
  anak_pa: 'Anak PA',
  laporan_pa: 'Laporan PA',
  user: 'Pengguna',
  created: 'Dibuat',
  updated: 'Diperbarui',
  deleted: 'Dihapus',
  restored: 'Dipulihkan',
  login: 'Masuk',
  logout: 'Keluar',
  deactivated: 'Dinonaktifkan',
};

export function formatEnumLabel(value?: string | null) {
  if (!value) {
    return '-';
  }

  return (
    labelMap[value] ??
    value
      .replaceAll('_', ' ')
      .split(' ')
      .map((part) => part.charAt(0).toUpperCase() + part.slice(1))
      .join(' ')
  );
}
