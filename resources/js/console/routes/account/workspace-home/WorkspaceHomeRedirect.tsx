import { Building2, Plus } from 'lucide-react';
import { Link, Navigate } from 'react-router';
import { EmptyState } from '@/components/EmptyState';
import { MyInvitationsPanel } from '@/components/MyInvitationsPanel';
import { Skeleton } from '@/components/Skeleton';
import { useI18n } from '@/hooks/useI18n';
import { orgPath } from '@/lib/paths';
import { useWorkspace } from '@/workspace/WorkspaceContext';

/**
 * `/console` → last/active organization, or invites + create-org when none exist.
 */
export function WorkspaceHomeRedirect() {
    const { organization, organizations, loading } = useWorkspace();
    const { t } = useI18n();

    if (loading) {
        return (
            <div className="flex min-h-[40vh] items-center justify-center">
                <Skeleton className="h-8 w-48" />
            </div>
        );
    }

    const target = organization ?? organizations[0] ?? null;
    if (target) {
        return <Navigate to={orgPath(target.id)} replace />;
    }

    return (
        <div>
            <MyInvitationsPanel variant="banner" />
            <EmptyState
                icon={Building2}
                title={t('console.page.organizations.first_title')}
                description={t('console.page.organizations.first_description')}
                action={
                    <Link
                        to="/onboarding"
                        className="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm transition-colors hover:bg-primary/90 focus-visible:ring-2 focus-visible:ring-teal/40 focus-visible:ring-offset-1 focus-visible:ring-offset-paper focus-visible:outline-none"
                    >
                        <Plus className="size-4" strokeWidth={2} />
                        {t('console.switcher.create_org')}
                    </Link>
                }
            />
        </div>
    );
}
