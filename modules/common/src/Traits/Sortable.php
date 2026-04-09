<?php

namespace Vietiso\Modules\Common\Traits;

use Vietiso\Core\Database\Attributes\Event;
use Vietiso\Core\Database\DB;
use Vietiso\Core\Database\Model\Model;

trait Sortable
{
    #[Event('creating')]
    public static function updateOrderNo(Model $model)
    {
        $model->order_no = static::max('order_no') + 1;
    }

    /**
     * Cập nhật thứ tự sắp xếp của các bản ghi theo danh sách ID
     */
    public static function sortByIds(array $ids, string $column = 'order_no'): bool
    {
        return DB::query()->transaction(function () use ($ids, $column) {
            $model = new static();
            $listOrderNo = static::whereIn($model->getKeyName(), $ids)
                ->orderBy($column, 'desc')
                ->pluck($column);

            $combined = collect($ids)->combine($listOrderNo);
            foreach ($combined as $id => $ordeNo) {
                static::where($model->getKeyName(), $id)->update([
                    $column => $ordeNo
                ]);
            }
            return true;
        });
    }
}