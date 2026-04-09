<?php

namespace Vietiso\Core\Console\Commands;

use Vietiso\Core\Console\BaseCommand;

class MakeModuleCommand extends BaseCommand
{
    protected string $signature = 'make:module {--module :
        Theo dõi sự thay đổi của file và reload lại application}';

    protected string $description = 'Lệnh tạo module';

    public function handle(): void
    {
        
    }
}