<?php

namespace nonini\IcingaWeb2\Table\Extension;

use nonini\IcingaWeb2\Url;
use nonini\IcingaWeb2\Widget\Controls;
use ipl\Html\BaseHtmlElement;
use ipl\Html\Html;

trait QuickSearch
{
    private ?BaseHtmlElement $quickSearchForm = null;

    public function getQuickSearch(BaseHtmlElement $parent, Url $url)
    {
        $this->requireQuickSearchForm($parent, $url);
        return $url->getParam('q');
    }

    private function requireQuickSearchForm(BaseHtmlElement $parent, Url $url)
    {
        $this->quickSearchForm ??= $this->buildQuickSearchForm($parent, $url);
    }

    private function buildQuickSearchForm(BaseHtmlElement $parent, Url $url): BaseHtmlElement
    {
        $search = $url->getParam('q');

        $form = Html::tag('form', [
            'action' => $url->without(array('q', 'page', 'modifyFilter'))->getAbsoluteUrl(),
            'class'  => ['gipfl-quicksearch'],
            'method' => 'GET'
        ]);

        $form->add(
            Html::tag('input', [
                'type' => 'text',
                'name' => 'q',
                'title' => $this->translate('Search is simple! Try to combine multiple words'),
                'value' => $search,
                'placeholder' => $this->translate('Search...'),
                'class' => 'search'
            ])
        );

        $this->addQuickSearchToControls($parent, $form);

        return $form;
    }

    protected function addQuickSearchToControls(BaseHtmlElement $parent, BaseHtmlElement $form): void
    {
        if ($parent instanceof Controls) {
            $title = $parent->getTitleElement();
            if ($title === null) {
                $parent->prepend($form);
            } else {
                $input = $form->getFirst('input');
                $form->remove($input);
                $title->add($input);
                $form->add($title);
                $parent->setTitleElement($form);
            }
        } else {
            $parent->prepend($form);
        }
    }
}
