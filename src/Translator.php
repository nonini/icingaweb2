<?php

namespace nonini\IcingaWeb2;

use nonini\Translation\TranslatorInterface;

class Translator implements TranslatorInterface
{
    private string $domain;

    public function __construct(string $domain)
    {
        $this->domain = $domain;
    }

    public function translate(string $string): string
    {
        $res = dgettext($this->domain, $string);
        if ($res === $string && $this->domain !== 'icinga') {
            return dgettext('icinga', $string);
        }

        return $res;
    }
}
