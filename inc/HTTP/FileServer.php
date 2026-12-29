<?php

namespace dokuwiki\HTTP;

/**
 * Leaves sending a file to the web server
 */
class FileServer
{
    /**
     * Let the webserver send the given file via x-sendfile method
     *
     * @param string $file absolute path of file to send
     * @returns  void or exits with previous header() commands executed
     * @author Chris Smith <chris@jalakai.co.uk>
     *
     */
    public static function send($file)
    {
        global $conf;

        //use x-sendfile header to pass the delivery to compatible web servers
        if ($conf['xsendfile'] == 1) {
            header("X-LIGHTTPD-send-file: $file");
            ob_end_clean();
            exit;
        }
        if ($conf['xsendfile'] == 2) {
            header("X-Sendfile: $file");
            ob_end_clean();
            exit;
        }
        if ($conf['xsendfile'] == 3) {
            // FS#2388, #2895 nginx needs an internal redirect URL, not a file path.
            header("X-Accel-Redirect: " . self::accelUrl($file));
            ob_end_clean();
            exit;
        }
    }

    /**
     * Build the internal redirect URL for nginx's X-Accel-Redirect header
     *
     * Construct a request path from a given file path that nginx can resolve to the file through an `internal`
     * location.
     * A. Files inside the DokuWiki installation are returned as relative paths.
     * B. Standard data directory paths are returned as /data/* paths regardless of their actual location (reconfigured
     *    savedir or mediadir).
     * C. Paths outside the DokuWiki installation are returned with a /_x_accel_redirect/ prefix
     *
     * Nginx admins need to configure appropriate internal location mappings.
     *
     * @param string $file absolute path of the file to send
     * @return string the relative URL for the X-Accel-Redirect header
     */
    public static function accelUrl($file)
    {
        global $conf;

        $file = fullpath($file);
        // DOKU_INC and savedir may carry uncanonicalized segments (the lib/exe entry points define
        // DOKU_INC as __DIR__.'/../../', savedir defaults to the relative './data'); canonicalize both
        // sides so the prefix comparisons against the canonicalized $file actually match
        $dokuinc = fullpath(DOKU_INC) . '/';

        if (str_starts_with($file, $dokuinc)) {
            // A. files inside the DokuWiki directory: keep their path relative to the root
            $path = substr($file, strlen($dokuinc));
        } else {
            // C. files outside DokuWiki and its data dirs: add prefix (overridden below if a root matches)
            $path = '_x_accel_redirect/' . ltrim($file, '/');

            // B. files in a relocated data directory: map back to their default URL below data/
            $roots = [
                fullpath($conf['mediadir'])    => 'data/media/',
                fullpath($conf['mediaolddir']) => 'data/media_attic/',
                fullpath($conf['cachedir'])    => 'data/cache/',
                fullpath($conf['savedir'])     => 'data/',
            ];
            // match the most specific (longest) root first so nested directories win
            uksort($roots, fn($a, $b) => strlen($b) - strlen($a));

            foreach ($roots as $root => $logical) {
                if (str_starts_with($file, $root . '/')) {
                    $path = $logical . substr($file, strlen($root) + 1);
                    break;
                }
            }
        }

        // URL-encode each segment (nginx URL-decodes the redirect target before resolving it)
        return DOKU_REL . implode('/', array_map(rawurlencode(...), explode('/', $path)));
    }
}
