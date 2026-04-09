<?php

namespace Vietiso\Modules\Common\Services;

use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Date\Date;
use Vietiso\Core\Support\Str;

class BaseService implements BaseServiceInterface
{
    protected string $model;

    public function model(): Model
    {
        return new $this->model;
    }

    public function find(int $id): Model
    {
        return $this->model()->find($id);
    }

    public function delete(string $id): bool
    {
        $model = $this->model();
        return (bool) $model->where($model->getKeyName(), $id)
            ->update([
                'deleted_at' => Date::now()
            ]);
    }

    public function insert(iterable $fields): bool
    {
        return (bool) $this->model()->create($fields);
    }

    public function update(string $id, iterable $fields): bool
    {
        $model = $this->model();
        $record = $model->where($model->getKeyName(), $id)->first();
        return (bool) $record->update($fields);
    }

    /**
     * Tạo slug theo title và đảm bảo slug nó là unique.
     */
    public function createSlug(int $id, string $title): string
    {
        $model = $this->model();
        $baseSlug = Str::slug($title);
        $slug = $baseSlug;
        $records = $model
            ->where('slug', "$baseSlug%", 'like')
            ->where($model->getKeyName(), $id, '!=')
            ->get();
        
        if ($records->isNotEmpty()) {
            $i = 0;
            $slugs = $records->pluck('slug');
            while ($slugs->contains($slug)) {
                $slug = $baseSlug . '-' . $i;
                $i++;
            }
        }
        return $slug;
    }
}