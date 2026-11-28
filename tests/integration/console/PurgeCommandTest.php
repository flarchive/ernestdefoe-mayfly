<?php

declare(strict_types=1);

namespace ErnestDefoe\Mayfly\Tests\integration\console;

use Flarum\Testing\integration\ConsoleTestCase;
use PHPUnit\Framework\Attributes\Test;

class PurgeCommandTest extends ConsoleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-messages', 'ernestdefoe-mayfly');
    }

    #[Test]
    public function the_command_runs(): void
    {
        $this->assertStringContainsString('0 expired messages deleted.', $this->runCommand(['command' => 'mayfly:purge']));
    }
}
