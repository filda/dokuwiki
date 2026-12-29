<?php

namespace dokuwiki\Cli;

use splitbrain\phpcli\CLI;
use splitbrain\phpcli\Options;
use dokuwiki\Utf8\PhpString;

/**
 * Checkout and commit pages from the command line while maintaining the history
 */
class PageCommand extends CLI
{
    protected bool $force = false;
    protected string $username = '';

    /**
     * @param string $pageDir directory with the pages of the wiki
     * @param bool $autocatch
     */
    public function __construct(protected readonly string $pageDir, bool $autocatch = true)
    {
        parent::__construct($autocatch);
    }

    /** @inheritdoc */
    protected function setup(Options $options): void
    {
        /* global */
        $options->registerOption(
            'force',
            'force obtaining a lock for the page (generally bad idea)',
            'f'
        );
        $options->registerOption(
            'user',
            'work as this user. defaults to current CLI user',
            'u',
            'username'
        );
        $options->setHelp(
            'Utility to help command line Dokuwiki page editing, allow ' .
            'pages to be checked out for editing then committed after changes'
        );

        /* checkout command */
        $options->registerCommand(
            'checkout',
            'Checks out a file from the repository, using the wiki id and obtaining ' .
            'a lock for the page. ' . "\n" .
            'If a working_file is specified, this is where the page is copied to. ' .
            'Otherwise defaults to the same as the wiki page in the current ' .
            'working directory.'
        );
        $options->registerArgument(
            'wikipage',
            'The wiki page to checkout',
            true,
            'checkout'
        );
        $options->registerArgument(
            'workingfile',
            'How to name the local checkout',
            false,
            'checkout'
        );

        /* commit command */
        $options->registerCommand(
            'commit',
            'Checks in the working_file into the repository using the specified ' .
            'wiki id, archiving the previous version.'
        );
        $options->registerArgument(
            'workingfile',
            'The local file to commit',
            true,
            'commit'
        );
        $options->registerArgument(
            'wikipage',
            'The wiki page to create or update',
            true,
            'commit'
        );
        $options->registerOption(
            'message',
            'Summary describing the change (required)',
            'm',
            'summary',
            'commit'
        );
        $options->registerOption(
            'trivial',
            'minor change',
            't',
            false,
            'commit'
        );

        /* lock command */
        $options->registerCommand(
            'lock',
            'Obtains or updates a lock for a wiki page'
        );
        $options->registerArgument(
            'wikipage',
            'The wiki page to lock',
            true,
            'lock'
        );

        /* unlock command */
        $options->registerCommand(
            'unlock',
            'Removes a lock for a wiki page.'
        );
        $options->registerArgument(
            'wikipage',
            'The wiki page to unlock',
            true,
            'unlock'
        );

        /* gmeta command */
        $options->registerCommand(
            'getmeta',
            'Prints metadata value for a page to stdout.'
        );
        $options->registerArgument(
            'wikipage',
            'The wiki page to get the metadata for',
            true,
            'getmeta'
        );
        $options->registerArgument(
            'key',
            'The name of the metadata item to be retrieved.' . "\n" .
            'If empty, an array of all the metadata items is returned.' . "\n" .
            'For retrieving items that are stored in sub-arrays, separate the ' .
            'keys of the different levels by spaces, in quotes, eg "date modified".',
            false,
            'getmeta'
        );
    }

    /** @inheritdoc */
    protected function main(Options $options): void
    {
        $this->force = (bool)$options->getOpt('force');
        $user = $options->getOpt('user');
        $this->username = is_string($user) ? $user : $this->getUser();

        $command = $options->getCmd();
        $args = $options->getArgs();
        switch ($command) {
            case 'checkout':
                $this->commandCheckout($args[0], $args[1] ?? '');
                break;
            case 'commit':
                $message = $options->getOpt('message');
                $this->commandCommit(
                    $args[0],
                    $args[1],
                    is_string($message) ? $message : '',
                    (bool)$options->getOpt('trivial')
                );
                break;
            case 'lock':
                $this->obtainLock($args[0]);
                $this->success("$args[0] locked");
                break;
            case 'unlock':
                $this->clearLock($args[0]);
                $this->success("$args[0] unlocked");
                break;
            case 'getmeta':
                $meta = p_get_metadata($args[0], trim($args[1] ?? ''), METADATA_RENDER_UNLIMITED);
                echo json_encode($meta, JSON_PRETTY_PRINT) . "\n";
                break;
            default:
                echo $options->help();
        }
    }

    /**
     * Check out a file
     *
     * @param string $wiki_id
     * @param string $localfile empty for the name of the page in the working directory
     */
    protected function commandCheckout(string $wiki_id, string $localfile): void
    {
        $wiki_id = cleanID($wiki_id);
        $wiki_fn = wikiFN($wiki_id);

        if (!file_exists($wiki_fn)) {
            $this->fatal("$wiki_id does not yet exist");
        }

        if (empty($localfile)) {
            $localfile = getcwd() . '/' . PhpString::basename($wiki_fn);
        }

        if (is_dir($localfile)) {
            $this->fatal("Working file $localfile cannot be a directory");
        }

        if (!file_exists(dirname($localfile))) {
            $this->fatal("Directory " . dirname($localfile) . " does not exist");
        }

        if (stristr((string)realpath(dirname($localfile)), (string)realpath($this->pageDir)) !== false) {
            $this->fatal("Attempt to check out file into data directory - not allowed");
        }

        $this->obtainLock($wiki_id);

        if (!copy($wiki_fn, $localfile)) {
            $this->clearLock($wiki_id);
            $this->fatal("Unable to copy $wiki_fn to $localfile");
        }

        $this->success("$wiki_id > $localfile");
    }

    /**
     * Save a file as a new page revision
     *
     * @param string $localfile
     * @param string $wiki_id
     * @param string $message
     * @param bool $minor
     */
    protected function commandCommit(string $localfile, string $wiki_id, string $message, bool $minor): void
    {
        $wiki_id = cleanID($wiki_id);
        $message = trim($message);

        if (!file_exists($localfile)) {
            $this->fatal("$localfile does not exist");
        }

        if (is_dir($localfile)) {
            $this->fatal("Working file $localfile cannot be a directory");
        }

        if (!is_readable($localfile)) {
            $this->fatal("Cannot read from $localfile");
        }

        if (!$message) {
            $this->fatal("Summary message required");
        }

        $this->obtainLock($wiki_id);

        saveWikiText($wiki_id, (string)file_get_contents($localfile), $message, $minor);

        $this->clearLock($wiki_id);

        $this->success("$localfile > $wiki_id");
    }

    /**
     * Lock the given page or exit
     *
     * @param string $wiki_id
     */
    protected function obtainLock(string $wiki_id): void
    {
        if ($this->force) {
            $this->deleteLock($wiki_id);
        }

        $_SERVER['REMOTE_USER'] = $this->username;

        if (checklock($wiki_id)) {
            $this->fail("Page $wiki_id is already locked by another user");
        }

        lock($wiki_id);

        if (checklock($wiki_id)) { // @phpstan-ignore if.alwaysFalse (lock() may not have worked)
            $this->fail("Unable to obtain lock for $wiki_id ");
        }
    }

    /**
     * Clear the lock on the given page
     *
     * @param string $wiki_id
     */
    protected function clearLock(string $wiki_id): void
    {
        if ($this->force) {
            $this->deleteLock($wiki_id);
        }

        $_SERVER['REMOTE_USER'] = $this->username;
        if (checklock($wiki_id)) {
            $this->fail("Page $wiki_id is locked by another user");
        }

        unlock($wiki_id);

        if (file_exists(wikiLockFN($wiki_id))) {
            $this->fail("Unable to clear lock for $wiki_id");
        }
    }

    /**
     * Forcefully remove a lock on the page given
     *
     * @param string $wiki_id
     */
    protected function deleteLock(string $wiki_id): void
    {
        $wikiLockFN = wikiLockFN($wiki_id);

        if (file_exists($wikiLockFN) && !unlink($wikiLockFN)) {
            $this->fail("Unable to delete $wikiLockFN");
        }
    }

    /**
     * Report an error and exit
     */
    protected function fail(string $message): never
    {
        $this->error($message);
        exit(1);
    }

    /**
     * Get the current user's username from the environment
     *
     * @return string
     */
    protected function getUser(): string
    {
        return getenv('USER') ?: getenv('USERNAME') ?: 'admin';
    }
}
