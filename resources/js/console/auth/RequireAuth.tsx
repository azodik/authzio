import { lazy } from 'react';
import { Navigate, Outlet, useLocation } from 'react-router';
import { useAuth } from '../auth/AuthContext';
import { Skeleton } from '../components/Skeleton';
import { setPendingAuthRedirect } from '../lib/authRedirect';
import { isProtectedConsolePath } from '../lib/consolePaths';

const NotFoundPage = lazy(() =>
    import('../routes/NotFoundPage').then((module) => ({ default: module.NotFoundPage })),
);

export function RequireAuth() {
    const { user, loading } = useAuth();
    const location = useLocation();

    if (loading) {
        return (
            <div className="flex min-h-screen items-center justify-center bg-paper">
                <Skeleton className="h-8 w-40" />
            </div>
        );
    }

    if (!user) {
        if (!isProtectedConsolePath(location.pathname)) {
            return <NotFoundPage standalone />;
        }

        const redirect = `${location.pathname}${location.search}`;
        if (redirect !== '/' && !redirect.startsWith('/login')) {
            setPendingAuthRedirect(redirect);
        }

        return <Navigate to="/login" replace />;
    }

    return <Outlet />;
}
