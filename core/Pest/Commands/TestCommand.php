<?php

namespace Vietiso\Core\Pest\Commands;

use Symfony\Component\Console\Output\ConsoleOutput;
use Vietiso\Core\Module\ModuleManager;
use Vietiso\Core\Console\BaseCommand;
use Vietiso\Core\Container\Inject;
use Pest\TestSuite;
use Pest\Kernel;
use Pest\Panic;

class TestCommand extends BaseCommand
{
    #[Inject]
    protected ModuleManager $modules;

    protected string $signature = 'test {--M|module=: Run only the tests belonging to the given module}';

    protected string $description = 'Run the application test suite';

    public function handle(): void
    {
        $module = $this->modules->get($this->input->getOption('module'));
        if (!$module) {
            $this->output->writeln('Module not found');
            return;
        }

        $folderTest = join_paths($module->getPath(), 'tests');
        $arguments = ['pest', $folderTest];

        $testSuite = TestSuite::getInstance($this->app->root(), $folderTest);
        $isDecorated = $this->input->getParameterOption('--colors', 'always') !== 'never';
        $output = new ConsoleOutput(ConsoleOutput::VERBOSITY_NORMAL, $isDecorated);

        try {
            $kernel = Kernel::boot($testSuite, $this->input, $output);
            $kernel->handle($arguments, $arguments);
            $kernel->terminate();
        } catch (\Throwable|\Error $e) {
            Panic::with($e);
        }
    }
}