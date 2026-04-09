<?php

namespace Vietiso\Core\Filesystem;

use Vietiso\Core\Support\Manager;

class FilesystemManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return config('filesystems.default', 'local');
    }

    public function createLocalDriver(): FilesystemInterface
    {
        return new LocalFilesystem(config('filesystems.disks.local'));
    }

    public function createS3Driver(): ?FilesystemInterface
    {
        return null;
    }
}