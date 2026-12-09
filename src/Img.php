<?php

namespace nonini\IcingaWeb2;

use Icinga\Web\Url as WebUrl;
use ipl\Html\Attribute;
use ipl\Html\BaseHtmlElement;

class Img extends BaseHtmlElement
{
    protected $tag = 'img';

    /** @var Url|string */
    protected $url;

    protected $defaultAttributes = array('alt' => '');

    protected function __construct()
    {
    }

    /**
     * @param WebUrl|string $url
     */
    public static function create($url, ?array $urlParams = null, ?array $attributes = null): Img
    {
        $img = new static();
        $img->setAttributes($attributes);
        $img->getAttributes()->registerAttributeCallback('src', array($img, 'getSrcAttribute'));
        $img->setUrl($url, $urlParams);
        return $img;
    }

    /**
     * @param WebUrl|string $url
     */
    public function setUrl($url, ?array $urlParams): void
    {
        if ($url instanceof WebUrl) { // Hint: Url is also a WebUrl
            if ($urlParams !== null) {
                $url->addParams($urlParams);
            }

            $this->url = $url;
        } else {
            if ($urlParams === null) {
                if (is_string($url) && substr($url, 0, 5) === 'data:') {
                    $this->url = $url;
                } else {
                    $this->url = Url::fromPath($url);
                }
            } else {
                $this->url = Url::fromPath($url, $urlParams);
            }
        }
    }

    public function getSrcAttribute(): Attribute
    {
        if (is_string($this->url)) {
            return new Attribute('src', $this->url);
        }

        return new Attribute('src', $this->getUrl()->getAbsoluteUrl('&'));
    }

    /**
     * @return Url|string
     */
    public function getUrl()
    {
        return $this->url;
    }
}
