<?php

namespace Vietiso\Modules\Ticket\Middlewares;

use Vietiso\Core\Container\Inject;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Modules\Ticket\Services\Contracts\PlaceServiceInterface;

class ResolvePlaceDomain
{
    #[Inject]
    protected PlaceServiceInterface $placeService;

    public function handle(Request $request, \Closure $next)
    {
        $url = $request->headers->get('origin');

        if (empty($url)) {
            return Response::json([
                'message' => 'Not Found',
            ], 404);
        }

        $domain = parse_url($url, PHP_URL_HOST);
        if ($domain === 'localhost') {
            $domain = 'xtickets.xlooca.com';
        }
        $place =  $this->placeService->getPlaceByDomain($domain);
        if (!$place) {
            return Response::json([
                'message' => 'Not Found',
            ], 404);
        }
        Context::put('user.business_id', $place->business_id);
        Context::put('place_id', $place->id);

        return $next($request);
    }
}
