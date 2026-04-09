<?php

namespace Vietiso\Modules\Common\Middlewares;

use Closure;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Encoding\CannotDecodeContent;
use Lcobucci\JWT\Encoding\JoseEncoder;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Token\Parser;
use Lcobucci\JWT\Token\Plain;
use Lcobucci\JWT\Validation\Constraint\SignedWith;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Modules\Common\Helpers\Crypto;

class AuthMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->headers->has('Pos-Token')) {
            $jwt = $request->headers->get('Pos-Token');
            $token = $this->decodePosJwt($jwt);
            if (!$token) {
                return Response::json([
                    'result' => 'error',
                    'message' => 'Access token not found'
                ], 401);
            }
            Context::put('user', [
                'user_id' => $token->claims()->get('user_id'),
                'business_id' => $token->claims()->get('business_id')
            ]);
            return $next($request);
        }

        $accessToken = $request->bearerToken();
        if (empty($accessToken)) {
            return Response::json([
                'result' => 'error',
                'message' => 'Access token not found'
            ], 401);
        }

        $apiResults = Http::connect($request->getPreferredLanguage() ?? 'en')
            ->withHeader('x-api-key', '762f93615641162accd66ed831d8e507')
            ->get("app/get_access_token/$accessToken");
        $apiResults = $apiResults->json();
        if (isset($apiResults['result']) && $apiResults['result'] == 'error') {
            return Response::json([
                'error' => 1,
                'result' => 'error',
                'message' => $apiResults['message']
            ], 401);
        }

        if (isset($apiResults['result']) && $apiResults['result'] == 'success') {
            if ($apiResults['access_data']['expires'] < time()) {
                return Response::json([
                    'error' => 1,
                    'result' => 'error',
                    'message' => 'Access token expires'
                ], 401);
            }
            Context::put('user', [
                'business_id' => $apiResults['access_data']['potential_id'],
                'user_id' => $apiResults['access_data']['potential_contact_id']
            ]);
            return $next($request);
        }

        return Response::json([
            'message' => 'Access Denied. Invalid License key'
        ], 401);
    }

    protected function decodePosJwt(string $jwt): false|Plain
    {
        $parser = new Parser(new JoseEncoder());

        try {
            $token = $parser->parse($jwt);
        } catch (\Exception) {
            return false;
        }

        return $token;
    }
}
