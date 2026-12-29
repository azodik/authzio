<?php

namespace App\Services\Billing;

use App\Services\Billing\Concerns\HandlesDodoPaymentWebhooks;
use App\Services\Billing\Concerns\HandlesDodoSubscriptionWebhooks;
use App\Services\Billing\Concerns\ProcessesDodoWebhooks;
use App\Services\Billing\Concerns\VerifiesDodoWebhooks;

class DodoWebhookProcessor
{
    use HandlesDodoPaymentWebhooks, HandlesDodoSubscriptionWebhooks, ProcessesDodoWebhooks, VerifiesDodoWebhooks;

    public function __construct(
        private readonly DodoPaymentsClient $dodo,
    ) {}
}
