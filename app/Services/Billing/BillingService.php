<?php

namespace App\Services\Billing;

use App\Services\Billing\Concerns\ExecutesBillingCheckouts;
use App\Services\Billing\Concerns\FinalizesUpgradePayments;
use App\Services\Billing\Concerns\ManagesBillingInvoices;
use App\Services\Billing\Concerns\PreviewsBillingPlanChanges;
use App\Services\Billing\Concerns\ProvidesBillingDashboard;
use App\Services\Billing\Concerns\ResolvesBillingPayments;
use App\Services\Billing\Concerns\SchedulesBillingCancellations;

class BillingService
{
    use ExecutesBillingCheckouts;
    use FinalizesUpgradePayments;
    use ManagesBillingInvoices;
    use PreviewsBillingPlanChanges;
    use ProvidesBillingDashboard;
    use ResolvesBillingPayments;
    use SchedulesBillingCancellations;

    public function __construct(
        private readonly UsageTracker $usageTracker,
        private readonly DodoPaymentsClient $dodo,
        private readonly BillingNotifier $notifier,
    ) {}
}
