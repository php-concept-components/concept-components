<?php declare(strict_types=1);

namespace Concept\Components\DebugBar\Support;

use Concept\Extensions\Telemetry\Contracts\TelemetryItemInterface;
use Concept\Extensions\Telemetry\TelemetryCollector;
use DebugBar\DataCollector\DataCollector;
use DebugBar\DataCollector\Renderable;

final class DatabaseDataCollector extends DataCollector implements Renderable
{
    use DataFormatterTrait;

    private const string NAME = 'database';

    public function __construct(
        private readonly TelemetryCollector $telemetryCollector,
    ) {}

    public function getName(): string
    {
        return self::NAME;
    }

    public function collect(): array
    {
        $statements = [];
        $totalTime = 0.0;
        $queries = $this->telemetryCollector->items(TelemetryEvent::DB_QUERY_EXECUTED);

        foreach ($queries as $item) {
            /** @var TelemetryItemInterface $item */
            $context = $item->getContext();
            $time = is_numeric($context[TelemetryKey::TIME] ?? null)
                ? (float) $context[TelemetryKey::TIME]
                : 0.0;
            $sql = $this->getContextAttribute($item, TelemetryKey::SQL);
            $raw = $this->getContextAttribute($item, TelemetryKey::RAW);
            $connection = $this->getContextAttribute($item, TelemetryKey::CONNECTION);
            $bindings = $context[TelemetryKey::BINDINGS] ?? [];

            $statements[] = [
                'sql' => $sql,
                'backtrace' => [$raw],
                'duration' => $time / 1000,
                'duration_str' => $this->formatMilliseconds($time),
                'params' => is_array($bindings) ? $bindings : [],
                'connection' => $connection,
            ];
            $totalTime += $time;
        }

        return [
            'nb_statements' => count($queries),
            'nb_failed_statements' => 0,
            'accumulated_duration' => $totalTime / 1000,
            'accumulated_duration_str' => $this->formatMilliseconds($totalTime),
            'statements' => $statements,
        ];
    }

    /**
     * @return array<string, array{icon?: string, widget?: string, map?: string, default?: mixed}>
     */
    public function getWidgets(): array
    {
        return [
            self::NAME => [
                'icon' => 'database',
                'widget' => 'PhpDebugBar.Widgets.SQLQueriesWidget',
                'map' => self::NAME,
                'default' => '[]',
            ],
            self::NAME . ':badge' => [
                'map' => self::NAME . '.nb_statements',
                'default' => 0,
            ],
        ];
    }
}
