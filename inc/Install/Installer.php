<?php

namespace dokuwiki\Install;

use dokuwiki\DistFiles;
use dokuwiki\PassHash;
use Exception;

/**
 * Checks the environment and the entered data and writes the configuration, see install.php
 */
class Installer
{
    protected const MINIMUM_PHP = '8.3.0';

    /** @var string[] values of the form that are not submitted */
    protected const DEFAULTS = [
        'title' => '',
        'acl' => '1',
        'superuser' => '',
        'fullname' => '',
        'email' => '',
        'password' => '',
        'confirm' => '',
        'policy' => '0',
        'allowreg' => '0',
        'license' => 'cc-by-sa'
    ];

    /** @var string[] messages of the failed checks as HTML */
    protected array $errors = [];

    /**
     * @param string $directory the installation with a trailing slash
     * @param string $configDirectory where to write the configuration, with a trailing slash
     * @param array<string, string> $lang
     * @param string $documentRoot not shown in the messages
     */
    public function __construct(
        protected readonly string $directory,
        protected readonly string $configDirectory,
        protected readonly array $lang,
        protected readonly string $documentRoot = ''
    ) {
    }

    /**
     * @return string[] messages of the failed checks as HTML
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * Add the message for a value that is not valid
     */
    protected function invalid(string $label): void
    {
        $this->errors[] = sprintf($this->lang['i_badval'], $this->lang[$label]);
    }

    /**
     * Add a message about a file or directory
     */
    protected function pathError(string $message, string $path): void
    {
        $root = rtrim($this->documentRoot, '/');
        $this->errors[] = sprintf($this->lang[$message], str_replace($root, '{DOCUMENT_ROOT}', $path));
    }

    /**
     * Check the availability of functions used in DokuWiki and the PHP version
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function checkFunctions(): bool
    {
        $ok = true;

        $version = $this->phpVersion();
        if (version_compare($version, self::MINIMUM_PHP, '<')) {
            $this->errors[] = sprintf($this->lang['i_phpver'], $version, self::MINIMUM_PHP);
            $ok = false;
        }

        try {
            random_bytes(1);
        } catch (Exception) {
            // If an appropriate source of randomness cannot be found, an Exception will be thrown by PHP 7+
            $this->errors[] = $this->lang['i_urandom'];
            $ok = false;
        }

        // DokuWiki works without mail
        if (!$this->functionExists('mail')) {
            $disabled = str_contains((string)ini_get('disable_functions'), 'mail') ? $this->lang['i_disabled'] : '';
            $this->errors[] = sprintf($this->lang['i_funcnmail'], $disabled);
        }

        $funcs = explode(' ', 'addslashes call_user_func chmod copy fgets ' .
            'file file_exists fseek flush filesize ftell fopen ' .
            'glob header ignore_user_abort ini_get mkdir ' .
            'ob_start opendir parse_ini_file readfile realpath ' .
            'rename rmdir serialize session_start unlink usleep ' .
            'preg_replace file_get_contents htmlspecialchars_decode ' .
            'spl_autoload_register stream_select fsockopen pack xml_parser_create');

        foreach ($funcs as $func) {
            if (!$this->functionExists($func)) {
                $this->errors[] = sprintf($this->lang['i_funcna'], $func);
                $ok = false;
            }
        }
        return $ok;
    }

    protected function phpVersion(): string
    {
        return PHP_VERSION;
    }

    protected function functionExists(string $name): bool
    {
        return function_exists($name);
    }

    /**
     * Check other installation dir/file permission requirements
     *
     * @author      Chris Smith <chris@jalakai.co.uk>
     */
    public function checkPermissions(): bool
    {
        $dirs = [
            $this->configDirectory,
            $this->directory . 'data',
            $this->directory . 'data/pages',
            $this->directory . 'data/attic',
            $this->directory . 'data/media',
            $this->directory . 'data/media_attic',
            $this->directory . 'data/media_meta',
            $this->directory . 'data/meta',
            $this->directory . 'data/cache',
            $this->directory . 'data/locks',
            $this->directory . 'data/index',
            $this->directory . 'data/tmp',
        ];

        $ok = true;
        foreach ($dirs as $dir) {
            if (!file_exists("$dir/.") || !is_writable($dir)) {
                $this->pathError('i_permfail', $dir);
                $ok = false;
            }
        }
        return $ok;
    }

    /**
     * Check that there is no configuration yet
     *
     * @author      Chris Smith <chris@jalakai.co.uk>
     */
    public function checkConfigs(): bool
    {
        $ok = true;
        foreach (['local.php', 'users.auth.php', 'acl.auth.php'] as $name) {
            $file = $this->configDirectory . $name;
            if (file_exists($file) && filesize($file)) {
                $this->pathError('i_confexists', $file);
                $ok = false;
            }
        }
        return $ok;
    }

    /**
     * Bring the data of the form into the expected shape
     *
     * @param array<mixed> $data
     * @param bool $submitted false when the form was not sent yet
     * @return array<string, string>
     */
    public function normalizeData(array $data, bool $submitted): array
    {
        $data = array_map(strval(...), array_filter($data, is_scalar(...)));
        if ($submitted) {
            // Since default = 1, browser won't send acl=0 when user untick acl
            $data += ['acl' => '0'];
        }
        $data = array_merge(self::DEFAULTS, $data);

        //autolowercase the username
        $data['superuser'] = strtolower($data['superuser']);
        return $data;
    }

    /**
     * Check validity of data
     *
     * @param array<string, string> $data from normalizeData()
     *
     * @author Andreas Gohr
     */
    public function checkData(array $data): bool
    {
        $before = count($this->errors);

        if (empty($data['title'])) {
            $this->invalid('i_wikiname');
        }
        if ($data['acl']) {
            if (empty($data['superuser']) || $data['superuser'] !== cleanID($data['superuser'])) {
                $this->invalid('i_superuser');
            }
            if (empty($data['password'])) {
                $this->invalid('pass');
            } elseif ($data['confirm'] !== $data['password']) {
                $this->invalid('passchk');
            }
            if (empty($data['fullname']) || str_contains($data['fullname'], ':')) {
                $this->invalid('fullname');
            }
            if (empty($data['email']) || str_contains($data['email'], ':') || !str_contains($data['email'], '@')) {
                $this->invalid('email');
            }
        }
        return count($this->errors) === $before;
    }

    /**
     * Writes the data to the config files
     *
     * @param array<string, string> $data from normalizeData()
     * @param string $language
     * @throws Exception
     *
     * @author  Chris Smith <chris@jalakai.co.uk>
     */
    public function storeData(array $data, string $language): bool
    {
        $now = date('r');
        $files = ['local.php' => $this->localConfig($data, $language, $now)];
        if ($data['acl']) {
            $files['users.auth.php'] = $this->users($data, $now);
            $files['acl.auth.php'] = $this->acl((int)$data['policy'], $now);
        }
        $files['plugins.local.php'] = $this->pluginConfig($now);

        foreach ($files as $name => $content) {
            if (!$this->fileWrite($this->configDirectory . $name, $content)) {
                return false;
            }
        }

        // the files of the fresh installation, for later upgrades; failing to write it is not fatal
        DistFiles::write($this->directory);
        return true;
    }

    /**
     * @param array<string, string> $data
     */
    protected function localConfig(array $data, string $language, string $now): string
    {
        $output = <<<EOT
<?php
/**
 * Dokuwiki's Main Configuration File - Local Settings
 * Auto-generated by install script
 * Date: $now
 */

EOT;
        // add any config options set by a previous installer
        $preset = $this->directory . 'install.conf';
        if (file_exists($preset)) {
            $output .= "# preset config options\n";
            $output .= file_get_contents($preset);
            $output .= "\n\n";
            $output .= "# options selected in installer\n";
            if (is_writable($this->directory)) {
                unlink($preset);
            }
        }

        $output .= '$conf[\'title\'] = \'' . addslashes($data['title']) . "';\n";
        $output .= '$conf[\'lang\'] = \'' . addslashes($language) . "';\n";
        $output .= '$conf[\'license\'] = \'' . addslashes($data['license']) . "';\n";
        if ($data['acl']) {
            $output .= '$conf[\'useacl\'] = 1' . ";\n";
            $output .= "\$conf['superuser'] = '@admin';\n";
        }
        if (!$data['allowreg']) {
            $output .= '$conf[\'disableactions\'] = \'register\'' . ";\n";
        }
        return $output;
    }

    /**
     * @param array<string, string> $data
     * @throws Exception
     */
    protected function users(array $data, string $now): string
    {
        $output = <<<EOT
# users.auth.php
# <?php exit()?>
# Don't modify the lines above
#
# Userfile
#
# Auto-generated by install script
# Date: $now
#
# Format:
# login:passwordhash:Real Name:email:groups,comma,separated

EOT;
        // --- user:bcryptpasswordhash:Real Name:email:groups,comma,seperated
        return $output . "\n" . implode(':', [
            $data['superuser'],
            (new PassHash())->hash_bcrypt($data['password']),
            $data['fullname'],
            $data['email'],
            'admin,user',
        ]) . "\n";
    }

    protected function acl(int $policy, string $now): string
    {
        $output = <<<EOT
# acl.auth.php
# <?php exit()?>
# Don't modify the lines above
#
# Access Control Lists
#
# Auto-generated by install script
# Date: $now

EOT;
        if ($policy === 2) {
            $output .= "*               @ALL          0\n";
            $output .= "*               @user         8\n";
        } elseif ($policy === 1) {
            $output .= "*               @ALL          1\n";
            $output .= "*               @user         8\n";
        } else {
            $output .= "*               @ALL          8\n";
        }
        return $output;
    }

    protected function pluginConfig(string $now): string
    {
        return <<<EOT
<?php
/*
 * Local plugin enable/disable settings
 *
 * Auto-generated by install script
 * Date: $now
 */

EOT;
    }

    /**
     * Write the given content to a file
     *
     * @author  Chris Smith <chris@jalakai.co.uk>
     */
    protected function fileWrite(string $filename, string $data): bool
    {
        $writable = file_exists($filename)
            ? is_file($filename) && is_writable($filename)
            : is_writable(dirname($filename));
        if (!$writable || file_put_contents($filename, $data) === false) {
            $this->pathError('i_writeerr', $filename);
            return false;
        }
        return true;
    }
}
