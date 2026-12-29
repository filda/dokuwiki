<?php

namespace dokuwiki\Css;

use dokuwiki\Cache\Cache;
use dokuwiki\Extension\Event;
use dokuwiki\StyleUtils;

/**
 * Builds and sends the stylesheet of the wiki, see lib/exe/css.php
 */
class StyleSheet
{
    /** @var string[] */
    protected readonly array $mediaTypes;

    /**
     * @param string $template
     * @param bool $preview use the settings that are previewed in the styling plugin
     * @param bool $feed only the styles for feeds
     * @param array<string, string[]> $userStyles files for each media type
     * @param bool $compress
     * @param int $dataUriSize embed images smaller than this, 0 to disable
     */
    public function __construct(
        protected readonly string $template,
        protected readonly bool $preview = false,
        protected readonly bool $feed = false,
        protected readonly array $userStyles = [],
        protected readonly bool $compress = true,
        protected readonly int $dataUriSize = 0
    ) {
        $this->mediaTypes = $feed ? ['feed'] : ['screen', 'all', 'print', 'speech'];
    }

    /**
     * The stylesheet for the current request and configuration
     */
    public static function fromRequest(): self
    {
        global $conf;
        global $config_cascade;
        global $INPUT;

        return new self(
            trim((string)preg_replace('/[^\w-]+/', '', $INPUT->str('t'))) ?: $conf['template'],
            $INPUT->bool('preview'),
            $INPUT->str('s') === 'feed',
            array_filter($config_cascade['userstyle'] ?? [], is_array(...)),
            (bool)$conf['compress'],
            (int)$conf['cssdatauri']
        );
    }

    /**
     * Output all needed Styles
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public function out(): void
    {
        $styleini = (new StyleUtils($this->template, $this->preview))->cssStyleini();
        $mediaFiles = $this->collectFiles($styleini['stylesheets']);

        // The generated script depends on some dynamic options
        $cache = new Cache(
            'styles' . $this->preview . DOKU_BASE . $this->template . ($this->feed ? 'feed' : ''),
            '.css'
        );
        $cache->setEvent('CSS_CACHE_USE');

        // check cache age & handle conditional request
        // This may exit if a cache can be used
        http_cached($cache->cache, $cache->useCache(['files' => $this->cacheDependencies($mediaFiles)]));

        try {
            $css = $this->build($mediaFiles, $styleini['replacements']);
        } catch (LessException $e) {
            echo $e->toCss();
            return;
        }
        http_cached_finish($cache->cache, $css);
    }

    /**
     * @param array<string, array{files: array<string, string>}> $mediaFiles
     * @return string[] files that make the cached stylesheet outdated
     */
    protected function cacheDependencies(array $mediaFiles): array
    {
        global $conf;

        $files = getConfigFiles('main');
        $files[] = tpl_incdir($this->template) . 'style.ini';
        $files[] = DOKU_CONF . "tpl/$this->template/style.ini";
        array_push($files, ...(glob(__DIR__ . '/*.php') ?: []));
        if ($this->preview) {
            $files[] = $conf['cachedir'] . '/preview.ini';
        }
        foreach ($mediaFiles as $cssData) {
            array_push($files, ...array_keys($cssData['files']));
        }
        return $files;
    }

    /**
     * Find the files of each media type, plugins can change them
     *
     * @param array<string, array<string, string>> $templateStyles files and web locations for each media type
     * @return array<string, array{
     *     files: array<string, string>, mediatype: string, encapsulate: bool, encapsulationPrefix: string
     * }>
     */
    protected function collectFiles(array $templateStyles): array
    {
        // Array of needed files and their web locations, the latter ones
        // are needed to fix relative paths in the stylesheets
        $mediaFiles = [];
        foreach ($this->mediaTypes as $mediatype) {
            $files = [];

            // load core styles
            $files[DOKU_INC . 'lib/styles/' . $mediatype . '.css'] = DOKU_BASE . 'lib/styles/';

            // load jQuery-UI theme
            if ($mediatype == 'screen') {
                $files[DOKU_INC . 'lib/scripts/jquery/jquery-ui-theme/smoothness.css'] =
                    DOKU_BASE . 'lib/scripts/jquery/jquery-ui-theme/';
            }
            // load plugin styles
            $files = array_merge($files, $this->pluginStyles($mediatype));
            // load template styles
            $files = array_merge($files, $templateStyles[$mediatype] ?? []);
            // load user styles
            foreach ($this->userStyles[$mediatype] ?? [] as $userstyle) {
                $files[$userstyle] = DOKU_BASE;
            }

            // Let plugins decide to either put more styles here or to remove some
            $mediaFiles[$mediatype] = $this->fileWrapper($mediatype, $files);
            $CSSEvt = new Event('CSS_STYLES_INCLUDED', $mediaFiles[$mediatype]);

            // Make it preventable, nothing will be printed for this mediatype then.
            if (!$CSSEvt->advise_before()) {
                unset($mediaFiles[$mediatype]);
            }

            // finish event.
            $CSSEvt->advise_after();
        }

        return $mediaFiles; // @phpstan-ignore return.type (the event passes the data by reference)
    }

    /**
     * Join the files and compile them
     *
     * @param array<string, array{
     *     files: array<string, string>, mediatype: string, encapsulate: bool, encapsulationPrefix: string
     * }> $mediaFiles
     * @param array<string, string> $replacements placeholders of style.ini
     * @throws LessException
     */
    protected function build(array $mediaFiles, array $replacements): string
    {
        // start output buffering
        ob_start();

        // Fire CSS_STYLES_INCLUDED for one last time to let the
        // plugins decide whether to include the DW default styles.
        // This can be done by preventing the Default.
        $defaultStyles = $this->fileWrapper('DW_DEFAULT');
        Event::createAndTrigger('CSS_STYLES_INCLUDED', $defaultStyles, $this->defaultStyles(...));

        // build the stylesheet
        foreach ($mediaFiles as $cssData) {
            // Print the styles.
            echo NL;
            if ($cssData['encapsulate'] === true) {
                echo $cssData['encapsulationPrefix'] . ' {';
            }
            echo '/* START ' . $cssData['mediatype'] . ' styles */' . NL;

            // load files
            foreach ($cssData['files'] as $file => $location) {
                $display = str_replace((string)fullpath(DOKU_INC), '', (string)fullpath($file));
                echo "\n/* XXXXXXXXX $display XXXXXXXXX */\n";
                echo (new CssFile($file))->load($location);
            }

            echo NL;
            if ($cssData['encapsulate'] === true) {
                echo '} /* /@media ';
            } else {
                echo '/*';
            }
            echo ' END ' . $cssData['mediatype'] . ' styles */' . NL;
        }

        // end output buffering and get contents
        $css = (string)ob_get_clean();

        // strip any source maps
        stripsourcemaps($css);

        $compiler = new LessCompiler(!$this->compress);
        $css = $compiler->parseLess($compiler->applyStyle($css, $replacements));

        // compress whitespace and comments
        if ($this->compress) {
            $css = (new Compressor())->compress($css);
        }

        // embed small images right into the stylesheet
        if ($this->dataUriSize) {
            $base = preg_quote(DOKU_BASE, '#');
            $css = (string)preg_replace_callback(
                '#(url\([ \'"]*)(' . $base . ')(.*?(?:\.(png|gif)))#i',
                $this->dataUri(...),
                $css
            );
        }

        return $css;
    }

    /**
     * Wrapper for the files, content and mediatype for the event CSS_STYLES_INCLUDED
     *
     * @param string $mediatype type ofthe current media files/content set
     * @param array<string, string> $files set of files that define the current mediatype
     * @return array{
     *     files: array<string, string>, mediatype: string, encapsulate: bool, encapsulationPrefix: string
     * }
     *
     * @author Gerry Weißbach <gerry.w@gammaproduction.de>
     */
    protected function fileWrapper(string $mediatype, array $files = []): array
    {
        return [
            'files' => $files,
            'mediatype' => $mediatype,
            'encapsulate' => $mediatype != 'all',
            'encapsulationPrefix' => '@media ' . $mediatype
        ];
    }

    /**
     * Prints the @media encapsulated default styles of DokuWiki
     *
     * This function is being called by a CSS_STYLES_INCLUDED event
     * The event can be distinguished by the mediatype which is:
     *   DW_DEFAULT
     *
     * @author Gerry Weißbach <gerry.w@gammaproduction.de>
     */
    protected function defaultStyles(): void
    {
        // print the default classes for interwiki links and file downloads
        echo '@media screen {';
        $this->interwiki();
        $this->fileTypes();
        echo '}';
    }

    /**
     * Prints classes for interwikilinks
     *
     * Interwiki links have two classes: 'interwiki' and 'iw_$name>' where
     * $name is the identifier given in the config. All Interwiki links get
     * an default style with a default icon. If a special icon is available
     * for an interwiki URL it is set in it's own class. Both classes can be
     * overwritten in the template or userstyles.
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    protected function interwiki(): void
    {
        // default style
        echo 'a.interwiki {';
        echo ' background: transparent url(' . DOKU_BASE . 'lib/images/interwiki.svg) 0 0 no-repeat;';
        echo ' background-size: 1.2em;';
        echo ' padding: 0 0 0 1.4em;';
        echo '}';

        // additional styles when icon available
        $iwlinks = getInterwiki();
        foreach (array_keys($iwlinks) as $iw) {
            $class = preg_replace('/[^_\-a-z0-9]+/i', '_', (string)$iw);
            foreach (['svg', 'png', 'gif'] as $ext) {
                $file = 'lib/images/interwiki/' . $iw . '.' . $ext;

                if (file_exists(DOKU_INC . $file)) {
                    echo "a.iw_$class {";
                    echo '  background-image: url(' . DOKU_BASE . $file . ')';
                    echo '}';
                    break;
                }
            }
        }
    }

    /**
     * Prints classes for file download links
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    protected function fileTypes(): void
    {
        // default style
        echo '.mediafile {';
        echo ' background: transparent url(' . DOKU_BASE . 'lib/images/fileicons/svg/file.svg) 0px 1px no-repeat;';
        echo ' background-size: 1.2em;';
        echo ' padding-left: 1.5em;';
        echo '}';

        // additional styles when icon available
        // scan directory for all icons
        $exts = [];
        if ($dh = opendir(DOKU_INC . 'lib/images/fileicons/svg')) {
            while (false !== ($file = readdir($dh))) {
                if (preg_match('/(.*?)\.svg$/i', $file, $match)) {
                    $exts[] = strtolower($match[1]);
                }
            }
            closedir($dh);
        }
        foreach ($exts as $ext) {
            $class = preg_replace('/[^_\-a-z0-9]+/', '_', $ext);
            echo ".mf_$class {";
            echo '  background-image: url(' . DOKU_BASE . 'lib/images/fileicons/svg/' . $ext . '.svg)';
            echo '}';
        }
    }

    /**
     * Convert local image URLs to data URLs if the filesize is small
     *
     * Callback for preg_replace_callback
     *
     * @param string[] $match
     * @return string
     */
    protected function dataUri(array $match): string
    {
        $pre = unslash($match[1]);
        $base = unslash($match[2]);
        $url = unslash($match[3]);
        $ext = unslash($match[4]);

        $local = DOKU_INC . $url;
        $size = is_file($local) ? filesize($local) : 0;
        if ($size && $size < $this->dataUriSize) {
            $url = 'data:image/' . $ext . ';base64,' . base64_encode((string)file_get_contents($local));
        } else {
            $url = $base . $url;
        }
        return $pre . $url;
    }

    /**
     * Returns a list of possible Plugin Styles (no existance check here)
     *
     * @param string $mediatype
     * @return array<string, string> files and web locations
     * @author Andreas Gohr <andi@splitbrain.org>
     *
     */
    protected function pluginStyles(string $mediatype): array
    {
        $list = [];
        $plugins = plugin_list();
        foreach ($plugins as $p) {
            $list[DOKU_PLUGIN . "$p/$mediatype.css"] = DOKU_BASE . "lib/plugins/$p/";
            $list[DOKU_PLUGIN . "$p/$mediatype.less"] = DOKU_BASE . "lib/plugins/$p/";
            // alternative for screen.css
            if ($mediatype == 'screen') {
                $list[DOKU_PLUGIN . "$p/style.css"] = DOKU_BASE . "lib/plugins/$p/";
                $list[DOKU_PLUGIN . "$p/style.less"] = DOKU_BASE . "lib/plugins/$p/";
            }
        }
        return $list;
    }
}
