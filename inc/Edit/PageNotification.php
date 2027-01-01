<?php

namespace dokuwiki\Edit;

use dokuwiki\Extension\Event;
use dokuwiki\Input\Input;
use dokuwiki\Subscriptions\PageSubscriptionSender;
use dokuwiki\Subscriptions\SubscriberManager;

/**
 * Mails about changed pages
 */
class PageNotification
{
    /**
     * Sends a notify mail on page change or registration
     *
     * @param string $id The changed page
     * @param string $who Who to notify (admin|subscribers|register)
     * @param int|string $rev Old page revision
     * @param string $summary What changed
     * @param boolean $minor Is this a minor edit?
     * @param string[] $replace Additional string substitutions, @KEY@ to be replaced by value
     * @param int|string $current_rev New page revision
     * @return bool
     *
     * @author Andreas Gohr <andi@splitbrain.org>
     */
    public static function send($id, $who, $rev = '', $summary = '', $minor = false, $replace = [], $current_rev = false)
    {
        global $conf;
        /* @var Input $INPUT */
        global $INPUT;

        // decide if there is something to do, eg. whom to mail
        if ($who == 'admin') {
            if (empty($conf['notify'])) return false; //notify enabled?
            $tpl = 'mailtext';
            $to = $conf['notify'];
        } elseif ($who == 'subscribers') {
            if (!actionOK('subscribe')) return false; //subscribers enabled?
            if ($conf['useacl'] && $INPUT->server->str('REMOTE_USER') && $minor) return false; //skip minors
            $data = ['id' => $id, 'addresslist' => '', 'self' => false, 'replacements' => $replace];
            Event::createAndTrigger(
                'COMMON_NOTIFY_ADDRESSLIST',
                $data,
                [new SubscriberManager(), 'notifyAddresses']
            );
            $to = $data['addresslist'];
            if (empty($to)) return false;
            $tpl = 'subscr_single';
        } else {
            return false; //just to be safe
        }

        // prepare content
        $subscription = new PageSubscriptionSender();
        return $subscription->sendPageDiff($to, $tpl, $id, $rev, $summary, $current_rev);
    }
}
