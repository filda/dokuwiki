<?php

/**
 * Utilities for accessing the parser
 *
 * @license    GPL 2 (http://www.gnu.org/licenses/gpl.html)
 * @author     Harry Fuecks <hfuecks@gmail.com>
 * @author     Andreas Gohr <andi@splitbrain.org>
 */

use dokuwiki\Metadata\MetadataRenderer;
use dokuwiki\Metadata\MetadataStore;
use dokuwiki\Metadata\PageMetadata;
use dokuwiki\Parsing\ModeRegistry;
use dokuwiki\Rendering\CodeHighlighter;
use dokuwiki\Rendering\InstructionCache;
use dokuwiki\Rendering\InstructionParser;
use dokuwiki\Rendering\InstructionRenderer;
use dokuwiki\Rendering\PageOutput;
use dokuwiki\Rendering\RendererFactory;

/**
 * How many pages shall be rendered for getting metadata during one request
 * at maximum? Note that this limit isn't respected when METADATA_RENDER_UNLIMITED
 * is passed as render parameter to p_get_metadata.
 */
if (!defined('P_GET_METADATA_RENDER_LIMIT')) define('P_GET_METADATA_RENDER_LIMIT', 5);

/** Don't render metadata even if it is outdated or doesn't exist */
define('METADATA_DONT_RENDER', 0);
/**
 * Render metadata when the page is really newer or the metadata doesn't exist.
 * Uses just a simple check, but should work pretty well for loading simple
 * metadata values like the page title and avoids rendering a lot of pages in
 * one request. The P_GET_METADATA_RENDER_LIMIT is used in this mode.
 * Use this if it is unlikely that the metadata value you are requesting
 * does depend e.g. on pages that are included in the current page using
 * the include plugin (this is very likely the case for the page title, but
 * not for relation references).
 */
define('METADATA_RENDER_USING_SIMPLE_CACHE', 1);
/**
 * Render metadata using the metadata cache logic. The P_GET_METADATA_RENDER_LIMIT
 * is used in this mode. Use this mode when you are requesting more complex
 * metadata. Although this will cause rendering more often it might actually have
 * the effect that less current metadata is returned as it is more likely than in
 * the simple cache mode that metadata needs to be rendered for all pages at once
 * which means that when the metadata for the page is requested that actually needs
 * to be updated the limit might have been reached already.
 */
define('METADATA_RENDER_USING_CACHE', 2);
/**
 * Render metadata without limiting the number of pages for which metadata is
 * rendered. Use this mode with care, normally it should only be used in places
 * like the indexer or in cli scripts where the execution time normally isn't
 * limited. This can be combined with the simple cache using
 * METADATA_RENDER_USING_CACHE | METADATA_RENDER_UNLIMITED.
 */
define('METADATA_RENDER_UNLIMITED', 4);

/**
 * Returns the parsed Wikitext in XHTML for the given id and revision.
 *
 * If $excuse is true an explanation is returned if the file
 * wasn't found
 *
 * @param string $id page id
 * @param string|int $rev revision timestamp or empty string
 * @param bool $excuse
 * @param string $date_at
 *
 * @return null|string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function p_wiki_xhtml($id, $rev = '', $excuse = true, $date_at = '')
{
    return PageOutput::fromConfig()->getPage((string)$id, $rev ?: '', (bool)$excuse, $date_at ?: '');
}

/**
 * Returns the specified local text in parsed format
 *
 * @param string $id page id
 * @return null|string
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function p_locale_xhtml($id)
{
    return PageOutput::fromConfig()->getLocale((string)$id);
}

/**
 * Returns the given file parsed into the requested output format
 *
 * @param string $file filename, path to file
 * @param string $format
 * @param string $id page id
 * @param string|null $syntax syntax flavour to parse under; null uses the
 *     configured $conf['syntax']. When passed explicitly it also enters the
 *     cache key so the same file rendered under two syntaxes never collides.
 *     See p_get_instructions().
 * @return null|string
 * @author Andreas Gohr <andi@splitbrain.org>
 * @author Chris Smith <chris@jalakai.co.uk>
 *
 */
function p_cached_output($file, $format = 'xhtml', $id = '', $syntax = null)
{
    return PageOutput::fromConfig()->getFile((string)$file, (string)$format, (string)$id, $syntax);
}

/**
 * Returns the render instructions for a file
 *
 * Uses and creates a serialized cache file
 *
 * @param string $file filename, path to file
 * @param bool $cacheonly
 * @param string $id page id
 * @param string|null $syntax syntax flavour to parse under; null uses the
 *     configured $conf['syntax']. See p_get_instructions().
 * @return array|null
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function p_cached_instructions($file, $cacheonly = false, $id = '', $syntax = null)
{
    static $cache = null;
    $cache ??= new InstructionCache(!defined('DOKU_UNITTEST'));

    return $cache->get((string)$file, (bool)$cacheonly, (string)$id, $syntax);
}

/**
 * turns a page into a list of instructions
 *
 * This is the one place in the parser pipeline where the configured wiki
 * syntax preference ($conf['syntax']) is read. From here on the syntax is
 * a parameter carried by the ModeRegistry, never a global lookup.
 *
 * @param string $text raw wiki syntax text
 * @param string|null $syntax syntax flavour to parse under: 'dw', 'md',
 *     'dw+md' or 'md+dw'. null (the default) means "use the configured
 *     $conf['syntax']" — appropriate for user content. Locale/bundled
 *     callers pass 'dw' explicitly.
 * @return array a list of instruction arrays
 * @author Harry Fuecks <hfuecks@gmail.com>
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 */
function p_get_instructions($text, $syntax = null)
{
    global $conf;

    return (new InstructionParser($syntax ?? $conf['syntax']))->parse((string)$text);
}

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
function p_get_metadata($id, $key = '', $render = METADATA_RENDER_USING_CACHE)
{
    static $metadata = null;
    $metadata ??= new PageMetadata(P_GET_METADATA_RENDER_LIMIT, !defined('DOKU_UNITTEST'));

    if (!is_numeric($render)) {
        $render = $render ? METADATA_RENDER_USING_SIMPLE_CACHE : METADATA_DONT_RENDER;
    }

    return $metadata->get((string)$id, (string)$key, (int)$render);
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
function p_set_metadata($id, $data, $render = false, $persistent = true)
{
    if (!is_array($data)) {
        return false;
    }

    return (new PageMetadata(P_GET_METADATA_RENDER_LIMIT))->set((string)$id, $data, (bool)$render, (bool)$persistent);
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
function p_purge_metadata($id)
{
    return (new PageMetadata(P_GET_METADATA_RENDER_LIMIT))->purge((string)$id);
}

/**
 * read the metadata from source/cache for $id
 * (internal use only - called by p_get_metadata & p_set_metadata)
 *
 * @param string $id absolute wiki page id
 * @param bool $cache whether or not to cache metadata in memory
 *                             (only use for metadata likely to be accessed several times)
 *
 * @return   array             metadata
 * @author   Christopher Smith <chris@jalakai.co.uk>
 *
 */
function p_read_metadata($id, $cache = false)
{
    global $cache_metadata;

    $id = (string)$id;
    if (isset($cache_metadata[$id])) {
        return $cache_metadata[$id];
    }

    $meta = (new MetadataStore())->read($id);
    if ($cache) {
        $cache_metadata[$id] = $meta;
    }
    return $meta;
}

/**
 * This is the backend function to save a metadata array to a file
 *
 * @param string $id absolute wiki page id
 * @param array $meta metadata
 *
 * @return   bool              success / fail
 */
function p_save_metadata($id, $meta)
{
    // sync cached copies, including $INFO metadata
    global $cache_metadata, $INFO;

    $id = (string)$id;
    if (isset($cache_metadata[$id])) {
        $cache_metadata[$id] = $meta;
    }
    if (isset($INFO['id']) && $id == $INFO['id']) {
        $INFO['meta'] = $meta['current'];
    }

    return (new MetadataStore())->save($id, $meta);
}

/**
 * renders the metadata of a page
 *
 * @param string $id page id
 * @param array $orig the original metadata
 * @return array|null array('current'=> array,'persistent'=> array);
 * @author Esther Brunner <esther@kaffeehaus.ch>
 *
 */
function p_render_metadata($id, $orig)
{
    return (new MetadataRenderer())->render((string)$id, is_array($orig) ? $orig : []);
}

/**
 * Renders a list of instruction to the specified output mode
 *
 * In the $info array is information from the renderer returned
 *
 * @param string $mode
 * @param array|null|false $instructions
 * @param array $info returns render info like enabled toc and cache
 * @param string $date_at
 * @return null|string rendered output
 * @author Andreas Gohr <andi@splitbrain.org>
 *
 * @author Harry Fuecks <hfuecks@gmail.com>
 */
function p_render($mode, $instructions, &$info, $date_at = '')
{
    if (!is_array($instructions)) {
        return '';
    }
    $renderer = p_get_renderer($mode);
    if ($renderer === null) {
        return null;
    }

    $output = (new InstructionRenderer($renderer))->render((string)$mode, $instructions, $date_at ?: '');
    $info = $renderer->info;
    return $output;
}

/**
 * Figure out the correct renderer class to use for $mode,
 * instantiate and return it
 *
 * @param string $mode Mode of the renderer to get
 * @return null|Doku_Renderer The renderer
 *
 * @author Christopher Smith <chris@jalakai.co.uk>
 */
function p_get_renderer($mode)
{
    global $conf;

    $name = empty($conf['renderer_' . $mode]) ? $mode : $conf['renderer_' . $mode];
    return RendererFactory::fromPlugins()->create((string)$mode, (string)$name);
}

/**
 * Gets the first heading from a file
 *
 * @param string $id dokuwiki page id
 * @param int $render rerender if first heading not known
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
function p_get_first_heading($id, $render = METADATA_RENDER_USING_SIMPLE_CACHE)
{
    return p_get_metadata(cleanID($id), 'title', $render);
}

/**
 * Wrapper for GeSHi Code Highlighter, provides caching of its output
 *
 * @param string $code source code to be highlighted
 * @param string $language language to provide highlighting
 * @param string $wrapper html element to wrap the returned highlighted text
 * @return string xhtml code
 *
 * @author Christopher Smith <chris@jalakai.co.uk>
 * @author Andreas Gohr <andi@splitbrain.org>
 */
function p_xhtml_cached_geshi($code, $language, $wrapper = 'pre', ?array $options = null)
{
    return CodeHighlighter::fromConfig()->highlight((string)$code, (string)$language, (string)$wrapper, $options);
}
