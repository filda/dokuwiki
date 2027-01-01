<?php

namespace dokuwiki\Ui;

use dokuwiki\Extension\AuthPlugin;

/**
 * Shows the environment of the wiki for bug reports
 */
class DebugInfo
{
    /**
     * @param array<string, mixed> $conf
     */
    public function __construct(
        private readonly array $conf,
        private readonly mixed $info,
        private readonly ?AuthPlugin $auth
    ) {
    }

    public static function fromRequest(): self
    {
        global $conf, $INFO, $auth;

        return new self($conf, $INFO, $auth instanceof AuthPlugin ? $auth : null);
    }

    /**
     * prints some debug info
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function show()
    {
        global $lang;

        //remove sensitive data
        $cnf = $this->conf;
        debug_guard($cnf);
        $nfo = $this->info;
        debug_guard($nfo);
        $ses = $_SESSION;
        debug_guard($ses);

        echo '<html><body>';

        echo '<p>When reporting bugs please send all the following ';
        echo 'output as a mail to andi@splitbrain.org ';
        echo 'The best way to do this is to save this page in your browser</p>';

        echo '<b>$INFO:</b><pre>';
        echo hsc(print_r($nfo, true));
        echo '</pre>';

        echo '<b>$_SERVER:</b><pre>';
        echo hsc(print_r($_SERVER, true));
        echo '</pre>';

        echo '<b>$conf:</b><pre>';
        echo hsc(print_r($cnf, true));
        echo '</pre>';

        echo '<b>DOKU_BASE:</b><pre>';
        echo hsc(DOKU_BASE);
        echo '</pre>';

        echo '<b>abs DOKU_BASE:</b><pre>';
        echo hsc(DOKU_URL);
        echo '</pre>';

        echo '<b>rel DOKU_BASE:</b><pre>';
        echo hsc(dirname($_SERVER['PHP_SELF']) . '/');
        echo '</pre>';

        echo '<b>PHP Version:</b><pre>';
        echo phpversion();
        echo '</pre>';

        echo '<b>locale:</b><pre>';
        echo setlocale(LC_ALL, 0);
        echo '</pre>';

        echo '<b>encoding:</b><pre>';
        echo $lang['encoding'];
        echo '</pre>';

        if ($this->auth instanceof AuthPlugin) {
            echo '<b>Auth backend capabilities:</b><pre>';
            foreach ($this->auth->getCapabilities() as $cando) {
                echo '   ' . str_pad($cando, 16) . ' => ' . (int)$this->auth->canDo($cando) . DOKU_LF;
            }
            echo '</pre>';
        }

        echo '<b>$_SESSION:</b><pre>';
        echo hsc(print_r($ses, true));
        echo '</pre>';

        echo '<b>Environment:</b><pre>';
        echo hsc(print_r($_ENV, true));
        echo '</pre>';

        echo '<b>PHP settings:</b><pre>';
        $inis = ini_get_all();
        echo hsc(print_r($inis, true));
        echo '</pre>';

        if (function_exists('apache_get_version')) {
            $apache = [];
            $apache['version'] = apache_get_version();

            if (function_exists('apache_get_modules')) {
                $apache['modules'] = apache_get_modules();
            }
            echo '<b>Apache</b><pre>';
            echo hsc(print_r($apache, true));
            echo '</pre>';
        }

        echo '</body></html>';
    }
}
