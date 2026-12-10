<?php

declare(strict_types=1);

namespace CodeSnippetsTest\Cli;

use CodeSnippets\Cli\ActivateCommand;
use CodeSnippets\Cli\DeactivateCommand;
use CodeSnippets\Cli\DeleteCommand;
use CodeSnippets\Exception\InvalidSyntaxException;
use CodeSnippets\Exception\SnippetNotFoundException;
use CodeSnippetsTest\Support\CliHarness;
use OSC\Extension\OutputFormat;
use PHPUnit\Framework\TestCase;

/**
 * The OSC\Extension interfaces use an enum (PHP 8.1); omeka-s-cli itself requires PHP 8.1.
 *
 * @requires PHP 8.1
 */
class StateCommandTest extends TestCase
{
    /** @var CliHarness */
    private $cli;

    protected function setUp(): void
    {
        $this->cli = new CliHarness();
    }

    private function addSnippet(string $code = 'echo 1;', bool $active = false): int
    {
        return $this->cli->repository()->create(['name' => 'Footer', 'code' => $code, 'active' => $active])['id'];
    }

    public function testActivate(): void
    {
        $id = $this->addSnippet();
        $this->assertSame(0, $this->cli->run(new ActivateCommand(), ['id' => (string) $id]));
        $this->assertTrue($this->cli->repository()->find($id)['active']);
        $this->assertSame([['success', "Snippet #{$id} ('Footer') activated."]], $this->cli->messages);
        $this->assertSame('', $this->cli->stdout);
    }

    public function testActivateInvalidPhpRefused(): void
    {
        $id = $this->addSnippet('echo ;;(');
        try {
            $this->cli->run(new ActivateCommand(), ['id' => (string) $id]);
            $this->fail('Expected InvalidSyntaxException');
        } catch (InvalidSyntaxException $e) {
            $this->assertFalse($this->cli->repository()->find($id)['active']);
        }
    }

    public function testActivateUnknownThrows(): void
    {
        $this->expectException(SnippetNotFoundException::class);
        $this->cli->run(new ActivateCommand(), ['id' => '3']);
    }

    public function testDeactivateJsonPrintsRow(): void
    {
        $id = $this->addSnippet('echo 1;', true);
        $this->assertSame(0, $this->cli->run(new DeactivateCommand(), ['id' => (string) $id], OutputFormat::Json));
        $this->assertFalse(json_decode($this->cli->stdout, true)['active']);
        $this->assertSame([['success', "Snippet #{$id} ('Footer') deactivated."]], $this->cli->messages);
    }

    public function testDeactivateUnknownIgnored(): void
    {
        $this->assertSame(0, $this->cli->run(new DeactivateCommand(), ['id' => '3', 'ignoreNotFound' => true]));
        $this->assertSame([['warning', 'Snippet #3 was not found. Nothing to do.']], $this->cli->messages);
    }

    public function testDeleteRemoves(): void
    {
        $id = $this->addSnippet();
        $this->assertSame(0, $this->cli->run(new DeleteCommand(), ['id' => (string) $id]));
        $this->assertNull($this->cli->repository()->find($id));
        $this->assertSame([['success', "Snippet #{$id} deleted."]], $this->cli->messages);
    }

    public function testDeleteUnknownIgnored(): void
    {
        $this->assertSame(0, $this->cli->run(new DeleteCommand(), ['id' => '3', 'ignoreNotFound' => true]));
        $this->assertSame([['warning', 'Snippet #3 was not found. Nothing to do.']], $this->cli->messages);
    }

    public function testDeleteRejectsInvalidId(): void
    {
        $this->addSnippet();
        $this->expectException(\InvalidArgumentException::class);
        $this->cli->run(new DeleteCommand(), ['id' => '01']);
    }
}
