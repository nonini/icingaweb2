<?php

namespace nonini\IcingaWeb2\Exception;

use Exception;
use ipl\Html\ValidHtml;

class NiceError extends Exception
{
    /** @readonly  */
    public string $tabLabel;
    /** @readonly  */
    public ValidHtml $html;

    public function __construct(string $tabLabel, ValidHtml $html)
    {
        $this->tabLabel = $tabLabel;
        $this->html = $html;
        parent::__construct('Nice error');
    }
}
