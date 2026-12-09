<?php

namespace nonini\IcingaWeb2;

use InvalidArgumentException;

final class IconHelper
{
    /** @var array<string, string> */
    private array $icons = [
        'minus'              => 'e806',
        'trash'              => 'e846',
        'plus'               => 'e805',
        'cancel'             => 'e804',
        'help'               => 'e85b',
        'angle-double-right' => 'e87b',
        'up-big'             => 'e825',
        'down-big'           => 'e828',
        'down-open'          => 'e821',
    ];

    private static IconHelper $instance;
    /** @var array<string, string> */
    private array $mappedUtf8Icons;
    /** @var array<string, string> */
    private array $reversedUtf8Icons;

    public function __construct()
    {
        $this->prepareIconMappings();
    }

    public static function instance(): IconHelper
    {
        return self::$instance ??= new IconHelper();
    }

    public function characterIconName(string $character): string
    {
        if (array_key_exists($character, $this->reversedUtf8Icons)) {
            return $this->reversedUtf8Icons[$character];
        } else {
            throw new InvalidArgumentException('There is no mapping for the given character');
        }
    }

    protected function hexToCharacter(string $hex): string
    {
        $result = json_decode('"\u' . $hex . '"');
        assert(is_string($result));

        return $result;
    }

    public function iconCharacter(string $name): string
    {
        if (array_key_exists($name, $this->mappedUtf8Icons)) {
            return $this->mappedUtf8Icons[$name];
        } else {
            return $this->mappedUtf8Icons['help'];
        }
    }

    protected function prepareIconMappings(): void
    {
        $this->mappedUtf8Icons = [];
        $this->reversedUtf8Icons = [];
        foreach ($this->icons as $name => $hex) {
            $character = $this->hexToCharacter($hex);
            $this->mappedUtf8Icons[$name] = $character;
            $this->reversedUtf8Icons[$character] = $name;
        }
    }
}
