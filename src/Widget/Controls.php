<?php

namespace nonini\IcingaWeb2\Widget;

use ipl\Html\BaseHtmlElement;
use ipl\Html\Html;
use ipl\Html\HtmlDocument;
use ipl\Html\ValidHtml;

class Controls extends BaseHtmlElement
{
    protected $tag = 'div';
    protected $defaultAttributes = ['class' => 'controls'];
    protected $contentSeparator = "\n";

    private ?Tabs $tabs = null;
    private ?BaseHtmlElement $actions = null;
    private ?string $title = null;
    private $subTitle = null;
    private ?BaseHtmlElement $titleElement = null;

    /**
     * @param string|ValidHtml $title
     * @param string|ValidHtml|null $subTitle
     * @return $this
     */
    public function addTitle($title, $subTitle = null)
    {
        $this->title = $title;
        if ($subTitle !== null) {
            $this->subTitle = $subTitle;
        }

        return $this->setTitleElement($this->renderTitleElement());
    }

    public function setTitleElement(BaseHtmlElement $element): self
    {
        if ($this->titleElement !== null) {
            $this->remove($this->titleElement);
        }

        $this->titleElement = $element;
        $this->prepend($element);

        return $this;
    }

    public function getTitleElement(): ?BaseHtmlElement
    {
        return $this->titleElement;
    }

    public function getTabs(): Tabs
    {
        return $this->tabs ??= new Tabs();
    }

    public function setTabs(Tabs $tabs): self
    {
        $this->tabs = $tabs;
        return $this;
    }

    public function prependTabs(Tabs $tabs): self
    {
        if ($this->tabs === null) {
            $this->tabs = $tabs;
        } else {
            $current = $this->tabs->getTabs();
            $this->tabs = $tabs;
            foreach ($current as $name => $tab) {
                $this->tabs->add($name, $tab);
            }
        }

        return $this;
    }

    public function getActionBar(): BaseHtmlElement
    {
        if ($this->actions === null) {
            $this->setActionBar(new ActionBar());
        }

        return $this->actions;
    }

    public function setActionBar(BaseHtmlElement $actionBar): self
    {
        if ($this->actions !== null) {
            $this->remove($this->actions);
        }

        $this->actions = $actionBar;
        $this->add($actionBar);

        return $this;
    }

    protected function renderTitleElement(): BaseHtmlElement
    {
        $h1 = Html::tag('h1', null, $this->title);
        if ($this->subTitle) {
            $h1->setSeparator(' ')->add(
                Html::tag('small', null, $this->subTitle)
            );
        }

        return $h1;
    }

    public function renderContent(): string
    {
        if (null !== $this->tabs) {
            $this->prepend($this->tabs);
        }

        return parent::renderContent();
    }
}
