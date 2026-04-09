<?php

namespace Vietiso\Core\ResourceDTO;

use Vietiso\Core\BaseDTO\BaseDTO;
use Vietiso\Core\Collection\Collection;
use Vietiso\Core\Database\Model\Model;
use Vietiso\Core\Http\Response;
use Vietiso\Core\Support\Responsable;

class ResourceDTO extends BaseDTO implements Responsable
{
    protected ?string $wrap = 'data';

    public function fromModel(Model $model): static
    {
        return $this;
    }

    public function collection(Collection $collection): static
    {
        return $this;
    }

    public function with(): array
    {
        return [];
    }

    public function toResponse(): Response
    {
        $response = [];
        $response['data'] = $this->toArray();
        $appends = $this->with();
        foreach ($appends as $key => $value) {
            $response[$key] = $value;
        }
        return Response::json($response);
    }
}