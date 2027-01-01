<?php

namespace dokuwiki\Link;

use Doku_Renderer_xhtml;
use dokuwiki\Auth\User;
use dokuwiki\Extension\AuthPlugin;
use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;
use dokuwiki\MailUtils;
use dokuwiki\Text\Strings;

/**
 * Name of a user with a link
 */
class UserLink
{
    /**
     * Return the users real name or e-mail address for use
     * in page footer and recent changes pages
     *
     * @param string|null $username or null when currently logged-in user should be used
     * @param bool $textonly true returns only plain text, true allows returning html
     * @return string html or plain text(not escaped) of formatted user name
     *
     * @author Andy Webber <dokuwiki AT andywebber DOT com>
     */
    public static function getEditor($username, $textonly = false)
    {
        return self::get($username, $textonly);
    }

    /**
     * Returns users realname w/o link
     *
     * @param string|null $username or null when currently logged-in user should be used
     * @param bool $textonly true returns only plain text, true allows returning html
     * @return string html or plain text(not escaped) of formatted user name
     *
     * @triggers COMMON_USER_LINK
     */
    public static function get($username = null, $textonly = false)
    {
        global $conf, $INFO;
        /** @var AuthPlugin $auth */
        global $auth;
        /** @var Input $INPUT */
        global $INPUT;

        // prepare initial event data
        $data = [
            'username' => $username, // the unique user name
            'name' => '',
            'link' => [
                //setting 'link' to false disables linking
                'target' => '',
                'pre' => '',
                'suf' => '',
                'style' => '',
                'more' => '',
                'url' => '',
                'title' => '',
                'class' => '',
            ],
            'userlink' => '', // formatted user name as will be returned
            'textonly' => $textonly,
        ];
        if ($username === null) {
            $data['username'] = $username = $INPUT->server->str('REMOTE_USER');
            if ($textonly) {
                $data['name'] = $INFO['userinfo']['name'] . ' (' . $INPUT->server->str('REMOTE_USER') . ')';
            } else {
                $data['name'] = '<bdi>' . Strings::escape($INFO['userinfo']['name']) . '</bdi> ' .
                    '(<bdi>' . Strings::escape($INPUT->server->str('REMOTE_USER')) . '</bdi>)';
            }
        }

        $evt = new Event('COMMON_USER_LINK', $data);
        if ($evt->advise_before(true)) {
            if (empty($data['name'])) {
                if ($auth instanceof AuthPlugin) {
                    $info = User::load($username);
                }
                if ($conf['showuseras'] != 'loginname' && isset($info)) {
                    switch ($conf['showuseras']) {
                        case 'username':
                        case 'username_link':
                            $data['name'] = $textonly ? $info->getFullName() : Strings::escape($info->getFullName());
                            break;
                        case 'email':
                        case 'email_link':
                            $data['name'] = MailUtils::obfuscate($info->getMail());
                            break;
                    }
                } else {
                    $data['name'] = $textonly ? $data['username'] : Strings::escape($data['username']);
                }
            }

            /** @var Doku_Renderer_xhtml $xhtml_renderer */
            static $xhtml_renderer = null;

            if (!$data['textonly'] && empty($data['link']['url'])) {
                if (in_array($conf['showuseras'], ['email_link', 'username_link'])) {
                    if (!isset($info) && $auth instanceof AuthPlugin) {
                        $info = User::load($username);
                    }
                    if (isset($info)) {
                        if ($conf['showuseras'] == 'email_link') {
                            $data['link']['url'] = 'mailto:' . MailUtils::obfuscateUrl($info->getMail());
                        } else {
                            if (is_null($xhtml_renderer)) {
                                $xhtml_renderer = p_get_renderer('xhtml');
                            }
                            if ($xhtml_renderer->interwiki === []) {
                                $xhtml_renderer->interwiki = getInterwiki();
                            }
                            $shortcut = 'user';
                            $exists = null;
                            $data['link']['url'] = $xhtml_renderer->_resolveInterWiki($shortcut, $username, $exists);
                            $data['link']['class'] .= ' interwiki iw_user';
                            if ($exists !== null) {
                                if ($exists) {
                                    $data['link']['class'] .= ' wikilink1';
                                } else {
                                    $data['link']['class'] .= ' wikilink2';
                                    $data['link']['rel'] = 'nofollow';
                                }
                            }
                        }
                    } else {
                        $data['textonly'] = true;
                    }
                } else {
                    $data['textonly'] = true;
                }
            }

            if ($data['textonly']) {
                $data['userlink'] = $data['name'];
            } else {
                $data['link']['name'] = $data['name'];
                if (is_null($xhtml_renderer)) {
                    $xhtml_renderer = p_get_renderer('xhtml');
                }
                $data['userlink'] = $xhtml_renderer->_formatLink($data['link']);
            }
        }
        $evt->advise_after();
        unset($evt);

        return $data['userlink'];
    }
}
