<?php

declare(strict_types=1);

namespace Checkout\Application\Exception;

use PaymentOp\Core\Application\Exception\InvalidArgumentException;

class NotFinalProviderStatusException extends InvalidArgumentException {}
