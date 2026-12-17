<?php

/**
 * Description of PaymentMethod.php
 * @copyright Copyright (c) DOTSPLATFORM, LLC
 * @author    Eduard Danylov <eduard.danylov@dotsplatform.com>
 */

namespace Dots\Hutko\App\Client\Resources\Consts;

enum PaymentMethod: string
{
    case APPLE_PAY = 'apple';
    case GOOGLE_PAY = 'googlepay';
    case CARD = 'card';
}
