import { Navigate, useLocation } from 'react-router-dom';
import { PropsWithChildren } from 'react';
import { useAuth } from './AuthContext';

export function ProtectedRoute({
  ability,
  children,
}: PropsWithChildren<{ ability?: string }>) {
  const { user, isLoading, hasAbility } = useAuth();
  const location = useLocation();

  if (isLoading) {
    return (
      <div className="flex min-h-screen items-center justify-center bg-dashboard-glow px-6">
        <div className="panel w-full max-w-md p-10 text-center">
          <p className="font-display text-3xl text-slatefire">Igniteyouth</p>
          <p className="mt-3 text-sm text-slate-500">Memuat ruang kerja Anda...</p>
        </div>
      </div>
    );
  }

  if (!user) {
    return <Navigate to="/login" replace state={{ from: location }} />;
  }

  if (ability && !hasAbility(ability)) {
    return <Navigate to="/dashboard" replace />;
  }

  return <>{children}</>;
}
