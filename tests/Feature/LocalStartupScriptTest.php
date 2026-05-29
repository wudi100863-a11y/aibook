<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalStartupScriptTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_start_script_uses_restartable_queue_worker_loop(): void
    {
        $startScript = file_get_contents(base_path('scripts/start-local.ps1'));
        $loopScript = file_get_contents(base_path('scripts/queue-worker-loop.ps1'));

        $this->assertStringContainsString('scripts/queue-worker-loop.ps1', $startScript);
        $this->assertStringNotContainsString('queue:work --queue=default --sleep=1 --tries=1 --timeout=240', $startScript);
        $this->assertStringContainsString('--stop-when-empty', $loopScript);
        $this->assertStringContainsString('--timeout=0', $loopScript);
        $this->assertStringContainsString('while ($true)', $loopScript);
    }
}
