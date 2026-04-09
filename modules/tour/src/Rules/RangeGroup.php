<?php

namespace Vietiso\Modules\Tour\Rules;

use Attribute;
use Vietiso\Core\ValidatedDTO\Property;
use Vietiso\Core\ValidatedDTO\Rule;
use Vietiso\Modules\Tour\Models\TourGroup;

#[Attribute(Attribute::TARGET_PROPERTY)]
class RangeGroup extends Rule
{
    protected string $message = 'Range group is invalid.';

    public function check(mixed &$value, array &$values, Property $property): bool
    {
        $tourId = $values['tour_id'];
        if ($values['from'] > $values['to']) {
            $this->message = 'Giá trị từ phải nhỏ hơn giá trị đến.';
            return false;
        }

        $group = TourGroup::whereRaw('
            (
                (`from` <= ? and `to` >= ?) 
	            or (`from` <= ? and `to` >= ?) 
	            or (`from` >= ? and `to` <= ?)
            )', [
                $values['from'],
                $values['from'],
                $values['to'],
                $values['to'],
                $values['from'],
                $values['to']
            ])
            ->where('tour_id', $tourId)
            ->where('group_type', $values['group_type'])
            ->whereNull('deleted_at')
            ->first();

        if (!empty($group)) {
            $this->message = "Lỗi: Khoảng {$values['from']}–{$values['to']} xung đột với nhóm {$group->from}–{$group->to} đã tồn tại.";
            return false;
        }

        return true;
    }
}