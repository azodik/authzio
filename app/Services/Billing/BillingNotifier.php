<?php

namespace App\Services\Billing;

use App\Services\Billing\Concerns\ChecksBillingThresholds;
use App\Services\Billing\Concerns\SendsBillingAlerts;
use App\Services\Mail\TransactionalMailer;

class BillingNotifier
{
    use ChecksBillingThresholds, SendsBillingAlerts;

    public function __construct(
        private readonly TransactionalMailer $mailer,
    ) {}
}
