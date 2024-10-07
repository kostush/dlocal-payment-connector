<?php

declare(strict_types=1);

namespace Checkout\Application\ConstantBag;

final class CoreIpn
{
    public const CHECKOUT_TRANSACTION_TYPE = 'checkout';
    public const ENGINE_IPN_URL = '/v1/checkout/operate-force';

    public const PRODUCT_NAME_EMI = 'emi';
    public const PRODUCT_NAME_PSP = 'psp';

    public const REFUND_TRANSACTION_TYPE = 'refund';
    public const ENGINE_V2_WEBHOOK_REFUND_URL = '/v2/webhook/refund';
    public const ENGINE_V1_WEBHOOK_REFUND_ACCEPTED_URL = '/v1/webhooks/refunds/accepted';
    public const ENGINE_V1_WEBHOOK_REFUND_REJECTED_URL = '/v1/webhooks/refunds/rejected';
}
