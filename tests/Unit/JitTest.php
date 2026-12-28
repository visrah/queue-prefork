<?php

namespace Tevkert\QueuePrefork\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tevkert\QueuePrefork\Support\TemplateKey;

class JitTest extends TestCase
{
    public function test_the_jit_is_off_by_default(): void
    {
        $ini = TemplateKey::forcedIni(TemplateKey::SETTINGS);

        $this->assertContains('opcache.jit=disable', $ini);
        $this->assertContains('opcache.jit_buffer_size=0M', $ini);
    }

    public function test_a_buffer_size_turns_the_tracing_jit_on(): void
    {
        $ini = TemplateKey::forcedIni(['QUEUE_PREFORK_JIT_MB' => '64'] + TemplateKey::SETTINGS);

        $this->assertContains('opcache.jit=tracing', $ini);
        $this->assertContains('opcache.jit_buffer_size=64M', $ini);
    }
}
