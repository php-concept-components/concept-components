<?php declare(strict_types=1);

namespace Concept\Components\Health\Checks;

use Concept\Components\Health\Contracts\HealthCheckInterface;
use Concept\Components\Health\Support\HealthResult;
use Concept\Extensions\Components\ComponentRegistry;
use Concept\Extensions\Components\Contracts\ComponentInterface;

final class ComponentsPresentCheck implements HealthCheckInterface
{
    private const string NAME = 'components';
    private const string MSG_NONE = 'no components registered';
    private const string MSG_OK = '%d component(s)';
    private const string NAMES_SEPARATOR = ', ';
    private const string DETAIL_COUNT = 'Count';
    private const string DETAIL_LIST = 'List';

    public function __construct(
        private readonly ComponentRegistry $registry,
    ) {}

    public function name(): string
    {
        return self::NAME;
    }

    public function run(): HealthResult
    {
        $names = array_map(
            static fn(ComponentInterface $component): string => $component->name(),
            $this->registry->all(),
        );

        sort($names);

        $details = [
            self::DETAIL_COUNT => count($names),
            self::DETAIL_LIST => implode(self::NAMES_SEPARATOR, $names),
        ];

        if ($names === []) {
            return HealthResult::warning(self::MSG_NONE, $details);
        }

        return HealthResult::ok(
            sprintf(self::MSG_OK, count($names)),
            $details,
        );
    }
}
