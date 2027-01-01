<?php

namespace dokuwiki\Info;

/**
 * State of the current media file for the global $INFO
 */
class MediaInfo
{
    public function __construct(
        private readonly UserInfo $user,
        private readonly string $namespace,
        private readonly ?string $image
    ) {
    }

    public static function fromRequest(): self
    {
        global $NS, $IMG;

        return new self(UserInfo::fromRequest(), (string)$NS, $IMG);
    }

    /**
     * Return information about the current media item as an associative array.
     *
     * @return array with info about current media item
     */
    public function get()
    {
        $info = $this->user->get("$this->namespace:*");
        $info['image'] = $this->image;

        return $info;
    }
}
