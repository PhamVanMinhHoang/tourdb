<?php

namespace Vietiso\Modules\Ticket\Middlewares;

use Vietiso\Modules\Ticket\Services\CounterServiceInterface;
use Vietiso\Core\Container\Inject;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Http\Request;
use Closure;

class IdentifyCounter
{
    #[Inject]
    private CounterServiceInterface $counterService;

    /**
     * Xác định quầy bán vé dựa trên IP của client.
     */
    public function handle(Request $request, Closure $next)
    {
        $counter = $this->counterService->getCounterByIPMask($request->ip());
        if (!$counter) {
            return Response::json([
                'msg'     => 'error',
                'message' => 'Không tìm thấy thông tin quầy theo IP',
            ], 401);
        }

        Context::put('counter', $counter);
        return $next($request);
    }
}