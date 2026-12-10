<?php

declare(strict_types=1);

namespace CodeSnippets\Cli;

use CodeSnippets\Exception\SnippetNotFoundException;
use CodeSnippets\Service\SnippetImportExport;
use CodeSnippets\Service\SnippetService;
use OSC\Extension\Command;
use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\OutputFormat;

/**
 * Shared helpers of the code-snippet:* commands of omeka-s-cli.
 *
 * The classes in this namespace are loaded only by omeka-s-cli, which provides the OSC\Extension
 * interfaces (omeka-s-contrib/omeka-s-cli-extension); the module never loads them in the web interface.
 */
abstract class AbstractSnippetCommand implements Command
{
    protected function snippets(Context $context): SnippetService
    {
        return $context->omeka()->getServiceManager()->get(SnippetService::class);
    }

    protected function importExport(Context $context): SnippetImportExport
    {
        return $context->omeka()->getServiceManager()->get(SnippetImportExport::class);
    }

    /**
     * @throws \InvalidArgumentException When $id is not a positive integer written in plain digits.
     */
    protected static function parseId(string $id): int
    {
        $int = preg_match('/^[1-9]\d*$/', $id) ? filter_var($id, FILTER_VALIDATE_INT) : false;
        if ($int === false) {
            throw new \InvalidArgumentException("Snippet ID must be a positive integer, got: '{$id}'.");
        }
        return $int;
    }

    protected static function idArgument(Definition $definition): Definition
    {
        return $definition
            ->argument('<id>', 'Numeric snippet ID')
            ->option('--ignore-not-found', 'Exit with 0 when the snippet does not exist');
    }

    /**
     * End the command for a missing snippet: fail, or with --ignore-not-found warn and exit with 0.
     */
    protected function missing(SnippetNotFoundException $notFound, Input $input, Context $context): int
    {
        if (!$input->value('ignoreNotFound')) {
            throw $notFound;
        }
        $context->reporter()->warning(rtrim($notFound->getMessage(), '.') . '. Nothing to do.');
        return 0;
    }

    /**
     * Activate or deactivate the snippet given as <id>; with -j print the updated snippet.
     */
    protected function changeState(Input $input, Context $context, bool $active): int
    {
        $id = self::parseId($input->value('id'));
        try {
            $snippets = $this->snippets($context);
            $snippet = $active ? $snippets->activate($id) : $snippets->deactivate($id);
        } catch (SnippetNotFoundException $e) {
            return $this->missing($e, $input, $context);
        }

        if ($context->output()->format(OutputFormat::Table) === OutputFormat::Json) {
            $context->output()->formatted($snippet);
        }
        $context->reporter()->success(sprintf(
            "Snippet #%d ('%s') %s.",
            $snippet['id'],
            $snippet['name'],
            $active ? 'activated' : 'deactivated'
        ));
        return 0;
    }
}
