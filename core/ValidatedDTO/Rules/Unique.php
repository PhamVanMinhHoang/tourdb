<?php

namespace Vietiso\Core\ValidatedDTO\Rules;

use Attribute;
use Vietiso\Core\App;
use Vietiso\Core\Database\DB;
use Vietiso\Core\ValidatedDTO\Rule;
use Vietiso\Core\ValidatedDTO\Property;

#[Attribute(Attribute::TARGET_PROPERTY)]
class Unique extends Rule
{
    public function __construct(
        protected string $tableOrModel,
        protected ?string $field = null,
        protected ?string $where = null,
        protected ?string $connection = null,
        protected string $message = 'The :attribute has already been taken.'
    ) {}

    public function check(mixed &$value, array &$values, Property $property): bool
    {
        if (is_null($this->field)) {
            $this->field = $property->name;
        }

        if (class_exists($this->tableOrModel)) {
            $model = $this->tableOrModel;
            $query = new $model();
        } else {
            $query = DB::connection($this->connection)
                ->query()
                ->from($this->tableOrModel);
        }

        $query = $query->where($this->field, $value);

        if ($this->where) {
            $schema = $this->getSchema();
            $where = $this->where;
            $schema::{$where}($query, $value, $values, $property);
        }

        return $query->doesntExist();
    }
}
