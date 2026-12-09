<?php

namespace nonini\IcingaWeb2;

use Icinga\Web\Url as WebUrl;
use ipl\Html\Attribute;
use ipl\Html\BaseHtmlElement;
use ipl\Html\ValidHtml;

class Link extends BaseHtmlElement
{
    protected $tag = 'a';

    protected WebUrl $url;

    /**
     * Link constructor.
     * @param $content
     * @param $url
     * @param null $urlParams
     * @param array|null $attributes
     */
    public function __construct($content, $url, $urlParams = null, ?array $attributes = null)
    {
        $this->setContent($content);
        $this->setAttributes($attributes);
        $this->getAttributes()->registerAttributeCallback('href', array($this, 'getHrefAttribute'));
        $this->setUrl($url, $urlParams);
    }

    /**
     * @param ValidHtml|array|string $content
     * @param WebUrl|string $url
     */
    public static function create($content, $url, ?array $urlParams = null, ?array $attributes = null): Link
    {
        return new static($content, $url, $urlParams, $attributes);
    }

    /**
     * @param WebUrl|string $url
     * @param ?array $urlParams
     */
    public function setUrl($url, ?array $urlParams = null): void
    {
        if ($url instanceof WebUrl) { // Hint: Url is also a WebUrl
            if ($urlParams !== null) {
                $url->addParams($urlParams);
            }

            $this->url = $url;
        } else {
            if ($urlParams === null) {
                $this->url = Url::fromPath($url);
            } else {
                $this->url = Url::fromPath($url, $urlParams);
            }
        }
    }

    public function getHrefAttribute(): Attribute
    {
        return new Attribute('href', $this->getUrl()->getAbsoluteUrl('&'));
    }

    public function getUrl(): WebUrl
    {
        // TODO: What if null? #?
        return $this->url;
    }
}
