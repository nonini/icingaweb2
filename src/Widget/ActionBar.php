<?php

namespace nonini\IcingaWeb2\Widget;

use ipl\Html\BaseHtmlElement;

class ActionBar extends BaseHtmlElement
{
    protected $tag = 'div';
    protected $defaultAttributes = ['class' => 'nonini-action-bar'];
    protected $contentSeparator = ' ';

    public function setBaseTarget(string $target): ActionBar
    {
        $this->getAttributes()->set('data-base-target', $target);
        return $this;
    }
}
