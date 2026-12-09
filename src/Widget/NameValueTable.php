<?php

namespace nonini\IcingaWeb2\Widget;

use ipl\Html\HtmlElement;
use ipl\Html\Table;

class NameValueTable extends Table
{
    protected $defaultAttributes = ['class' => 'name-value-table'];

    public function __construct(?array $pairs)
    {
        if ($pairs !== null) {
            $this->addNameValuePairs($pairs);
        }
    }

    public function createNameValueRow($name, $value): HtmlElement
    {
        return $this::tr([$this::th($name), $this::td($value)]);
    }

    public function addNameValueRow($name, $value): self
    {
        return $this->add($this->createNameValueRow($name, $value));
    }

    public function addNameValuePairs($pairs): self
    {
        foreach ($pairs as $name => $value) {
            $this->addNameValueRow($name, $value);
        }

        return $this;
    }
}
