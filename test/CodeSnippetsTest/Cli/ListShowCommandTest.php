<?php

declare(strict_types=1);

namespace CodeSnippetsTest\Cli;

use CodeSnippets\Cli\ListCommand;
use CodeSnippets\Cli\ShowCommand;
use CodeSnippets\Exception\SnippetNotFoundException;
use CodeSnippetsTest\Support\CliHarness;
use OSC\Extension\OutputFormat;
use PHPUnit\Framework\TestCase;

/**
 * The OSC\Extension interfaces use an enum (PHP 8.1); omeka-s-cli itself requires PHP 8.1.
 *
 * @requires PHP 8.1
 */
class ListShowCommandTest extends TestCase
{
    /** @var CliHarness */
    private $cli;

    protected function setUp(): void
    {
        $this->cli = new CliHarness();
    }

    private function addSnippet(): int
    {
        return $this->cli->repository()->create(['name' => 'Footer', 'description' => 'Notice',
            'code' => 'echo 1;'])['id'];
    }

    public function testListEmptyPrintsEmptyJsonAndWarns(): void
    {
        $this->assertSame(0, $this->cli->run(new ListCommand(), [], OutputFormat::Json));
        $this->assertSame([], json_decode($this->cli->stdout, true));
        $this->assertSame([['warning', 'No snippets found.']], $this->cli->messages);
    }

    public function testListTableColumns(): void
    {
        $this->addSnippet();
        $this->assertSame(0, $this->cli->run(new ListCommand()));
        $rows = json_decode($this->cli->stdout, true);
        $this->assertCount(1, $rows);
        $this->assertSame(['id', 'name', 'active', 'priority', 'run_scope', 'description'], array_keys($rows[0]));
        $this->assertSame('Footer', $rows[0]['name']);
    }

    public function testListJsonGivesFullRows(): void
    {
        $this->addSnippet();
        $this->cli->run(new ListCommand(), [], OutputFormat::Json);
        $this->assertSame('echo 1;', json_decode($this->cli->stdout, true)[0]['code']);
    }

    public function testShowTable(): void
    {
        $id = $this->addSnippet();
        $this->assertSame(0, $this->cli->run(new ShowCommand(), ['id' => (string) $id]));
        $rows = array_column(json_decode($this->cli->stdout, true), 'Value', 'Property');
        $this->assertSame('echo 1;', $rows['code']);
        $this->assertSame($id, $rows['id']);
    }

    public function testShowJson(): void
    {
        $id = $this->addSnippet();
        $this->cli->run(new ShowCommand(), ['id' => (string) $id], OutputFormat::Json);
        $this->assertSame('Footer', json_decode($this->cli->stdout, true)['name']);
    }

    public function testShowUnknownIdThrows(): void
    {
        $this->expectException(SnippetNotFoundException::class);
        $this->cli->run(new ShowCommand(), ['id' => '9']);
    }

    public function testShowUnknownIdIgnored(): void
    {
        $this->assertSame(0, $this->cli->run(new ShowCommand(), ['id' => '9', 'ignoreNotFound' => true]));
        $this->assertSame('', $this->cli->stdout);
        $this->assertSame([['warning', 'Snippet #9 was not found. Nothing to do.']], $this->cli->messages);
    }

    /** @dataProvider invalidIds */
    public function testShowRejectsInvalidId(string $id): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Snippet ID must be a positive integer');
        $this->cli->run(new ShowCommand(), ['id' => $id]);
    }

    public static function invalidIds(): array
    {
        return array_map(fn ($id) => [$id], ['0', '-1', '+1', '1.5', '1e2', 'abc', '', ' 1', '99999999999999999999']);
    }

    public function testDefinitions(): void
    {
        $this->cli->run(new ListCommand());
        $this->assertSame('code-snippet:list', $this->cli->definition['name']);
        $this->assertSame(
            [OutputFormat::Table, OutputFormat::Json, OutputFormat::Csv],
            $this->cli->definition['formats']
        );

        $this->cli->run(new ShowCommand(), ['id' => '1', 'ignoreNotFound' => true]);
        $this->assertSame('code-snippet:show', $this->cli->definition['name']);
        $this->assertSame(['id'], array_keys($this->cli->definition['arguments']));
        $this->assertSame(['ignoreNotFound'], array_keys($this->cli->definition['options']));
        $this->assertSame([OutputFormat::Table, OutputFormat::Json], $this->cli->definition['formats']);
    }
}
