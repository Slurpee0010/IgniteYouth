import JemaatPage from './pages/jemaat/JemaatPage';
import VerificationPage from './pages/jemaat/VerificationPage';
import PostalPage from './pages/jemaat/PostalPage';
import IgnitePage from './pages/ignite/IgnitePage';
import IgniteSummaryPage from './pages/ignite/IgniteSummaryPage';
import BlesscomnMembersPage from './pages/blesscomns/BlesscomnMembersPage';
import { Navigate, Route, Routes } from 'react-router-dom';
import { ProtectedRoute } from './auth/ProtectedRoute';
import AppShell from './layout/AppShell';
import LoginPage from './pages/LoginPage';
import DashboardPage from './pages/DashboardPage';
import BlesscomnListPage from './pages/blesscomns/BlesscomnListPage';
import BlesscomnFormPage from './pages/blesscomns/BlesscomnFormPage';
import AttendanceListPage from './pages/attendance/AttendanceListPage';
import AttendanceFormPage from './pages/attendance/AttendanceFormPage';
import AnakPaFormPage from './pages/anakPa/AnakPaFormPage';
import AnakPaListPage from './pages/anakPa/AnakPaListPage';
import BukuFormPage from './pages/buku/BukuFormPage';
import BukuListPage from './pages/buku/BukuListPage';
import LaporanPaFormPage from './pages/laporanPa/LaporanPaFormPage';
import LaporanPaListPage from './pages/laporanPa/LaporanPaListPage';
import PemuridanReportsPage from './pages/pemuridan/PemuridanReportsPage';
import PembimbingFormPage from './pages/pembimbing/PembimbingFormPage';
import PembimbingListPage from './pages/pembimbing/PembimbingListPage';
import SplitListPage from './pages/splits/SplitListPage';
import SplitFormPage from './pages/splits/SplitFormPage';
import ReportsPage from './pages/ReportsPage';
import UsersPage from './pages/UsersPage';
import AuditLogsPage from './pages/AuditLogsPage';
import NotFoundPage from './pages/NotFoundPage';
import WilayahListPage from './pages/wilayahs/WilayahListPage';

export function AppRouter() {
  return (
    <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route
        element={
          <ProtectedRoute>
            <AppShell />
          </ProtectedRoute>
        }
      >
        <Route
          path="/jemaat"
          element={
            <ProtectedRoute ability="view-jemaat">
              <JemaatPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/jemaat/:id"
          element={
            <ProtectedRoute ability="view-jemaat">
              <JemaatPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/verifikasi-jemaat"
          element={
            <ProtectedRoute ability="reconcile-jemaat">
              <VerificationPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/kode-pos"
          element={
            <ProtectedRoute ability="manage-postal">
              <PostalPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/ignite"
          element={
            <ProtectedRoute ability="view-ignite">
              <IgnitePage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/ignite/ringkasan"
          element={
            <ProtectedRoute ability="view-ignite">
              <IgniteSummaryPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/blesscomns/:id/members"
          element={
            <ProtectedRoute ability="view-blesscomns">
              <BlesscomnMembersPage />
            </ProtectedRoute>
          }
        />
        <Route index element={<Navigate to="/dashboard" replace />} />
        <Route
          path="/dashboard"
          element={
            <ProtectedRoute ability="view-dashboard">
              <DashboardPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/blesscomns"
          element={
            <ProtectedRoute ability="view-blesscomns">
              <BlesscomnListPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/blesscomns/new"
          element={
            <ProtectedRoute ability="manage-blesscomns">
              <BlesscomnFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/blesscomns/:id/edit"
          element={
            <ProtectedRoute ability="manage-blesscomns">
              <BlesscomnFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/attendance"
          element={
            <ProtectedRoute ability="view-attendance">
              <AttendanceListPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/attendance/new"
          element={
            <ProtectedRoute ability="manage-attendance">
              <AttendanceFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/attendance/:id/edit"
          element={
            <ProtectedRoute ability="manage-attendance">
              <AttendanceFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/buku"
          element={
            <ProtectedRoute ability="view-books">
              <BukuListPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/buku/new"
          element={
            <ProtectedRoute ability="manage-books">
              <BukuFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/buku/:id/edit"
          element={
            <ProtectedRoute ability="manage-books">
              <BukuFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/pembimbing"
          element={
            <ProtectedRoute ability="view-pembimbing">
              <PembimbingListPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/pembimbing/new"
          element={
            <ProtectedRoute ability="manage-pembimbing">
              <PembimbingFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/pembimbing/:id/edit"
          element={
            <ProtectedRoute ability="manage-pembimbing">
              <PembimbingFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/anak-pa"
          element={
            <ProtectedRoute ability="view-anak-pa">
              <AnakPaListPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/anak-pa/new"
          element={
            <ProtectedRoute ability="manage-anak-pa">
              <AnakPaFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/anak-pa/:id/edit"
          element={
            <ProtectedRoute ability="manage-anak-pa">
              <AnakPaFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/laporan-pa"
          element={
            <ProtectedRoute ability="view-laporan-pa">
              <LaporanPaListPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/laporan-pa/new"
          element={
            <ProtectedRoute ability="manage-laporan-pa">
              <LaporanPaFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/laporan-pa/:id/edit"
          element={
            <ProtectedRoute ability="manage-laporan-pa">
              <LaporanPaFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/splits"
          element={
            <ProtectedRoute ability="view-splits">
              <SplitListPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/splits/new"
          element={
            <ProtectedRoute ability="manage-splits">
              <SplitFormPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/pemuridan/reports"
          element={
            <ProtectedRoute ability="view-pemuridan-reports">
              <PemuridanReportsPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/reports"
          element={
            <ProtectedRoute ability="view-reports">
              <ReportsPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/wilayahs"
          element={
            <ProtectedRoute ability="view-wilayahs">
              <WilayahListPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/users"
          element={
            <ProtectedRoute ability="manage-users">
              <UsersPage />
            </ProtectedRoute>
          }
        />
        <Route
          path="/audit-logs"
          element={
            <ProtectedRoute ability="view-audit-logs">
              <AuditLogsPage />
            </ProtectedRoute>
          }
        />
      </Route>
      <Route path="*" element={<NotFoundPage />} />
    </Routes>
  );
}
