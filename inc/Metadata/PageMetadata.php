<?php

namespace dokuwiki\Metadata;

use dokuwiki\Cache\CacheRenderer;

/**
 * Reads and changes the metadata of pages
 */
class PageMetadata
{
    /**
     * returns the metadata of a page
     *
     * @param string $id The id of the page the metadata should be returned from
     * @param string $key The key of the metdata value that shall be read (by default everything)
     *                        separate hierarchies by " " like "date created"
     * @param int|bool $render If the page should be rendererd - possible values:
     *     METADATA_DONT_RENDER, METADATA_RENDER_USING_SIMPLE_CACHE, METADATA_RENDER_USING_CACHE
     *     METADATA_RENDER_UNLIMITED (also combined with the previous two options),
     *     default: METADATA_RENDER_USING_CACHE
     * @return mixed The requested metadata fields
     *
     * @author Esther Brunner <esther@kaffeehaus.ch>
     * @author Michael Hamann <michael@content-space.de>
     */
    public static function get($id, $key = '', $render = METADATA_RENDER_USING_CACHE)
    {
        global $ID;
        static $render_count = 0;
        // track pages that have already been rendered in order to avoid rendering the same page
        // again
        static $rendered_pages = [];

        // cache the current page
        // Benchmarking shows the current page's metadata is generally the only page metadata
        // accessed several times. This may catch a few other pages, but that shouldn't be an issue.
        $cache = ($ID == $id);
        $meta = MetadataStore::read($id, $cache);

        if (!is_numeric($render)) {
            if ($render) {
                $render = METADATA_RENDER_USING_SIMPLE_CACHE;
            } else {
                $render = METADATA_DONT_RENDER;
            }
        }

        // prevent recursive calls in the cache
        static $recursion = false;
        if (!$recursion && $render != METADATA_DONT_RENDER && !isset($rendered_pages[$id]) && page_exists($id)) {
            $recursion = true;

            $cachefile = new CacheRenderer($id, wikiFN($id), 'metadata');

            $do_render = false;
            if ($render & METADATA_RENDER_UNLIMITED || $render_count < P_GET_METADATA_RENDER_LIMIT) {
                if ($render & METADATA_RENDER_USING_SIMPLE_CACHE) {
                    $pagefn = wikiFN($id);
                    $metafn = metaFN($id, '.meta');
                    if (!file_exists($metafn) || @filemtime($pagefn) > @filemtime($cachefile->cache)) {
                        $do_render = true;
                    }
                } elseif (!$cachefile->useCache()) {
                    $do_render = true;
                }
            }
            if ($do_render) {
                if (!defined('DOKU_UNITTEST')) {
                    ++$render_count;
                    $rendered_pages[$id] = true;
                }
                $old_meta = $meta;
                $meta = MetadataRenderer::render($id, $meta);
                // only update the file when the metadata has been changed
                if ($meta == $old_meta || MetadataStore::save($id, $meta)) {
                    // store a timestamp in order to make sure that the cachefile is touched
                    // this timestamp is also stored when the meta data is still the same
                    $cachefile->storeCache(time());
                } else {
                    msg('Unable to save metadata file. Hint: disk full; file permissions; safe_mode setting.', -1);
                }
            }

            $recursion = false;
        }

        $val = $meta['current'] ?? null;

        // filter by $key
        foreach (preg_split('/\s+/', $key, 2, PREG_SPLIT_NO_EMPTY) as $cur_key) {
            if (!isset($val[$cur_key])) {
                return null;
            }
            $val = $val[$cur_key];
        }
        return $val;
    }

    /**
     * sets metadata elements of a page
     *
     * @see http://www.dokuwiki.org/devel:metadata#functions_to_get_and_set_metadata
     *
     * @param string $id is the ID of a wiki page
     * @param mixed $data is an array with key ⇒ value pairs to be set in the metadata
     * @param boolean $render whether or not the page metadata should be generated with the renderer
     * @param boolean $persistent indicates whether or not the particular metadata value will persist through
     *                            the next metadata rendering.
     * @return boolean true on success
     *
     * @author Esther Brunner <esther@kaffeehaus.ch>
     * @author Michael Hamann <michael@content-space.de>
     */
    public static function set($id, $data, $render = false, $persistent = true)
    {
        if (!is_array($data)) return false;

        global $ID, $METADATA_RENDERERS;

        // if there is currently a renderer change the data in the renderer instead
        if (isset($METADATA_RENDERERS[$id])) {
            $orig =& $METADATA_RENDERERS[$id];
            $meta = $orig;
        } else {
            // cache the current page
            $cache = ($ID == $id);
            $orig = MetadataStore::read($id, $cache);

            // render metadata first?
            $meta = $render ? MetadataRenderer::render($id, $orig) : $orig;
        }

        // now add the passed metadata
        $protected = ['description', 'date', 'contributor'];
        foreach ($data as $key => $value) {
            // be careful with sub-arrays of $meta['relation']
            if ($key == 'relation') {
                foreach ($value as $subkey => $subvalue) {
                    if (isset($meta['current'][$key][$subkey]) && is_array($meta['current'][$key][$subkey])) {
                        $meta['current'][$key][$subkey] = array_replace($meta['current'][$key][$subkey], (array)$subvalue);
                    } else {
                        $meta['current'][$key][$subkey] = $subvalue;
                    }
                    if ($persistent) {
                        if (isset($meta['persistent'][$key][$subkey]) && is_array($meta['persistent'][$key][$subkey])) {
                            $meta['persistent'][$key][$subkey] = array_replace(
                                $meta['persistent'][$key][$subkey],
                                (array)$subvalue
                            );
                        } else {
                            $meta['persistent'][$key][$subkey] = $subvalue;
                        }
                    }
                }

                // be careful with some senisitive arrays of $meta
            } elseif (in_array($key, $protected, true)) {
                // these keys, must have subkeys - a legitimate value must be an array
                if (is_array($value)) {
                    $meta['current'][$key] = empty($meta['current'][$key]) ?
                        $value :
                        array_replace((array)$meta['current'][$key], $value);

                    if ($persistent) {
                        $meta['persistent'][$key] = empty($meta['persistent'][$key]) ?
                            $value :
                            array_replace((array)$meta['persistent'][$key], $value);
                    }
                }

                // no special treatment for the rest
            } else {
                $meta['current'][$key] = $value;
                if ($persistent) $meta['persistent'][$key] = $value;
            }
        }

        // save only if metadata changed
        if ($meta == $orig) return true;

        if (isset($METADATA_RENDERERS[$id])) {
            // set both keys individually as the renderer has references to the individual keys
            $METADATA_RENDERERS[$id]['current'] = $meta['current'];
            $METADATA_RENDERERS[$id]['persistent'] = $meta['persistent'];
            return true;
        }
        return MetadataStore::save($id, $meta);
    }

    /**
     * Purges the non-persistant part of the meta data
     * used on page deletion
     *
     * @param string $id page id
     * @return bool  success / fail
     * @author Michael Klier <chi@chimeric.de>
     *
     */
    public static function purge($id)
    {
        $meta = MetadataStore::read($id);
        foreach ($meta['current'] as $key => $value) {
            if (isset($meta[$key]) && is_array($meta[$key])) {
                $meta['current'][$key] = [];
            } else {
                $meta['current'][$key] = '';
            }
        }
        return MetadataStore::save($id, $meta);
    }

    /**
     * Gets the first heading from a file
     *
     * @param string $id dokuwiki page id
     * @param int|bool $render rerender if first heading not known
     *                             default: METADATA_RENDER_USING_SIMPLE_CACHE
     *                             Possible values: METADATA_DONT_RENDER,
     *                                              METADATA_RENDER_USING_SIMPLE_CACHE,
     *                                              METADATA_RENDER_USING_CACHE,
     *                                              METADATA_RENDER_UNLIMITED
     * @return string|null The first heading
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     * @author Michael Hamann <michael@content-space.de>
     */
    public static function getFirstHeading($id, $render = METADATA_RENDER_USING_SIMPLE_CACHE)
    {
        return self::get(cleanID($id), 'title', $render);
    }
}
