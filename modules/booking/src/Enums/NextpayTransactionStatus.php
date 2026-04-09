<?php

namespace Vietiso\Modules\Booking\Enums;

enum NextpayTransactionStatus: int
{
    case PENDING = 90;
    case REJECTED = 91;
    case FAIL = 97;
    case REFUND = 99;
    case APPROVED = 100;
    case REVERSED = 101;
    case VOIDED = 102;
    case SETTLED = 104;
}