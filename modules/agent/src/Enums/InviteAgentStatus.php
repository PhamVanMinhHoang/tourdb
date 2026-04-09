<?php

namespace Vietiso\Modules\Agent\Enums;

enum InviteAgentStatus: int
{
    case NOT_INVITED = 0;
    case PENDING = 1;
    case ACCEPTED = 2;
    case DECLINED = 3;
}