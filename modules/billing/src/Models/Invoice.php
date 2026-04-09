<?php

namespace Vietiso\Modules\Billing\Models;

use Vietiso\Core\Database\Attributes\Accessor;
use Vietiso\Core\Database\Model\Casts\AsString;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Filesystem\Facade\Filesystem;
use Vietiso\Core\Snowflake\Facade\Snowflake;

class Invoice extends Model
{
    protected string $table = 'invoices';

    protected ?string $primaryKey = 'id';

    protected bool $incrementing = false;

    protected array $casts = [
        'id' => AsString::class,
        'booking_id' => AsString::class,
    ];

    protected array $appends = [
        'link_pdf',
    ];

    public function newUniqueId(): string
    {
        return Snowflake::id();
    }

    //    #[Accessor('status')]
    //    public function getStatusLabelAttribute($status): string
    //    {
    //        return InvoiceStatusEnum::tryFrom((int)$status)?->getLabels() ?? '';
    //    }

    //    #[Accessor('inv_type')]
    //    public function getTypeLabelAttribute($type): string
    //    {
    //        return InvoiceTypeEnum::tryFrom((int)$type)?->getLabels() ?? '';
    //    }

    #[Accessor('link_pdf')]
    public function getLinkPdf(): string
    {
        return Filesystem::publicUrl("/e-ticket/eticket-{$this->id}.pdf");
    }
}