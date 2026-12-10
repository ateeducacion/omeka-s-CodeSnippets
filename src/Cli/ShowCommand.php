<?php

declare(strict_types=1);

namespace CodeSnippets\Cli;

use CodeSnippets\Exception\SnippetNotFoundException;
use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\OutputFormat;

final class ShowCommand extends AbstractSnippetCommand
{
    private const FIELDS = ['id', 'name', 'description', 'code', 'priority', 'run_scope', 'active', 'created',
        'modified', 'last_error_type', 'last_error_message', 'last_error_line', 'last_error_at'];

    public function configure(Definition $definition): void
    {
        self::idArgument($definition
            ->name('code-snippet:show')
            ->description('Show one code snippet, including its code'))
            ->outputFormats(OutputFormat::Table, OutputFormat::Json);
    }

    public function execute(Input $input, Context $context): int
    {
        $id = self::parseId($input->value('id'));
        try {
            $snippet = $this->snippets($context)->find($id);
        } catch (SnippetNotFoundException $e) {
            return $this->missing($e, $input, $context);
        }

        $output = $context->output();
        if ($output->format(OutputFormat::Table) === OutputFormat::Json) {
            $output->formatted($snippet);
            return 0;
        }
        $rows = [];
        foreach (self::FIELDS as $field) {
            $rows[] = ['Property' => $field, 'Value' => $snippet[$field] ?? ''];
        }
        $output->formatted($rows, OutputFormat::Table);
        return 0;
    }
}
