<?php

namespace Vietiso\Modules\Ward\Repositories\Interfaces;

interface WardRepositoryInterface
{
    /**
     * Lấy ward theo code
     */
    public function getWardByCode($code);
}