<?php

namespace nonini\IcingaWeb2\Controller\Extension;

use InvalidArgumentException;

trait AutoRefreshHelper
{
    private ?int $autorefreshInterval = null;

    public function setAutorefreshInterval(?int $interval): self
    {
        if ($interval === null) {
            $this->disableAutoRefresh();
        } elseif ($interval >= 1) {
            $this->autorefreshInterval = $interval;
            $this->layout->autorefreshInterval = $interval;
        } else {
            throw new InvalidArgumentException('Setting autorefresh interval smaller than 1 second is not allowed');
        }

        return $this;
    }

    public function disableAutoRefresh(): self
    {
        $this->autorefreshInterval = null;
        $this->layout->autorefreshInterval = null;
        return $this;
    }
}
