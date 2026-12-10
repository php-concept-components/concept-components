<?php declare(strict_types=1);

namespace Concept\Components\DebugBar\Support;

use DebugBar\DataCollector\DataCollectorInterface;
use DebugBar\DebugBar;

final class CustomDebugBar extends DebugBar
{
    /**
     * @param iterable<DataCollectorInterface> $collectors
     */
    public function __construct(iterable $collectors)
    {
        foreach ($collectors as $collector) {
            $this->addCollector($collector);
        }
    }
}
