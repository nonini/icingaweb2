<?php

namespace nonini\IcingaWeb2;

use Icinga\Web\Request;
use RuntimeException;

class FakeRequest extends Request
{
    private static ?Url $baseUrl = null;

    public static function setConfiguredBaseUrl(Url $url): void
    {
        self::$baseUrl = $url;
    }

    public function setUrl(Url $url): self
    {
        $this->url = $url;
        return $this;
    }

    public function getBaseUrl($raw = false): Url
    {
        if (self::$baseUrl === null) {
            throw new RuntimeException('Cannot determine base URL on CLI if not configured');
        } else {
            return self::$baseUrl;
        }
    }
}
