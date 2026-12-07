<?php

declare(strict_types=1);

namespace CodeSnippets\Cli;

use CodeSnippets\Exception\SnippetNotFoundException;
use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;

final class ExportCommand extends AbstractSnippetCommand
{
    public function configure(Definition $definition): void
    {
        $definition
            ->name('code-snippet:export')
            ->description('Export all snippets, or one, in the CodeSnippets import format')
            ->argument('[id]', 'Numeric ID of the snippet to export; all snippets when left out')
            ->option('-o --output <file>', 'Write the export to this file instead of standard output')
            ->option('--ignore-not-found', 'Exit with 0 when the snippet does not exist')
            ->usage('code-snippet:export > snippets.json')
            ->usage('code-snippet:export 42 --output snippet.json');
    }

    public function execute(Input $input, Context $context): int
    {
        $id = $input->value('id');
        try {
            $json = $this->importExport($context)->exportJson($id === null ? null : self::parseId($id));
        } catch (SnippetNotFoundException $e) {
            return $this->missing($e, $input, $context);
        }

        $file = $input->value('output');
        if ($file === null) {
            $context->output()->raw($json . PHP_EOL);
            return 0;
        }
        if (@file_put_contents($file, $json . PHP_EOL) === false) {
            throw new \RuntimeException("Failed to write snippet export to file '{$file}'.");
        }
        $context->reporter()->success("Snippet export written to '{$file}'.");
        return 0;
    }
}
