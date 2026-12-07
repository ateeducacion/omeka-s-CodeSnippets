<?php

declare(strict_types=1);

namespace CodeSnippets\Cli;

use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\OutputFormat;

final class ListCommand extends AbstractSnippetCommand
{
    public function configure(Definition $definition): void
    {
        $definition
            ->name('code-snippet:list')
            ->description('List the code snippets')
            ->outputFormats(OutputFormat::Table, OutputFormat::Json, OutputFormat::Csv);
    }

    public function execute(Input $input, Context $context): int
    {
        $snippets = $this->snippets($context)->findAll();
        if (!$snippets) {
            $context->reporter()->warning('No snippets found.');
        }

        $output = $context->output();
        if ($output->format(OutputFormat::Table) !== OutputFormat::Json) {
            $snippets = array_map(static function (array $snippet): array {
                return [
                    'id' => $snippet['id'],
                    'name' => $snippet['name'],
                    'active' => $snippet['active'],
                    'priority' => $snippet['priority'],
                    'run_scope' => $snippet['run_scope'],
                    'description' => $snippet['description'] ?? '',
                ];
            }, $snippets);
        }
        $output->formatted($snippets, OutputFormat::Table);
        return 0;
    }
}
