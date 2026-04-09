<?php

namespace Vietiso\Core\Mail\Facade;

use Vietiso\Core\App;
use Vietiso\Core\Support\Facade;
use Vietiso\Core\Mail\MailerInterface;

/**
 * @method static \Vietiso\Core\Mail\Mailer html($body, string $charset = 'utf-8')
 * @method static \Vietiso\Core\Mail\Mailer text($body, string $charset = 'utf-8')
 * @method static \Vietiso\Core\Mail\Mailer subject(string $subject)
 * @method static \Vietiso\Core\Mail\Mailer from(\Symfony\Component\Mime\Address|string ...$addresses)
 * @method static \Vietiso\Core\Mail\Mailer to(\Symfony\Component\Mime\Address|string ...$addresses)
 * @method static \Vietiso\Core\Mail\Mailer cc(\Symfony\Component\Mime\Address|string ...$addresses)
 * @method static \Vietiso\Core\Mail\Mailer bcc(\Symfony\Component\Mime\Address|string ...$addresses)
 * @method static \Vietiso\Core\Mail\Mailer replyTo(\Symfony\Component\Mime\Address|string ...$addresses)
 * @method static \Vietiso\Core\Mail\Mailer addTextHeader(string $name, string $value)
 * @method static \Vietiso\Core\Mail\Mailer addIdHeader(string $name, string|array $ids)
 * @method static void send(?\Vietiso\Core\Mail\Mailable $mail = null)
 * @method static void queue(?\Vietiso\Core\Mail\Mailable $mail = null)
 * @method static void defer(?\Vietiso\Core\Mail\Mailable $mail = null)
 * @method static mixed getSymfonyTransport()
 */
class Mail extends Facade
{
    protected static function getFacadeAccessor(): string|object
    {
        return 'mailer';
    }

    public static function driver(string $driver): MailerInterface
    {
        return App::service('mailer_factory')->driver($driver);
    }
}