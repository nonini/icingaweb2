<?php

namespace nonini\IcingaWeb2;

use ipl\Html\BaseHtmlElement;

class Icon extends BaseHtmlElement
{
    protected $tag = 'i';

    public function __construct($name, $attributes = null)
    {
        $this->setAttributes($attributes);
        $this->getAttributes()->add('class', array('icon', 'icon-' . $name));
    }

    public static function create(string $name, ?array $attributes = null): Icon
    {
        return new static($name, $attributes);
    }
}
