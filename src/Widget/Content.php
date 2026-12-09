<?php

namespace nonini\IcingaWeb2\Widget;

use ipl\Html\BaseHtmlElement;

class Content extends BaseHtmlElement
{
    protected $tag = 'div';
    protected $defaultAttributes = ['class' => 'content'];
    protected $contentSeparator = "\n";
}
