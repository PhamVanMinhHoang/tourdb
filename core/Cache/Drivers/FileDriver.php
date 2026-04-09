<?php

namespace Vietiso\Core\Cache\Drivers;

use Vietiso\Core\Cache\Exceptions\CacheException;
use Vietiso\Core\Cache\Marshallers\MarshallerInterface;

class FileDriver extends AbstractDriver
{
    public function __construct(
        protected string $folder,
        protected ?string $prefix = null,
        protected MarshallerInterface $marshaller
    )
    {
        if (!$this->ensureDirectoryExists()) {
            throw new CacheException(
                sprintf('Unable to create cache directory "%s". Please check permissions.', $folder)
            );
        }
    }

    protected function ensureDirectoryExists(): bool
    {
        if (!is_dir($this->folder)) {
            return mkdir($this->folder, 0777, true);
        }

        return true;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $file = $this->getFilePath($key);
        if (file_exists($file)) {
            $data = file_get_contents($file);
            return $this->marshaller->unmarshall($data);
        }
        return $default;
    }

    public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
    {
        $file = $this->getFilePath($key);
        $data = $this->marshaller->marshall($value);
        $data = "{$this->ttlToInt($ttl)}\n{$data}";
        return file_put_contents($file, $data, LOCK_EX) !== false;
    }

    protected function getFilePath(string $key): string
    {
        $parts = array_slice(str_split($hash = sha1($key), 2), 0, 3);
        return $this->folder.'/'.implode('/', $parts).'/'.$hash;
    }
}