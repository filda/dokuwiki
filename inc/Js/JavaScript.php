<?php

namespace dokuwiki\Js;

use dokuwiki\Cache\Cache;
use dokuwiki\Extension\Event;
use dokuwiki\Ip;
use dokuwiki\Utf8\PhpString;
use splitbrain\JSStrip\Exception as JSStripException;
use splitbrain\JSStrip\JSStrip;

/**
 * Builds and sends the JavaScript of the wiki, see lib/exe/js.php
 */
class JavaScript
{
    /** @var array<string, true> names of the files loaded by include_once */
    protected array $loaded = [];

    /**
     * @param string $template
     * @param string $language
     * @param string[] $userScripts
     * @param bool $compress
     * @param bool $debug catch and log the errors of plugins, templates and user scripts
     */
    public function __construct(
        protected readonly string $template,
        protected readonly string $language = 'en',
        protected readonly array $userScripts = [],
        protected readonly bool $compress = true,
        protected readonly bool $debug = false
    ) {
    }

    /**
     * The JavaScript for the current request and configuration
     */
    public static function fromRequest(): self
    {
        global $conf;
        global $config_cascade;
        global $INPUT;

        $userScripts = $config_cascade['userscript']['default'] ?? [];

        return new self(
            trim((string)preg_replace('/[^\w-]+/', '', $INPUT->str('t'))) ?: $conf['template'],
            $conf['lang'],
            is_array($userScripts) ? array_filter($userScripts, is_string(...)) : [],
            (bool)$conf['compress'],
            (bool)$conf['allowdebug']
        );
    }

    /**
     * Output all needed JavaScript
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function out(): void
    {
        $files = $this->collectFiles();

        $cache = new Cache('scripts' . DOKU_BASE . Ip::isSsl() . serialize($files), '.js');
        $cache->setEvent('JS_CACHE_USE');

        // check cache age & handle conditional request
        // This may exit if a cache can be used
        $dependencies = [...array_values($files), ...getConfigFiles('main'), __FILE__];
        http_cached($cache->cache, $cache->useCache(['files' => $dependencies]));

        http_cached_finish($cache->cache, $this->build($files));
    }

    /**
     * Find the files to load, plugins can change them
     *
     * @return string[]
     */
    protected function collectFiles(): array
    {
        $files = [
            DOKU_INC . 'lib/scripts/jquery/jquery.cookie.js',
            DOKU_INC . 'inc/lang/' . $this->language . '/jquery.ui.datepicker.js',
            DOKU_INC . "lib/scripts/fileuploader.js",
            DOKU_INC . "lib/scripts/fileuploaderextended.js",
            DOKU_INC . 'lib/scripts/helpers.js',
            DOKU_INC . 'lib/scripts/delay.js',
            DOKU_INC . 'lib/scripts/cookie.js',
            DOKU_INC . 'lib/scripts/script.js',
            DOKU_INC . 'lib/scripts/qsearch.js',
            DOKU_INC . 'lib/scripts/search.js',
            DOKU_INC . 'lib/scripts/tree.js',
            DOKU_INC . 'lib/scripts/index.js',
            DOKU_INC . 'lib/scripts/textselection.js',
            DOKU_INC . 'lib/scripts/toolbar.js',
            DOKU_INC . 'lib/scripts/edit.js',
            DOKU_INC . 'lib/scripts/editor.js',
            DOKU_INC . 'lib/scripts/locktimer.js',
            DOKU_INC . 'lib/scripts/linkwiz.js',
            DOKU_INC . 'lib/scripts/media.js',
            DOKU_INC . 'lib/scripts/compatibility.js',
            DOKU_INC . 'lib/scripts/behaviour.js',
            DOKU_INC . 'lib/scripts/page.js',
            tpl_incdir($this->template) . 'script.js',
            ...$this->pluginScripts(),
            ...array_values($this->userScripts),
        ];

        // Let plugins decide to either put more scripts here or to remove some
        Event::createAndTrigger('JS_SCRIPT_LIST', $files);

        return $files; // @phpstan-ignore return.type (the event passes the data by reference)
    }

    /**
     * Join the settings, the translations and the files
     *
     * @param string[] $files
     */
    protected function build(array $files): string
    {
        global $conf;

        // start output buffering and build the script
        ob_start();

        $this->globals();
        echo 'LANG = ' . json_encode($this->strings(), JSON_THROW_ON_ERROR) . ";\n";

        // load toolbar
        toolbar_JSdefines('toolbar');

        // load files
        foreach ($files as $file) {
            if (file_exists($file)) {
                $this->printFile($file);
            }
        }

        // init stuff
        if ($conf['locktime'] != 0) {
            $this->runOnStart("dw_locktimer.init(" . ($conf['locktime'] - 60) . "," . $conf['usedraft'] . ")");
        }

        // end output buffering and get contents
        $js = (string)ob_get_clean();

        // strip any source maps
        stripsourcemaps($js);

        // compress whitespace and comments
        if ($this->compress) {
            try {
                $js = (new JSStrip())->compress($js);
            } catch (JSStripException $e) {
                $js .= "\nconsole.error(" . json_encode($e->getMessage(), JSON_THROW_ON_ERROR) . ");\n";
            }
        }

        return $js . "\n"; // https://bugzilla.mozilla.org/show_bug.cgi?id=316033
    }

    /**
     * Prints the global variables
     */
    protected function globals(): void
    {
        global $conf;

        echo "var DOKU_BASE   = '" . DOKU_BASE . "';";
        echo "var DOKU_TPL    = '" . tpl_basedir($this->template) . "';";
        echo "var DOKU_COOKIE_PARAM = " . json_encode([
                'path' => empty($conf['cookiedir']) ? DOKU_REL : $conf['cookiedir'],
                'secure' => $conf['securecookie'] && Ip::isSsl(),
            ], JSON_THROW_ON_ERROR) . ";";
        // FIXME: Move those to JSINFO
        echo "Object.defineProperty(window, 'DOKU_UHN', { get: function() {" .
            "console.warn('Using DOKU_UHN is deprecated. Please use JSINFO.useHeadingNavigation instead');" .
            "return JSINFO.useHeadingNavigation; } });";
        echo "Object.defineProperty(window, 'DOKU_UHC', { get: function() {" .
            "console.warn('Using DOKU_UHC is deprecated. Please use JSINFO.useHeadingContent instead');" .
            "return JSINFO.useHeadingContent; } });";
    }

    /**
     * The translations for JavaScript of the core, the plugins and the template
     *
     * @return array<string, mixed>
     */
    protected function strings(): array
    {
        global $lang;

        $strings = $lang['js'];
        $strings['plugins'] = $this->pluginStrings();
        $templateStrings = $this->templateStrings();
        if ($templateStrings !== []) {
            $strings['template'] = $templateStrings;
        }
        return $strings;
    }

    /**
     * Prints a file with the markers for debugging and for the compression
     */
    protected function printFile(string $file): void
    {
        $name = str_replace(DOKU_INC, '', $file);
        $ismin = str_ends_with($file, '.min.js');
        $debugjs = $this->debug && !str_starts_with($file, DOKU_INC . 'lib/scripts/');

        echo "\n\n/* XXXXXXXXXX begin of $name XXXXXXXXXX */\n\n";
        if ($ismin) {
            echo "\n/* BEGIN NOCOMPRESS */\n";
        }
        if ($debugjs) {
            echo "\ntry {\n";
        }
        echo $this->load($file);
        if ($debugjs) {
            echo "\n} catch (e) {\n   logError(e, '$name');\n}\n";
        }
        if ($ismin) {
            echo "\n/* END NOCOMPRESS */\n";
        }
        echo "\n\n/* XXXXXXXXXX end of $name XXXXXXXXXX */\n\n";
    }

    /**
     * Load the given file and handle include calls
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    protected function load(string $file): string
    {
        $data = (string)io_readFile($file);
        while (preg_match('#/\*\s*DOKUWIKI:include(_once)?\s+([\w\.\-_/]+)\s*\*/#', $data, $match)) {
            $ifile = $match[2];

            // is it a include_once?
            if ($match[1]) {
                $base = PhpString::basename($ifile);
                if (isset($this->loaded[$base])) {
                    $data = str_replace($match[0], '', $data);
                    continue;
                }
                $this->loaded[$base] = true;
            }

            if ($ifile[0] != '/') {
                $ifile = dirname($file) . '/' . $ifile;
            }

            $idata = '';
            if (file_exists($ifile)) {
                $ismin = str_ends_with($ifile, '.min.js');
                if ($ismin) {
                    $idata .= "\n/* BEGIN NOCOMPRESS */\n";
                }
                $idata .= io_readFile($ifile);
                if ($ismin) {
                    $idata .= "\n/* END NOCOMPRESS */\n";
                }
            }
            $data = str_replace($match[0], $idata, $data);
        }
        return "$data\n";
    }

    /**
     * Returns a list of possible Plugin Scripts (no existance check here)
     *
     * @return list<string>
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    protected function pluginScripts(): array
    {
        $list = [];
        $plugins = plugin_list();
        foreach ($plugins as $p) {
            $list[] = DOKU_PLUGIN . "$p/script.js";
        }
        return $list;
    }

    /**
     * The strings for JavaScript from the language files of each plugin that has some
     *
     * @return array<string, mixed>
     *
     * @author Gabriel Birke <birke@d-scribe.de>
     */
    protected function pluginStrings(): array
    {
        global $config_cascade;

        $strings = [];
        foreach (plugin_list() as $plugin) {
            $directories = [DOKU_PLUGIN . "$plugin/lang/"];
            foreach ($config_cascade['lang']['plugin'] as $directory) {
                $directories[] = "$directory$plugin/";
            }
            $strings[$plugin] = $this->readStrings($directories);
        }
        return array_filter($strings, static fn($js) => $js !== null);
    }

    /**
     * The strings for JavaScript from the language files of the configured template
     *
     * @return array<string, mixed>
     */
    protected function templateStrings(): array
    {
        global $conf;
        global $config_cascade;

        $directories = [tpl_incdir() . 'lang/'];
        foreach ($config_cascade['lang']['template'] as $directory) {
            $directories[] = $directory . $conf['template'] . '/';
        }
        $strings = $this->readStrings($directories);
        return $strings === null ? [] : [$this->template => $strings];
    }

    /**
     * Read $lang['js'], English first and then the language of the wiki, later directories override earlier ones
     *
     * @param string[] $directories
     * @return mixed null when there are no strings for JavaScript
     */
    protected function readStrings(array $directories): mixed
    {
        global $conf; // language files can use it

        /** @var array<string, mixed> $lang */
        $lang = [];
        foreach (array_unique(['en', $this->language]) as $language) {
            foreach ($directories as $directory) {
                if (file_exists("$directory$language/lang.php")) {
                    include "$directory$language/lang.php";
                }
            }
        }
        return $lang['js'] ?? null;
    }

    /**
     * Prints code that runs when the page is loaded
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    protected function runOnStart(string $code): void
    {
        echo "jQuery(function(){ $code; });" . NL;
    }
}
