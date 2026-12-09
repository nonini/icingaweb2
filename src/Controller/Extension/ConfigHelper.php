<?php

namespace nonini\IcingaWeb2\Controller\Extension;

use Icinga\Application\Config;

trait ConfigHelper
{
    private ?Config $config = null;
    private array $configs = [];

    /**
     * @codingStandardsIgnoreStart
     */
    public function Config(?string $file = null): Config
    {
        // @codingStandardsIgnoreEnd
        if ($this->moduleName === null) {
            if ($file === null) {
                return Config::app();
            } else {
                return Config::app($file);
            }
        } else {
            return $this->getModuleConfig($file);
        }
    }

    public function getModuleConfig($file = null): Config
    {
        if ($file === null) {
            return $this->config ??= Config::module($this->getModuleName());
        }

        return $this->configs[$file] ??= Config::module($this->getModuleName(), $file);
    }
}
