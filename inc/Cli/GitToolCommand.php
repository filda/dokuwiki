<?php

namespace dokuwiki\Cli;

use dokuwiki\plugin\extension\Extension;
use dokuwiki\plugin\extension\Installer;
use splitbrain\phpcli\CLI;
use splitbrain\phpcli\Options;

/**
 * Easily manage DokuWiki git repositories
 *
 * @author Andreas Gohr <andi@splitbrain.org>
 */
class GitToolCommand extends CLI
{
    /**
     * @param string $rootDir directory of the DokuWiki install, with a trailing slash like the others
     * @param string $pluginDir
     * @param string $templateDir directory with all templates
     * @param bool $autocatch
     */
    public function __construct(
        protected readonly string $rootDir,
        protected readonly string $pluginDir,
        protected readonly string $templateDir,
        bool $autocatch = true
    ) {
        parent::__construct($autocatch);
    }

    /** @inheritdoc */
    protected function setup(Options $options): void
    {
        $options->setHelp(
            "Manage git repositories for DokuWiki and its plugins and templates.\n\n" .
            "$> ./bin/gittool.php clone gallery template:ach\n" .
            "$> ./bin/gittool.php repos\n" .
            "$> ./bin/gittool.php origin -v"
        );

        $options->registerArgument(
            'command',
            'Command to execute. See below',
            true
        );

        $options->registerCommand(
            'clone',
            'Tries to install a known plugin or template (prefix with template:) via git. Uses the DokuWiki.org ' .
            'plugin repository to find the proper git repository. Multiple extensions can be given as parameters'
        );
        $options->registerArgument(
            'extension',
            'name of the extension to install, prefix with \'template:\' for templates',
            true,
            'clone'
        );
        $options->registerOption(
            'prefer-https',
            'Prefer HTTPS over SSH for cloning (default: try SSH first, fallback to HTTPS)',
            null,
            false,
            'clone'
        );

        $options->registerCommand(
            'install',
            'The same as clone, but when no git source repository can be found, the extension is installed via ' .
            'download'
        );
        $options->registerArgument(
            'extension',
            'name of the extension to install, prefix with \'template:\' for templates',
            true,
            'install'
        );
        $options->registerOption(
            'prefer-https',
            'Prefer HTTPS over SSH for cloning (default: try SSH first, fallback to HTTPS)',
            null,
            false,
            'install'
        );

        $options->registerCommand(
            'repos',
            'Lists all git repositories found in this DokuWiki installation'
        );

        $options->registerCommand(
            '*',
            'Any unknown commands are assumed to be arguments to git and will be executed in all repositories ' .
            'found within this DokuWiki installation'
        );
    }

    /** @inheritdoc */
    protected function main(Options $options): void
    {
        $command = $options->getCmd();
        $args = $options->getArgs();
        if (!$command) {
            $command = (string)array_shift($args);
        }

        switch ($command) {
            case '':
                echo $options->help();
                break;
            case 'clone':
                $this->cmdClone($args, (bool)$options->getOpt('prefer-https'));
                break;
            case 'install':
                $this->cmdInstall($args, (bool)$options->getOpt('prefer-https'));
                break;
            case 'repo':
            case 'repos':
                $this->cmdRepos();
                break;
            default:
                $this->cmdGit($command, $args);
        }
    }

    /**
     * Tries to install the given extensions using git clone
     *
     * @param string[] $extensions
     * @param bool $preferHttps
     */
    public function cmdClone(array $extensions, bool $preferHttps = false): void
    {
        $errors = [];
        $succeeded = [];

        foreach ($extensions as $ext) {
            $repo = $this->getSourceRepo($ext);

            if (!$repo) {
                $this->error("could not find a repository for $ext");
                $errors[] = $ext;
            } elseif ($this->cloneExtension($ext, $repo, $preferHttps)) {
                $succeeded[] = $ext;
            } else {
                $errors[] = $ext;
            }
        }

        echo "\n";
        if ($succeeded) {
            $this->success('successfully cloned the following extensions: ' . implode(', ', $succeeded));
        }
        if ($errors) {
            $this->error('failed to clone the following extensions: ' . implode(', ', $errors));
        }
    }

    /**
     * Tries to install the given extensions using git clone with fallback to install
     *
     * @param string[] $extensions
     * @param bool $preferHttps
     */
    public function cmdInstall(array $extensions, bool $preferHttps = false): void
    {
        $errors = [];
        $succeeded = [];

        foreach ($extensions as $ext) {
            $repo = $this->getSourceRepo($ext);

            if (!$repo) {
                $this->info("could not find a repository for $ext");

                try {
                    $this->info("installing $ext via download");
                    $this->download($ext);
                    $this->success("installed $ext via download");
                    $succeeded[] = $ext;
                } catch (\Exception) {
                    $this->error("failed to install $ext via download");
                    $errors[] = $ext;
                }
            } elseif ($this->cloneExtension($ext, $repo, $preferHttps)) {
                $succeeded[] = $ext;
            } else {
                $errors[] = $ext;
            }
        }

        echo "\n";
        if ($succeeded) {
            $this->success('successfully installed the following extensions: ' . implode(', ', $succeeded));
        }
        if ($errors) {
            $this->error('failed to install the following extensions: ' . implode(', ', $errors));
        }
    }

    /**
     * Executes the given git command in every repository
     *
     * @param string $cmd
     * @param string[] $arg
     */
    public function cmdGit(string $cmd, array $arg): void
    {
        $repos = $this->findRepos();

        $shell = array_merge(['git', $cmd], $arg);
        $shell = array_map(escapeshellarg(...), $shell);
        $shell = implode(' ', $shell);

        foreach ($repos as $repo) {
            // on Windows only programs are executable, not directories
            if ((!isWindows() && !is_executable($repo)) || !chdir($repo)) {
                $this->error("Could not change into $repo");
                continue;
            }

            $this->info("executing $shell in $repo");
            if ($this->runShell($shell) === 0) {
                $this->success("git succeeded in $repo");
            } else {
                $this->error("git failed in $repo");
            }
        }
    }

    /**
     * Simply lists the repositories
     */
    public function cmdRepos(): void
    {
        $repos = $this->findRepos();
        foreach ($repos as $repo) {
            echo "$repo\n";
        }
    }

    /**
     * Clones the extension from the given repository
     *
     * @param string $ext
     * @param string $repo
     * @param bool $preferHttps
     * @return bool
     */
    private function cloneExtension(string $ext, string $repo, bool $preferHttps): bool
    {
        if (str_starts_with($ext, 'template:')) {
            $target = $this->templateDir . substr($ext, 9);
        } else {
            $target = $this->pluginDir . $ext;
        }

        $ret = -1;

        // try SSH clone first, unless the user prefers HTTPS
        if (!$preferHttps) {
            $sshUrl = $this->httpsToSshUrl($repo);
            $this->info("cloning $ext from $sshUrl");
            $ret = $this->runShell('git clone ' . escapeshellarg($sshUrl) . ' ' . escapeshellarg($target));
            if ($ret !== 0) {
                $this->info("SSH clone failed, trying HTTPS: $repo");
            }
        }

        // try HTTPS clone
        if ($ret !== 0) {
            $this->info("cloning $ext from $repo");
            $ret = $this->runShell('git clone ' . escapeshellarg($repo) . ' ' . escapeshellarg($target));
        }

        if ($ret === 0) {
            $this->success("cloning of $ext succeeded");
            return true;
        }
        $this->error("cloning of $ext failed");
        return false;
    }

    /**
     * Convert a HTTPS repo URL to an SSH URL if possible
     *
     * @return string
     */
    private function httpsToSshUrl(string $url): string
    {
        if (preg_match('/(github\.com|bitbucket\.org|gitorious\.org)\/([^\/]+)\/([^\/]+)/i', $url, $m)) {
            $host = $m[1];
            $user = $m[2];
            $repo = $m[3];
            return "git@$host:$user/$repo";
        }
        return $url;
    }

    /**
     * Returns all git repositories in this DokuWiki install
     *
     * Looks in root, template and plugin directories only.
     *
     * @return string[]
     */
    private function findRepos(): array
    {
        $this->info('Looking for .git directories');
        $data = array_merge(
            glob($this->rootDir . '.git', GLOB_ONLYDIR) ?: [],
            glob($this->pluginDir . '*/.git', GLOB_ONLYDIR) ?: [],
            glob($this->templateDir . '*/.git', GLOB_ONLYDIR) ?: []
        );

        if (!$data) {
            $this->error('Found no .git directories');
        } else {
            $this->success('Found ' . count($data) . ' .git directories');
        }
        return array_map(static fn(string $dir): string => (string)fullpath(dirname($dir)), $data);
    }

    /**
     * Returns the repository for the given extension
     *
     * @param string $extensionId
     * @return false|string
     */
    private function getSourceRepo(string $extensionId): false|string
    {
        $extension = Extension::createFromId($extensionId);

        $repourl = $extension->getSourcerepoURL();
        if (!$repourl) {
            return false;
        }

        // match github repos
        if (preg_match('/github\.com\/([^\/]+)\/([^\/]+)/i', $repourl, $m)) {
            $user = $m[1];
            $repo = $m[2];
            return 'https://github.com/' . $user . '/' . $repo . '.git';
        }

        // match gitorious repos
        if (preg_match('/gitorious.org\/([^\/]+)\/([^\/]+)?/i', $repourl, $m)) {
            $user = $m[1];
            $repo = $m[2] ?? $user;

            return 'https://git.gitorious.org/' . $user . '/' . $repo . '.git';
        }

        // match bitbucket repos - most people seem to use mercurial there though
        if (preg_match('/bitbucket\.org\/([^\/]+)\/([^\/]+)/i', $repourl, $m)) {
            $user = $m[1];
            $repo = $m[2];
            return 'https://bitbucket.org/' . $user . '/' . $repo . '.git';
        }

        return false;
    }

    /**
     * Install the extension without git
     *
     * @throws \Exception
     */
    protected function download(string $ext): void
    {
        (new Installer())->installFromId($ext);
    }

    /**
     * Run a shell command and pass its output through
     *
     * @return int exit code
     */
    protected function runShell(string $command): int
    {
        system($command, $exitCode);
        return $exitCode;
    }
}
