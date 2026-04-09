<?php

namespace Vietiso\Modules\User\Controllers;

use DateTimeImmutable;
use Lcobucci\JWT\JwtFacade;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Lcobucci\JWT\Token\Builder;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\HttpClient\Facade\Http;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Core\Route\Attributes\Put;
use Vietiso\Core\Support\Str;
use Vietiso\Modules\Common\DTOs\UploadImageDTO;
use Vietiso\Modules\User\DTOs\LoginDTO;
use Vietiso\Modules\User\DTOs\RegisterDTO;
use Vietiso\Modules\User\DTOs\UpdateProfile;

#[Group('api/user')]
class UserController
{
    #[Post('login')]
    public function login(LoginDTO $loginDTO)
    {
        $res = Http::connect()
            ->post('/app/login', [
                ...$loginDTO->toArray(),
                "type_account" => "1",
                "firebase_token" => "1"
            ]);
        $success = $res->successful() && $res->json('result') == 'success';
        if ($success) {
            $data = $res->json();
            return Response::json([
                'message' => 'Đăng nhập thành công',
                'logged_data' => $data['logged_data'],
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'],
            ]);
        }

        return Response::json([
            'message' => 'Login failed'
        ], 401);
    }

    #[Post('refresh-token')]
    public function refreshToken(Request $request)
    {
        $res = Http::connect()
            ->post('/app/refesh-token', [
                'refresh_token' => $request->input('refresh_token', ''),
            ]);
        $success = $res->successful() && $res->json('result') == 'success';
        if ($success) {
            $data = $res->json();
            return Response::json([
                'message' => 'Đăng nhập thành công',
                'access_token' => $data['access_token'],
                'refresh_token' => $data['refresh_token'],
            ]);
        }

        return Response::json($res->json(), 401);
    }

    #[Post('upload-avatar')]
    public function uploadAvatar(Request $request, UploadImageDTO $uploadImageDTO)
    {
        $image = $uploadImageDTO->image;
        $res = Http::connect()
            ->attach(
                'image',
                $image->getPathname(),
                $image->getMimeType(),
                $image->getClientOriginalName()
            )
            ->withToken($request->bearerToken())
            ->post('/potential-contact/upload-image');

        if ($res->successful() && $res->json('result') == 'success') {
            return Response::json([
                'message' => 'Upload avatar success',
                'avatar' => $res->json('up_image')
            ]);
        }

        return Response::json([
            'message' => 'Upload avatar failed'
        ], 500);
    }

    #[Put('profile')]
    public function updateProfile(Request $request, UpdateProfile $updateProfile)
    {
        $res = Http::connect()
            ->withToken($request->bearerToken())
            ->put('/potential-contact/profile', $updateProfile);

        if ($res->successful() && $res->json('result') == 'success') {
            return Response::json([
                'message' => 'Update profile success'
            ]);
        }

        return Response::json([
            'message' => 'Update profile failed'
        ], 500);
    }

    #[Post('register')]
    public function register(RegisterDTO $registerDTO)
    {
        $res = Http::connect()->post('/potential/add', $registerDTO->toArray());
        if ($res->successful() && $res->json('result') == 'success') {
            return Response::json([
                'message' => 'Register success',
            ]);
        }

        return Response::json([
            'message' => 'Register failed'
        ], 500);
    }

    #[Post('forgot-password')]
    public function forgotPassword(Request $request)
    {
        $email = $request->input('email', '');
        $res = Http::connect()->post('/potential/forgot-password', [
            'email' => $email
        ]);

        if ($res->successful()) {
            return Response::json([
                'message' => 'Forgot password success',
            ]);
        }

        return Response::json([
            'message' => 'Forgot password failed'
        ], 401);
    }

    protected function createJwtToken(array $data, bool $isRefreshToken = false): string
    {
        $key = InMemory::base64Encoded(env('JWT_SECRET'));

        $token = (new JwtFacade())->issue(
            new Sha256(),
            $key,
            static fn(Builder $builder, DateTimeImmutable $issuedAt): Builder => $builder
                ->issuedBy(config('app.url'))
                ->permittedFor(config('app.url'))
                ->expiresAt($isRefreshToken ? $issuedAt->modify('+30 days') : $issuedAt->modify('+8 hours'))
                ->identifiedBy(Str::uuid())
                ->withClaim('business_id', $data['potential_id'])
                ->withClaim('user_id', $data['potential_contact_id'])
        );

        return $token->toString();
    }
}
