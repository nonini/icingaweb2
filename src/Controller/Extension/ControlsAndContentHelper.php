<?php

namespace nonini\IcingaWeb2\Controller\Extension;

use ipl\Html\BaseHtmlElement;
use nonini\IcingaWeb2\Url;
use nonini\IcingaWeb2\Widget\Content;
use nonini\IcingaWeb2\Widget\Controls;
use nonini\IcingaWeb2\Widget\Tabs;

trait ControlsAndContentHelper
{
    private ?Controls $controls = null;
    private ?Content $content = null;
    private ?Url $url = null;
    private ?Url $originalUrl = null;

    protected ?string $title = null;

    /**
     * TODO: Not sure whether we need dedicated Content/Controls classes,
     *       a simple Container with a class name might suffice here
     */
    public function controls(): Controls
    {
        if ($this->controls === null) {
            $this->view->controls = $this->controls = new Controls();
        }

        return $this->controls;
    }

    public function tabs(?Tabs $tabs = null): Tabs
    {
        if ($tabs === null) {
            return $this->controls()->getTabs();
        } else {
            $this->controls()->setTabs($tabs);
            return $tabs;
        }
    }

    public function actions(?BaseHtmlElement $actionBar = null): BaseHtmlElement
    {
        if ($actionBar === null) {
            return $this->controls()->getActionBar();
        } else {
            $this->controls()->setActionBar($actionBar);
            return $actionBar;
        }
    }

    public function content(): Content
    {
        if ($this->content === null) {
            $this->view->content = $this->content = new Content();
        }

        return $this->content;
    }

    public function setTitle(string $title): self
    {
        $this->title = $this->makeTitle(func_get_args());
        return $this;
    }

    public function addTitle(string $title): self
    {
        $title = $this->makeTitle(func_get_args());
        $this->title = $title;
        $this->controls()->addTitle($title);

        return $this;
    }

    private function makeTitle($args)
    {
        $title = array_shift($args);

        if (empty($args)) {
            return $title;
        }

        return vsprintf($title, $args);
    }

    public function addSingleTab(string $title, $url = null, string $name = 'main'): self
    {
        if ($url === null) {
            $url = $this->url();
        }

        $this->tabs()->add($name, [
            'label' => $title,
            'url'   => $url,
        ])->activate($name);

        return $this;
    }

    public function url(): Url
    {
        if ($this->url === null) {
            $this->url = $this->getOriginalUrl();
        }

        return $this->url;
    }

    public function getOriginalUrl(): Url
    {
        if ($this->originalUrl === null) {
            $this->originalUrl = clone($this->getUrlFromRequest());
        }

        return clone($this->originalUrl);
    }

    protected function getUrlFromRequest(): Url
    {
        $request = $this->getRequest();
        $webUrl = $request->getUrl();

        return Url::fromPath($webUrl->getPath())->setParams($webUrl->getParams());
    }
}
