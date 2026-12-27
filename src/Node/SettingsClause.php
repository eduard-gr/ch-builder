<?php

declare(strict_types=1);

namespace Trackpoint\ClickHouseBuilder\Node;

use Trackpoint\ClickHouseBuilder\Node\Expression\Constant;

/**
 * SETTINGS name = value, ...
 *
 * @extends NodeList<Setting>
 */
class SettingsClause extends NodeList
{
    protected static function allowedElementClasses(): array
    {
        return [Setting::class];
    }

    /**
     * Sets a setting; one with the same name is replaced. A PHP value becomes a literal.
     *
     * @return $this
     */
    public function set(string $name, mixed $value): static
    {
        $setting = new Setting($name, Constant::fromValue($value));
        foreach ($this->offsets as $offset => $present) {
            if ($present->name === $name) {
                $this[$offset] = $setting;

                return $this;
            }
        }
        $this[] = $setting;

        return $this;
    }
}
