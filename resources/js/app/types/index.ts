export type ApiUser = {
  wilayah_id?: number | null;
  id: number;
  name: string;
  email: string;
  role: string;
  is_active: boolean;
  last_login_at?: string | null;
  abilities: string[];
};

export type SimpleBlesscomn = {
  id: number;
  id_blesscomn: string;
  nama_blesscomn: string;
  wilayah_id?: number | null;
  wilayah_blesscomn?: string;
};

export type Blesscomn = {
  id: number;
  id_blesscomn: string;
  nama_blesscomn: string;
  wilayah_id: number;
  wilayah_blesscomn: string;
  tanggal_blesscomn_terbentuk: string;
  ketua_blesscomn: string;
  assistent_blesscomn?: string | null;
  status_blesscomn: string;
  created_source: string;
  parent_blesscomn_id?: number | null;
  wilayah?: Wilayah | null;
  parent?: SimpleBlesscomn | null;
  children_count?: number;
  deleted_at?: string | null;
};

export type AttendanceReport = {
  id: number;
  blesscomn_id: number;
  wilayah_id?: number | null;
  tanggal_blesscomn: string;
  wilayah_blesscomn_snapshot: string;
  jumlah_kehadiran_pria: number;
  jumlah_kehadiran_wanita: number;
  total_priadanwanita: number;
  jumlah_orangbaru_pria: number;
  jumlah_orangbaru_wanita: number;
  total_orangbaru_priadanwanita: number;
  grandtotal: number;
  wilayah?: Wilayah | null;
  blesscomn?: SimpleBlesscomn | null;
};

export type BlesscomnSplit = {
  id: number;
  nama_blesscomn_baru: string;
  wilayah_id?: number | null;
  wilayah_blesscomn_baru: string;
  tanggal_blesscomn_terbentuk: string;
  ketua_blesscomn_baru: string;
  assistent_blesscomn_baru?: string | null;
  wilayah?: Wilayah | null;
  source_blesscomn?: SimpleBlesscomn | null;
  new_blesscomn?: SimpleBlesscomn | null;
  created_at?: string;
};

export type AuditLog = {
  id: number;
  action: string;
  event: string;
  description?: string | null;
  auditable_type?: string | null;
  auditable_id?: number | null;
  user?: Pick<ApiUser, 'id' | 'name' | 'email'> | null;
  metadata?: Record<string, unknown> | null;
  created_at: string;
};

export type PaginationMeta = {
  current_page: number;
  from: number | null;
  last_page: number;
  per_page: number;
  to: number | null;
  total: number;
};

export type PaginatedResponse<T> = {
  data: T[];
  links: {
    first?: string | null;
    last?: string | null;
    next?: string | null;
    prev?: string | null;
  };
  meta: PaginationMeta;
};

export type DashboardData = {
  filters: {
    period: {
      start_date: string;
      end_date: string;
      label: string;
    };
    selected_wilayah?: Wilayah | null;
  };
  summary: {
    total_blesscomns: number;
    active_blesscomns: number;
    total_deleted_blesscomns: number;
    attendance_reports_total: number;
    newcomers_total: number;
    total_splits: number;
    total_pembimbing: number;
    active_pembimbing: number;
    total_anak_pa: number;
    laporan_pa_total: number;
  };
  trend: Array<{
    label: string;
    attendance_total: number;
    attendance_reports: number;
    newcomers_total: number;
    pa_reports_total: number;
    new_children_total: number;
  }>;
  blesscomn_status_distribution: Array<{
    key: string;
    label: string;
    value: number;
  }>;
  pemuridan_activity_distribution: Array<{
    key: string;
    label: string;
    value: number;
  }>;
  wilayah_breakdown: Array<{
    wilayah_id: number;
    kode: string;
    nama: string;
    blesscomns_total: number;
    pembimbing_total: number;
    anak_pa_total: number;
    attendance_reports_total: number;
    attendance_total: number;
    newcomers_total: number;
    laporan_pa_total: number;
  }>;
  top_blesscomns: Array<{
    id: number;
    id_blesscomn: string;
    nama_blesscomn: string;
    wilayah?: string | null;
    attendance_total: number;
    newcomers_total: number;
    reports_count: number;
  }>;
  top_pembimbing: Array<{
    id: number;
    nama: string;
    wilayah?: string | null;
    total_laporan: number;
    jumlah_anak_pa: number;
  }>;
  recent_activity: {
    attendance: Array<Record<string, unknown>>;
    laporan_pa: Array<Record<string, unknown>>;
  };
  thresholds: {
    window_days: number;
    active_min_reports: number;
    less_active_min_reports: number;
    less_active_max_reports: number;
  };
};

export type Wilayah = {
  id: number;
  kode: string;
  nama: string;
  blesscomns_count?: number;
  pembimbings_count?: number;
  anak_pas_count?: number;
  laporan_pas_count?: number;
  attendance_reports_count?: number;
  blesscomn_splits_count?: number;
};

export type SimpleBuku = {
  id: number;
  id_buku: string;
  nama_buku: string;
  jumlah_bab?: number;
};

export type Buku = {
  id: number;
  id_buku: string;
  nama_buku: string;
  jenis_buku: string;
  jumlah_bab: number;
  deleted_at?: string | null;
};

export type SimplePembimbing = {
  id: number;
  nama: string;
  email?: string | null;
  wilayah_id?: number;
};

export type Pembimbing = {
  jemaat_id?: number | null;
  mentor_id?: number | null;
  id: number;
  nama: string;
  email?: string | null;
  nomor_wa?: string | null;
  wilayah_id: number;
  blesscomn_id: number;
  parent_pembimbing_id?: number | null;
  buku_id?: number | null;
  buku_lainnya?: string | null;
  wilayah?: Wilayah | null;
  blesscomn?: SimpleBlesscomn | null;
  parent?: SimplePembimbing | null;
  buku?: SimpleBuku | null;
  anak_pa_count?: number;
  anak_pa?: Array<{
    id: number;
    nama: string;
    wilayah_id: number;
    pembimbing_id?: number | null;
  }>;
  deleted_at?: string | null;
};

export type AnakPa = {
  jemaat_id?: number | null;
  mentor_id?: number | null;
  id: number;
  nama: string;
  email?: string | null;
  nomor_wa?: string | null;
  wilayah_id: number;
  blesscomn_id: number;
  pembimbing_id?: number | null;
  buku_id?: number | null;
  buku_lainnya?: string | null;
  wilayah?: Wilayah | null;
  blesscomn?: SimpleBlesscomn | null;
  pembimbing?: SimplePembimbing | null;
  buku?: SimpleBuku | null;
  deleted_at?: string | null;
};

export type LaporanPa = {
  id: number;
  wilayah_id: number;
  pembimbing_id: number;
  anak_pa_id: number;
  anak_pa_ids?: number[];
  buku_id: number;
  bab: number;
  tanggal_pa: string;
  wilayah?: Wilayah | null;
  pembimbing?: SimplePembimbing | null;
  anak_pa?: Pick<AnakPa, 'id' | 'nama'> | null;
  anak_pas?: Array<Pick<AnakPa, 'id' | 'nama'>>;
  buku?: SimpleBuku | null;
  deleted_at?: string | null;
};

export type AsyncOption = {
  id: number;
  label: string;
  nama?: string;
  email?: string | null;
  wilayah_id?: number;
  pembimbing_id?: number | null;
};

export type PemuridanReports = {
  meta: {
    period: {
      start_date: string;
      end_date: string;
      label: string;
    };
    new_range_period: {
      start_date: string;
      end_date: string;
      label: string;
    };
    thresholds: {
      window_days: number;
      active_min_reports: number;
      less_active_min_reports: number;
      less_active_max_reports: number;
    };
  };
  frequency: Array<Record<string, unknown>>;
  new_children: Array<Record<string, unknown>>;
  most_diligent: Array<Record<string, unknown>>;
  most_children: Array<Record<string, unknown>>;
  activity_status: {
    summary: Record<string, number>;
    items: Array<Record<string, unknown>>;
  };
  deleted: {
    pembimbing: Array<Record<string, unknown>>;
    anak_pa: Array<Record<string, unknown>>;
    laporan_pa: Array<Record<string, unknown>>;
  };
  new_range: {
    summary: Record<string, number>;
    pembimbing_baru: Array<Record<string, unknown>>;
    anak_pa_baru: Array<Record<string, unknown>>;
    relasi_pemuridan_baru: Array<Record<string, unknown>>;
    laporan_pa_baru: Array<Record<string, unknown>>;
  };
  mentor_chain: Array<Record<string, unknown>>;
};
