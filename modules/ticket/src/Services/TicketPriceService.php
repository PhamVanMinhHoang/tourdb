<?php

namespace Vietiso\Modules\Ticket\Services;

use Vietiso\Modules\Common\Services\BaseService;
use Vietiso\Modules\Ticket\Models\TicketPrice;
use Vietiso\Core\Filesystem\Facade\Filesystem;
use Vietiso\Modules\Common\Enums\PriceType;
use Vietiso\Modules\Common\Helpers\Money;
use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Query\Builder;
use Vietiso\Core\Date\Date;

class TicketPriceService extends BaseService implements TicketPriceServiceInterface
{
    protected string $model = TicketPrice::class;

    /**
     * Lấy danh sách giá vé theo đối tượng của ID vé.
     */
    public function getListPricePlaceObjectByTicketId(int $ticket_id, string $year_month): Collection
    {
        $date  = Date::createFromFormat('!Y-m', $year_month);
        $start = $date->startOfMonth()->toDateString();
        $end   = $date->endOfMonth()->toDateString();

        return $this->model()
            ->select(
                'ticket_prices.id as ticket_price_id',
                'ticket_prices.ticket_id',
                'ticket_prices.place_object_id',
                'ticket_prices.sale_date',
                'ticket_prices.price_individual',
                'ticket_prices.price_group',
                'ticket_prices.price_travel_agent',
                'ticket_prices.quantity',
                'ticket_prices.quantity_sold',
                'ticket_prices.type_week',
                'ticket_prices.is_locked',
                'ticket_prices.lang_id',

                'place_objects.title',
                'place_objects.description',
                'place_objects.is_default',
            )
            ->join('place_objects', 'place_objects.id', 'ticket_prices.place_object_id', '=')
            ->where('ticket_prices.ticket_id', $ticket_id)
            ->whereBetween('ticket_prices.sale_date', [$start, $end])
            ->orderBy('ticket_prices.sale_date', 'asc')
            ->get();
    }

    /**
     * Lấy giá vé theo ngày của tất cả vé theo điểm.
     * Nếu ngày ko được cấu hình giá thì sẽ lấy theo giá mặc định
     */
    public function getTicketPriceByDate(iterable $ticket_ids, string $sale_date, int $type_week_price): Collection {
        $model = $this->model();
        $table = $model->getTable();

        $results = $model->table($table, 'tp')
            ->join('tickets as t', 't.id', 'tp.ticket_id')
            ->join('place_objects as po', 'po.id', 'tp.place_object_id')
            ->whereIn('tp.ticket_id', $ticket_ids)
            ->where(function (Builder $query) use ($sale_date, $type_week_price, $table) {
                $query->where('tp.sale_date', $sale_date)
                    ->orWhere(function ($query) use ($type_week_price, $table, $sale_date) {
                        $subQuery = $this->model()
                            ->table($table, 'tp2')
                            ->selectRaw(1)
                            ->whereColumn('tp.ticket_id', 'tp2.ticket_id')
                            ->where('tp2.sale_date', $sale_date);

                        $query->where('tp.is_default', 1)
                            ->where('tp.type_week', $type_week_price)
                            ->whereNotExists($subQuery);
                    });
            })
            ->orderByDesc('t.order_no')
            ->orderByDesc('tp.sale_date')
            ->orderByDesc('po.order_no')
            ->select(
                'tp.id as ticket_price_id',
                'tp.ticket_id',
                'tp.place_object_id',
                'tp.sale_date',
                'tp.price_individual',
                'tp.price_group',
                'tp.price_travel_agent',
                'tp.quantity',
                'tp.quantity_sold',
                'tp.type_week',
                'tp.is_default as price_default', 
                'tp.is_locked',
                'tp.lang_id',

                'po.title as place_title',
                'po.description',
                'po.is_default',
                'po.image as place_object_image',

                't.title as ticket_title',
                't.image',
                't.code',
                't.tax',
                't.tax_included'
            )
            ->get();

        return $results->map(function ($item) {
            // Ghép domain cho ảnh
            $item['image'] = Filesystem::publicUrl($item['image'] ?? '');
            $item['ticket_price_id'] = (string) $item['ticket_price_id'];
            return $item;
        });
    }

    /**
     * Lấy giá min của tất cả vé trong ngày
     */
    public function getTicketPriceMinByDate(iterable $ticket_ids, string $sale_date, int $type_week_price): Collection {
        $ticket_ids = iterator_to_list($ticket_ids);
        $ticket_ids = join(',', $ticket_ids);

        $results = DB::connection()->select("
            SELECT
                tp.ticket_id,
                MIN(tp.price_individual) AS min_price_individual,
                MIN(tp.price_group) AS min_price_group,
                MIN(tp.price_travel_agent) AS min_price_travel_agent,
                t.tax,
                t.tax_included
            FROM default_ticket_prices tp
            JOIN default_tickets t ON t.id = tp.ticket_id
            WHERE
                tp.ticket_id IN ($ticket_ids)
            AND (
                tp.sale_date = '$sale_date'
                OR (
                    tp.is_default = 1
                    AND tp.type_week = $type_week_price
                    AND NOT EXISTS (
                        SELECT 1 FROM default_ticket_prices tp2 WHERE tp2.ticket_id = tp.ticket_id AND tp2.sale_date = '$sale_date'
                    )
                )
            )
            GROUP BY
                tp.ticket_id,
                t.tax,
                t.tax_included
            ORDER BY
                tp.ticket_id DESC
        ");
        return collect($results);
    }

    public function getListTicketPriceByIds(iterable $ticketPriceIds, PriceType $typePrice): Collection
    {
        $ticketPriceIds = iterator_to_list($ticketPriceIds);
        return $this->model()
            ->join('tickets', 'tickets.id', 'ticket_prices.ticket_id')
            ->whereIn('ticket_prices.id', $ticketPriceIds)
            ->select('ticket_prices.*', 'tickets.tax_included', 'tickets.tax')
            ->get()
            ->map(function (TicketPrice $ticketPrice) use ($typePrice) {
                $price = match ($typePrice) {
                    PriceType::INDIVIDUAL => $ticketPrice->price_individual,
                    PriceType::GROUP => $ticketPrice->price_group,
                    PriceType::TRAVEL_AGENT => $ticketPrice->price_travel_agent,
                };

                if ($ticketPrice->tax_included) {
                    $ticketPrice->price_after_tax = $price;
                    $ticketPrice->price_before_tax = Money::getPriceBeforeTax(
                        $ticketPrice->price_after_tax,
                        $ticketPrice->tax
                    );
                } else {
                    $ticketPrice->price_before_tax = $price;
                    $ticketPrice->price_after_tax = Money::getPriceAfterTax(
                        $ticketPrice->price_before_tax,
                        $ticketPrice->tax
                    );
                }
                return $ticketPrice;
            });
    }

    /**
     * Lấy danh sách giá vé mặc định theo ID vé.
     */
    public function getListPriceDefaultByTicketId(int $ticket_id): Collection
    {
        return TicketPrice::select(
            'id as ticket_price_id',
            'ticket_id',
            'place_object_id',
            'sale_date',
            'price_individual',
            'price_group',
            'price_travel_agent',
            'quantity',
            'quantity_sold',
            'type_week',
            'is_default',
            'is_locked',
            'lang_id',
        )
            ->where('ticket_id', $ticket_id)
            ->where('is_default', 1)
            ->get();
    }

    /**
     * Lấy business_id theo ticket_price_id
     */
    public function getBusinessIdByTicketPriceId(int $ticket_price_id): ?int
    {
        $query = $this->model()
            ->select('tickets.business_id as business_id')
            ->join('tickets', 'tickets.id', 'ticket_prices.ticket_id', '=')
            ->where('ticket_prices.id', $ticket_price_id)
            ->value('business_id');
        return $query;
    }

    /**
     * Lấy place_id theo ticket_price_id
     */
    public function getPlaceIdByTicketPriceId(int $ticket_price_id): ?int
    {
        $query = $this->model()
            ->where('id', $ticket_price_id)
            ->value('place_id');
        return $query;
    }
}