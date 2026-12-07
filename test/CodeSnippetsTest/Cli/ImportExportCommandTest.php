<?php

declare(strict_types=1);

namespace CodeSnippetsTest\Cli;

use CodeSnippets\Cli\ExportCommand;
use CodeSnippets\Cli\ImportCommand;
use CodeSnippets\Exception\InvalidImportException;
use CodeSnippetsTest\Support\CliHarness;
use OSC\Extension\OutputFormat;
use PHPUnit\Framework\TestCase;

/**
 * The OSC\Extension interfaces use an enum (PHP 8.1); omeka-s-cli itself requires PHP 8.1.
 *
 * @requires PHP 8.1
 */
class ImportExportCommandTest extends TestCase
{
    private const DOCUMENT = '{"format": "omeka-s-code-snippets", "version": 1, "snippets": [{"name": "Footer notice",'
        . ' "description": "Adds a notice", "code": "echo 1;", "active": false}]}';

    /** @var CliHarness */
    private $cli;

    /** @var string[] */
    private $files = [];

    protected function setUp(): void
    {
        $this->cli = new CliHarness();
    }

    protected function tearDown(): void
    {
        array_map('unlink', array_filter($this->files, 'is_file'));
    }

    private function tempFile(string $contents = ''): string
    {
        $file = tempnam(sys_get_temp_dir(), 'snippets');
        file_put_contents($file, $contents);
        return $this->files[] = $file;
    }

    public function testImportFromFileCreatesSnippets(): void
    {
        $this->assertSame(0, $this->cli->run(new ImportCommand(), ['source' => $this->tempFile(self::DOCUMENT)]));
        $this->assertSame('Footer notice', $this->cli->repository()->findAll()[0]['name']);
        $this->assertSame([['success', '1 snippet imported.']], $this->cli->messages);
        $this->assertSame('', $this->cli->stdout);
    }

    public function testImportJsonPrintsCreatedRows(): void
    {
        $this->cli->run(new ImportCommand(), ['source' => $this->tempFile(self::DOCUMENT)], OutputFormat::Json);
        $this->assertSame('Footer notice', json_decode($this->cli->stdout, true)[0]['name']);
    }

    public function testImportFromStdin(): void
    {
        $command = new class extends ImportCommand {
            protected function readStdin(): string
            {
                return '{"format": "omeka-s-code-snippets", "version": 1, "snippets": [{"name": "A", "code": ""},'
                    . ' {"name": "B", "code": ""}]}';
            }
        };
        $this->assertSame(0, $this->cli->run($command, ['source' => '-']));
        $this->assertCount(2, $this->cli->repository()->findAll());
        $this->assertSame([['success', '2 snippets imported.']], $this->cli->messages);
    }

    public function testImportInvalidJsonCreatesNothing(): void
    {
        try {
            $this->cli->run(new ImportCommand(), ['source' => $this->tempFile('{not json')]);
            $this->fail('Expected InvalidImportException');
        } catch (InvalidImportException $e) {
            $this->assertSame([], $this->cli->repository()->findAll());
        }
    }

    public function testImportMissingFileThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Cannot read '/nonexistent/snippets.json'.");
        $this->cli->run(new ImportCommand(), ['source' => '/nonexistent/snippets.json']);
    }

    public function testExportAllToStdoutRoundTrips(): void
    {
        $this->cli->run(new ImportCommand(), ['source' => $this->tempFile(self::DOCUMENT)]);
        $this->assertSame(0, $this->cli->run(new ExportCommand()));
        $document = json_decode($this->cli->stdout, true);
        $this->assertSame('omeka-s-code-snippets', $document['format']);
        $this->assertSame('Footer notice', $document['snippets'][0]['name']);
        $this->assertSame([], $this->cli->messages);

        $target = new CliHarness();
        $target->run(new ImportCommand(), ['source' => $this->tempFile($this->cli->stdout)]);
        $this->assertSame('Footer notice', $target->repository()->findAll()[0]['name']);
    }

    public function testExportOneToFile(): void
    {
        $this->cli->run(new ImportCommand(), ['source' => $this->tempFile(self::DOCUMENT)]);
        $this->cli->repository()->create(['name' => 'Other', 'code' => '']);
        $file = $this->tempFile();
        $this->assertSame(0, $this->cli->run(new ExportCommand(), ['id' => '1', 'output' => $file]));
        $this->assertSame('', $this->cli->stdout);
        $this->assertSame([['success', "Snippet export written to '{$file}'."]], $this->cli->messages);
        $snippets = json_decode(file_get_contents($file), true)['snippets'];
        $this->assertSame(['Footer notice'], array_column($snippets, 'name'));
    }

    public function testExportUnwritablePathThrowsAndPrintsNothing(): void
    {
        $file = sys_get_temp_dir() . '/nonexistent-dir-' . uniqid() . '/out.json';
        try {
            $this->cli->run(new ExportCommand(), ['output' => $file]);
            $this->fail('Expected RuntimeException');
        } catch (\RuntimeException $e) {
            $this->assertSame("Failed to write snippet export to file '{$file}'.", $e->getMessage());
            $this->assertSame('', $this->cli->stdout);
        }
    }

    public function testExportUnknownIdIgnored(): void
    {
        $this->assertSame(0, $this->cli->run(new ExportCommand(), ['id' => '5', 'ignoreNotFound' => true]));
        $this->assertSame('', $this->cli->stdout);
        $this->assertSame([['warning', 'Snippet #5 was not found. Nothing to do.']], $this->cli->messages);
    }

    public function testExportRejectsInvalidId(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->cli->run(new ExportCommand(), ['id' => '0']);
    }
}
