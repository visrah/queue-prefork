<?php

namespace Tevkert\QueuePrefork\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The stub reads PHP's own table of inherited dispositions through FFI. A PHP started with signals
 * ignored (nohup, a background job) must get the answer a forked child that signals itself gives.
 */
class InheritedSignalsTest extends TestCase
{
    private const SCRIPT = <<<'PHP'
        require $argv[1];
        use Tevkert\QueuePrefork\Server\Signals;
        use Tevkert\QueuePrefork\Support\Native;
        pcntl_signal(SIGUSR1, static fn () => null); // a PHP handler: not ignored, whatever was inherited
        echo json_encode([
            'table' => Signals::ignored(table: true),
            'probe' => Signals::ignored(),
            'known' => Native::inheritedDisposition(SIGHUP) !== null,
        ]);
        PHP;

    public static function inherited(): array
    {
        return [
            'nothing ignored' => ['', []],
            'nohup' => ['HUP', [SIGHUP]],
            'a background job' => ['INT', [SIGINT]],
            'several' => ['HUP USR2 TERM', [SIGHUP, SIGUSR2, SIGTERM]],
            'under a PHP handler' => ['USR1 TERM', [SIGTERM]],
        ];
    }

    /** @param  list<int>  $expected */
    #[DataProvider('inherited')]
    public function test_the_table_and_the_forked_probe_agree(string $trap, array $expected): void
    {
        if (! extension_loaded('ffi')) {
            $this->markTestSkipped('FFI is not loaded');
        }

        $result = $this->run_($trap);

        $this->assertTrue($result['known'], 'this PHP build exposes zend_sigaction()');
        $this->assertSame($expected, $result['table']);
        $this->assertSame($expected, $result['probe']);
    }

    public function test_without_ffi_the_forked_probe_answers(): void
    {
        $result = $this->run_('HUP', ['-d', 'ffi.enable=0']);

        $this->assertFalse($result['known']);
        $this->assertSame([SIGHUP], $result['table']);
    }

    /**
     * @param  list<string>  $php
     * @return array{table: list<int>, probe: list<int>, known: bool}
     */
    private function run_(string $trap, array $php = []): array
    {
        $command = ($trap === '' ? '' : "trap '' {$trap}; ").'exec '.implode(' ', array_map('escapeshellarg', [
            PHP_BINARY, ...$php, '-r', self::SCRIPT, '--', dirname(__DIR__, 2).'/vendor/autoload.php',
        ]));
        $output = (string) shell_exec('/bin/sh -c '.escapeshellarg($command));
        $result = json_decode($output, true);
        $this->assertIsArray($result, $output);

        return $result;
    }
}
