<?php

namespace Vietiso\Modules\Ticket\Controllers;

use DateTimeImmutable;
use Lcobucci\JWT\Builder;
use Lcobucci\JWT\JwtFacade;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Vietiso\Core\Context\Context;
use Vietiso\Core\Http\Response;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Core\HttpClient\Response as HttpClientResponse;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Support\Str;
use Vietiso\Modules\Ticket\DTOs\LoginTicketPosDTO;
use Vietiso\Modules\Ticket\Middlewares\IdentifyCounter;
use Vietiso\Modules\Ticket\Models\Counter;
use Vietiso\Modules\Ticket\Services\CounterPotentialContactServiceInterface;
use Vietiso\Modules\Ticket\Services\CounterServiceInterface;

#[Group(
    prefix: 'api/pos',
)]
class PosController
{
    public function __construct(
        protected CounterServiceInterface $counterService
    ) {}

    #[Post(
        uri: 'login',
        middlewares: [IdentifyCounter::class],
    )]
    public function loginTicketPos(LoginTicketPosDTO $loginTicketPosDTO)
    {
        /** @var Counter */
        $counter = Context::get('counter');

        /** @var HttpClientResponse */
        $response = Http::connect()->post('/pos/login', [
            'identifier' => $loginTicketPosDTO->identifier,
            'potential_id' => $counter->business_id,
        ]);

        if ($response->successful()) {
            $token = $this->createJwtToken($response->json('user'));
            return Response::json([
                'user' => $response->json('user'),
                'token' => $token,
                'counter' => $counter
            ]);
        }
    }

    protected function createJwtToken(array $potentialContact): string
    {
        $key = InMemory::base64Encoded(env('JWT_SECRET'));

        $token = (new JwtFacade())->issue(
            new Sha256(),
            $key,
            static fn(Builder $builder, DateTimeImmutable $issuedAt): Builder => $builder
                ->issuedBy(config('app.url'))
                ->permittedFor(config('app.url'))
                ->expiresAt($issuedAt->modify('+24 hours'))
                ->identifiedBy(Str::uuid())
                ->withClaim('user_id', $potentialContact['user_id'])
                ->withClaim('business_id', $potentialContact['business_id'])
                ->withClaim('name', $potentialContact['name'])
                ->withClaim('email', $potentialContact['email'])
                ->withClaim('image', $potentialContact['image'])
        );

        return $token->toString();
    }
}