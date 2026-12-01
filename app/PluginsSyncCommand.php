<?php

declare(strict_types=1);

namespace App;

use Tempest\Console\Console;
use Tempest\Console\ConsoleCommand;
use Tempest\Console\ExitCode;
use Tempest\Console\Schedule;
use Tempest\Console\Scheduler\Every;
use Throwable;

/**
 * Refreshes the cached plugin directory (storage/cache/plugins.json) from the
 * remote registry feed.
 */
final readonly class PluginsSyncCommand
{
    public function __construct(
        private Console $console,
        private Plugins $plugins,
    ) {}

    #[Schedule(Every::DAY)]
    #[ConsoleCommand(name: 'plugins:sync', description: 'Refreshes the cached plugin directory from the registry')]
    public function __invoke(): ExitCode
    {
        try {
            $count = $this->plugins->sync();
        } catch (Throwable $e) {
            $this->console->error("Plugin sync failed: {$e->getMessage()}");

            return ExitCode::ERROR;
        }

        $this->console->success("Synced {$count} plugin(s) from {$this->plugins->remoteUrl()}");

        return ExitCode::SUCCESS;
    }
}
