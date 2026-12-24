<?php

use dokuwiki\Action\Exception\ActionDisabledException;
use dokuwiki\Action\Exception\FatalException;
use dokuwiki\Extension\ActionPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Extension\EventHandler;
use dokuwiki\plugin\xmlsitemap\Mapper;
use dokuwiki\Utf8\PhpString;

/**
 * Generates the XML sitemap in the background and delivers it as doku.php?do=sitemap
 *
 * @license GPL 2 http://www.gnu.org/licenses/gpl-2.0.html
 */
class action_plugin_xmlsitemap extends ActionPlugin
{
    /** @inheritdoc */
    public function register(EventHandler $controller): void
    {
        // last, other plugins may still change or deny the action
        $controller->register_hook('ACTION_ACT_PREPROCESS', 'BEFORE', $this, 'handleAction', null, PHP_INT_MAX);
        // first, a new sitemap is the only task of the request
        $controller->register_hook('INDEXER_TASKS_RUN', 'AFTER', $this, 'handleTask', null, PHP_INT_MIN);
    }

    /**
     * Deliver the sitemap
     *
     * @param Event $event ACTION_ACT_PREPROCESS
     * @throws ActionDisabledException
     * @throws FatalException
     */
    public function handleAction(Event $event): void
    {
        global $conf;

        if ($event->data !== 'sitemap' || !$event->mayRunDefault()) {
            return;
        }
        if (!actionOK('sitemap')) {
            throw new ActionDisabledException();
        }
        if ($conf['sitemap'] < 1 || !is_numeric($conf['sitemap'])) {
            throw new FatalException('Sitemap generation is disabled', 404);
        }

        $sitemap = Mapper::getFilePath();
        if (!is_readable($sitemap)) {
            Mapper::generate();
        }
        if (!is_readable($sitemap)) {
            throw new FatalException('Could not read the sitemap file - bad permissions?');
        }

        $mime = Mapper::sitemapIsCompressed() ? 'application/x-gzip' : 'application/xml; charset=utf-8';
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename=' . PhpString::basename($sitemap));
        http_conditionalRequest((int)filemtime($sitemap));
        http_sendfile($sitemap);
        readfile($sitemap);
        exit;
    }

    /**
     * Rebuild an outdated sitemap
     *
     * @param Event $event INDEXER_TASKS_RUN
     */
    public function handleTask(Event $event): void
    {
        echo 'runSitemapper(): started' . NL;
        if (Mapper::generate()) {
            $event->stopPropagation();
        }
        echo 'runSitemapper(): finished' . NL;
    }
}
