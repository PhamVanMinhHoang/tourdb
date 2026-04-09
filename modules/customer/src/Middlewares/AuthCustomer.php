<?php

namespace Vietiso\Modules\Customer\Middlewares;

use Lcobucci\JWT\Encoding\JoseEncoder;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Http\Response;
use Lcobucci\JWT\Token\Parser;
use Vietiso\Core\Http\Request;
use Closure;

class AuthCustomer
{
    public function handle(Request $request, Closure $next)
    {
        $accessToken = $request->bearerToken();
        if (empty($accessToken)) {
            return Response::json([
                'result' => 'error',
                'message' => 'Access token not found'
            ], 401);
        }

        try {
            $parser = new Parser(new JoseEncoder());
            $plain = $parser->parse($accessToken);
            Context::put('customer_id', $plain->claims()->get('id'));
        } catch (\Exception) {
            return Response::json([
                'message' => 'Access Denied. Invalid License key'
            ], 401);
        }

        return $next($request);
    }
}
