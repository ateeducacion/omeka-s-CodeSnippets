<?php

declare(strict_types=1);

namespace CodeSnippets\Cli;

use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\OutputFormat;

class ImportCommand extends AbstractSnippetCommand
{
    public function configure(Definition $definition): void
    {
        $definition
            ->name('code-snippet:import')
            ->description('Import snippets from a CodeSnippets export file; nothing is created if one fails')
            ->argument('<source>', 'Export file to read, or - for standard input')
            ->usage('code-snippet:import snippets.json')
            ->usage('curl -sL https://example.org/snippets.json | omeka-s-cli code-snippet:import -')
            ->outputFormats(OutputFormat::Json);
    }

    public function execute(Input $input, Context $context): int
    {
        $source = $input->value('source');
        $json = $source === '-' ? $this->readStdin() : @file_get_contents($source);
        if ($json === false) {
            throw new \RuntimeException("Cannot read '{$source}'.");
        }

        $created = $this->importExport($context)->importJson($json);

        if ($context->output()->format(OutputFormat::Table) === OutputFormat::Json) {
            $context->output()->formatted($created);
        }
        $count = count($created);
        $context->reporter()->success($count . ($count === 1 ? ' snippet' : ' snippets') . ' imported.');
        return 0;
    }

    /** @return string|false */
    protected function readStdin()
    {
        return stream_get_contents(STDIN);
    }
}
