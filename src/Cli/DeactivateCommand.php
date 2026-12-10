<?php

declare(strict_types=1);

namespace CodeSnippets\Cli;

use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\OutputFormat;

final class DeactivateCommand extends AbstractSnippetCommand
{
    public function configure(Definition $definition): void
    {
        self::idArgument($definition
            ->name('code-snippet:deactivate')
            ->description('Deactivate a snippet'))
            ->outputFormats(OutputFormat::Json);
    }

    public function execute(Input $input, Context $context): int
    {
        return $this->changeState($input, $context, false);
    }
}
