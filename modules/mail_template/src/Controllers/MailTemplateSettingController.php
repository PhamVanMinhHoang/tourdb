<?php

namespace Vietiso\Modules\MailTemplate\Controllers;

use Exception;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mailer\Transport;
use Vietiso\Core\Http\Request;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Mail\Facade\Mail;
use Vietiso\Core\Mail\Mailer;
use Vietiso\Core\Route\Attributes\Get;
use Vietiso\Core\Route\Attributes\Group;
use Vietiso\Core\Route\Attributes\Post;
use Vietiso\Modules\Common\Helpers\Crypto;
use Vietiso\Modules\Common\Middlewares\AuthMiddleware;
use Vietiso\Modules\MailTemplate\Models\MailTemplateSetting;

#[Group(
    prefix: 'api/emailsettings',
    middlewares: [AuthMiddleware::class]
)]
class MailTemplateSettingController
{
    #[Get(
        uri: '/',
    )]
    public function index()
    {
        $settings = MailTemplateSetting::query()->get()->toArray();

        $result = [];
        foreach ($settings as $row) {
            $result[$row['key']] = $row['value'];
        }

        return Response::json([
            'message' => 'Lấy danh sách cấu hình mail thành công',
            'data'    => $result,
        ]);
    }

    #[Post(
        uri: '/',
    )]
    public function store(Request $request)
    {
        $data = $request->all();

        foreach ($data as $key => $value) {
            if ($key === 'smtp_password') {
                $value = Crypto::encrypt($value);
            }

            MailTemplateSetting::updateOrCreate(
                ['key' => $key],
                [
                    'value'      => $value,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]
            );
        }

        return Response::json([
            'message' => 'Lưu cấu hình mail thành công',
        ]);
    }


    #[Post(
        uri: '/test',
        excludedMiddlewares: [AuthMiddleware::class]
    )]
    public function sendTest(Request $request)
    {
        $email = $request->input('email');
        if (empty($email)) {
            return Response::json(['message' => 'Email test không được để trống'], 400);
        }

        $settingsCollection = MailTemplateSetting::query()->get(['key', 'value']);
        $settings = $settingsCollection->pluck('value', 'key')->all();

        // Giải mã mật khẩu
        $smtpPassword = Crypto::decrypt($settings['smtp_password']);

        $mailer = Mail::from(new Address($settings['from_email'], $settings['from_name']))
            ->to($email)
            ->subject('Email Test từ hệ thống')
            ->html('Đây là email được gửi để kiểm tra cấu hình SMTP của bạn. Nếu bạn nhận được email này, cấu hình đã thành công.');

        $transport = $mailer->getSymfonyTransport();
        $transport->setUsername($settings['smtp_username']);
        $transport->setPassword($smtpPassword);
        $mailer->send();

        return Response::json([
            'message' => "Đã gửi mail test tới $email",
        ]);
    }
}
