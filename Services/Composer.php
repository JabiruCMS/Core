<?php

namespace Modules\Core\Services;

use Symfony\Component\Process\Process;

class Composer extends \Illuminate\Support\Composer
{
    protected $outputHandler = null;
    private $output;

    /**
     * Enable real time output of all commands.
     *
     * @param $command
     * @return void
     */
    public function enableOutput($command)
    {
        $this->output = function ($type, $buffer) use ($command) {
            if (Process::ERR === $type) {
                $command->info(trim('[ERR] > ' . $buffer));
            } else {
                $command->info(trim('> ' . $buffer));
            }
        };
    }

    /**
     * Disable real time output of all commands.
     *
     * @return void
     */
    public function disableOutput()
    {
        $this->output = null;
    }

    /**
     * Update all composer packages, or the given one.
     *
     * @param  string|null $package
     * @return void
     */
    public function update($package = null)
    {
        $this->runComposer(array_filter(['update', $package]));
    }

    /**
     * Require a new composer package.
     *
     * @param  string $package
     * @return void
     */
    public function install($package)
    {
        $this->runComposer(array_filter(['require', $package]));
    }

    /**
     * @return void
     */
    public function dumpAutoload()
    {
        $this->runComposer(['dump-autoload', '-o']);
    }

    public function remove($package)
    {
        $this->runComposer(array_filter(['remove', $package]));
    }

    /**
     * Since Laravel 10, getProcess() takes the command as an array and findComposer() returns one.
     */
    private function runComposer(array $arguments): void
    {
        $this->getProcess([...$this->findComposer(), ...$arguments])->run($this->output);
    }
}
