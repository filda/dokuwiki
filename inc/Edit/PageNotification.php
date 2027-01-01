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
    public function __construct(
        private readonly string $recipients,
        private readonly bool $useAcl,
        private readonly string $user
    ) {
    }

    public static function fromRequest(): self
    {
        /** @var Input $INPUT */
        global $conf, $INPUT;

        return new self($conf['notify'], (bool)$conf['useacl'], $INPUT->server->str('REMOTE_USER'));
    }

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
    public function send($id, $who, $rev = '', $summary = '', $minor = false, $replace = [], $current_rev = false)
    {
        // decide if there is something to do, eg. whom to mail
        if ($who == 'admin') {
            if (empty($this->recipients)) return false; //notify enabled?
            $tpl = 'mailtext';
            $to = $this->recipients;
        } elseif ($who == 'subscribers') {
            if (!actionOK('subscribe')) return false; //subscribers enabled?
            if ($this->useAcl && $this->user && $minor) return false; //skip minors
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
