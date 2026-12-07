<?php

declare(strict_types=1);

namespace CodeSnippets\Cli;

use CodeSnippets\Exception\SnippetNotFoundException;
use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;

final class DeleteCommand extends AbstractSnippetCommand
{
    public function configure(Definition $definition): void
    {
        self::idArgument($definition
            ->name('code-snippet:delete')
            ->description('Delete a snippet, without asking for confirmation'));
    }

    public function execute(Input $input, Context $context): int
    {
        $id = self::parseId($input->value('id'));
        try {
            $this->snippets($context)->delete($id);
        } catch (SnippetNotFoundException $e) {
            return $this->missing($e, $input, $context);
        }
        $context->reporter()->success("Snippet #{$id} deleted.");
        return 0;
    }
}
