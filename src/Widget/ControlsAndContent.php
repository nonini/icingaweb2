<?php

namespace nonini\IcingaWeb2\Widget;

use ipl\Html\BaseHtmlElement;
use nonini\IcingaWeb2\Url;

interface ControlsAndContent
{
    public function controls(): Controls;

    public function tabs(): Tabs;

    public function actions(?BaseHtmlElement $actionBar = null): BaseHtmlElement;

    public function content(): Content;

    public function setTitle(string $title): self;

    public function addTitle(string $title): self;

    public function addSingleTab(string $title, $url = null, string $name = 'main'): self;

    public function url(): Url;

    public function getOriginalUrl(): Url;
}
