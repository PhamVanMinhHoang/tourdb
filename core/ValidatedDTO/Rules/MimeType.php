<?php

namespace Vietiso\Core\ValidatedDTO\Rules;

use Attribute;
use Vietiso\Core\ValidatedDTO\MimeTypeGuesser;
use Vietiso\Core\ValidatedDTO\Property;
use Vietiso\Core\ValidatedDTO\Rule;
use Vietiso\Core\ValidatedDTO\Traits\FileTrait;

#[Attribute(Attribute::TARGET_PROPERTY)]
class MimeType extends Rule
{
    use FileTrait;

    public function __construct(
        protected array $allowMimeTypes = [],
        protected string $message = 'The :attribute must be image'
    ) {}

    public function check(mixed &$value, array &$values, Property $property): bool
    {
        if (is_string($value)) {
            return in_array(mime_content_type($value), static::$allowMimeTypes);
        }

        if ($this->isUploadedFile($value)) {
            return in_array($value['type'], static::$allowMimeTypes);
        }

        return false;
    }
}