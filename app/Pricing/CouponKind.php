<?php

namespace App\Pricing;

enum CouponKind
{
    case Percent;
    case Flat;
    case FreeShipping;
}
