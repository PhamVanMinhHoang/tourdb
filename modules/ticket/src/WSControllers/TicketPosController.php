<?php

namespace Vietiso\Modules\Ticket\WSControllers;

use Vietiso\Modules\Booking\Services\BookingItemServiceInterface;
use Vietiso\Core\Websocket\Server\Events\OnMessageInterface;
use Vietiso\Core\Websocket\Server\Events\OnCloseInterface;
use Vietiso\Core\Websocket\Server\Attributes\Route;
use Vietiso\Core\Snowflake\Facade\Snowflake;
use Swoole\WebSocket\Server;
use Swoole\WebSocket\Frame;
use Vietiso\Core\Coroutine\Coroutine;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Support\Str;

#[Route('/ws/pos')]
class TicketPosController implements OnMessageInterface, OnCloseInterface
{
    protected Server $server;

    public function __construct(protected BookingItemServiceInterface $bookingItemService) {}

    public function onMessage(Server $server, Frame $frame): void
    {
        $this->server = $server;

        $data = $frame->data;
        if (Str::isJson($data)) {
            $data = json_decode($data, true);

            if (isset($data['act'])) {
                if ($data['act'] == 'join_room') {
                    $this->joinRoom($frame->fd, $data['title']);
                    return;
                }

                if ($data['act'] == 'sync_booking') {
                    $message = $data['message'];
                    $this->sendInfoBooking($message['booking_id'], $message['qr_code']);
                    return;
                }

                if ($data['act'] == 'clear_booking') {
                    $this->sendRoomMessage(['event' => 'clear_booking',], 'pos');
                    return;
                }
            }
        }
    }

    public function onClose(Server $server, int $fd, int $reactorId): void
    {
        Coroutine::create(function () use ($fd) {
            $this->leavAllRoom($fd);
        });
    }

    protected function joinRoom(int $fd, string $roomTitle): bool
    {
        $room = DB::table('websocket_rooms')->where('title', $roomTitle)->first();
        if (empty($room)) {
            return DB::transaction(function () use ($fd, $roomTitle) {
                $roomId = Snowflake::id();
                DB::table('websocket_rooms')->insert([
                    'id' => Snowflake::id(),
                    'title' => $roomTitle,
                ]);
                DB::table('room_connections')->insert([
                    'id' => Snowflake::id(),
                    'room_id' => $roomId,
                    'fd' => $fd,
                ]);
                return true;
            });
        }

        return (bool) DB::table('room_connections')->insert([
            'id' => Snowflake::id(),
            'room_id' => $room['id'],
            'fd' => $fd,
        ]);
    }

    protected function leavAllRoom(int $fd)
    {
        DB::table('room_connections')->where('fd', $fd)->delete();
    }

    protected function sendRoomMessage(array $data, string $roomTitle, int $exceptFd = 0)
    {
        $room = DB::table('websocket_rooms')->where('title', $roomTitle)->first();
        if (empty($room)) {
            return;
        }

        $connections = DB::table('room_connections')->where('room_id', $room['id'])->get();
        foreach ($connections as $connection) {
            if ($connection['fd'] !== $exceptFd) {
                $this->server->push($connection['fd'], json_encode($data));
            }
        }
    }

    protected function sendInfoBooking(int $bookingId, string $qrCode)
    {
        $bookingTicketItems = $this->bookingItemService->getBookingTicketItemsByBookingId($bookingId);
        $this->sendRoomMessage([
            'event' => 'sync_bk_items',
            'booking_items' => $bookingTicketItems,
            'qr_code' => $qrCode,
        ], 'pos');
    }
}