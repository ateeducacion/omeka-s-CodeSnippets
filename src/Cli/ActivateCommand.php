<?php

declare(strict_types=1);

namespace CodeSnippets\Cli;

use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\OutputFormat;

final class ActivateCommand extends AbstractSnippetCommand
{
    public function configure(Definition $definition): void
    {
        self::idArgument($definition
            ->name('code-snippet:activate')
            ->description('Activate a snippet after checking its PHP syntax'))
            ->outputFormats(OutputFormat::Json);
    }

    public function execute(Input $input, Context $context): int
    {
        return $this->changeState($input, $context, true);
    }
}
