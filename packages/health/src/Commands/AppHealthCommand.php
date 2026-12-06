<?php declare(strict_types=1);

namespace Concept\Components\Health\Commands;

use Concept\Components\Health\Support\HealthRunner;
use Concept\Components\Health\Support\HealthStatus;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:health',
    description: 'Run application health checks (boot smoke)',
)]
final class AppHealthCommand extends Command
{
    private const string ARG_CHECK = 'check';
    private const string ARG_CHECK_DESCRIPTION = 'Optional check name (runs only that check)';
    private const string OPTION_STRICT = 'strict';
    private const string OPTION_STRICT_DESCRIPTION = 'Treat warnings as failures (exit 1)';
    private const string TITLE = 'App Health';
    private const string MSG_FAILED = 'Health check failed.';
    private const string MSG_WARNINGS = 'Health check completed with warnings.';
    private const string MSG_PASSED = 'Health check passed.';
    private const string LINE_OK = ' <info>[OK]</info>   %s %s';
    private const string LINE_WARNING = ' <comment>[WARNING]</comment> %s %s';
    private const string LINE_FAIL = ' <error>[FAIL]</error> %s %s';
    private const string LINE_SKIP = ' <fg=gray>[SKIP]</> %s %s';
    private const string LINE_DETAIL = '         • %s: %s';
    private const string SUMMARY = ' %d ok, %d warning, %d fail, %d skip';
    private const int NAME_PAD = 16;

    public function __construct(
        private readonly HealthRunner $runner,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(
                self::ARG_CHECK,
                InputArgument::OPTIONAL,
                self::ARG_CHECK_DESCRIPTION,
            )
            ->addOption(
                self::OPTION_STRICT,
                null,
                InputOption::VALUE_NONE,
                self::OPTION_STRICT_DESCRIPTION,
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title(self::TITLE);

        $checkName = $input->getArgument(self::ARG_CHECK);
        $checkName = is_string($checkName) && $checkName !== '' ? $checkName : null;
        $strict = (bool) $input->getOption(self::OPTION_STRICT);

        try {
            $report = $this->runner->run($checkName);
        } catch (InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $verbose = $output->isVerbose();

        foreach ($report->outcomes as $outcome) {
            $label = str_pad($outcome->name, self::NAME_PAD);
            $result = $outcome->result;

            match ($result->status) {
                HealthStatus::Ok => $io->writeln(sprintf(self::LINE_OK, $label, $result->message)),
                HealthStatus::Warning => $io->writeln(sprintf(self::LINE_WARNING, $label, $result->message)),
                HealthStatus::Fail => $io->writeln(sprintf(self::LINE_FAIL, $label, $result->message)),
                HealthStatus::Skip => $io->writeln(sprintf(self::LINE_SKIP, $label, $result->message)),
            };

            if (!$verbose || $result->details === []) {
                continue;
            }

            foreach ($result->details as $key => $value) {
                $io->writeln(sprintf(
                    self::LINE_DETAIL,
                    $key,
                    $value === null ? 'null' : (is_bool($value) ? ($value ? 'true' : 'false') : (string) $value),
                ));
            }
        }

        $counts = $report->counts();
        $io->newLine();
        $io->writeln(sprintf(
            self::SUMMARY,
            $counts[HealthStatus::Ok->value],
            $counts[HealthStatus::Warning->value],
            $counts[HealthStatus::Fail->value],
            $counts[HealthStatus::Skip->value],
        ));

        if (!$report->passed($strict)) {
            $io->error(self::MSG_FAILED);

            return Command::FAILURE;
        }

        if ($report->hasWarnings()) {
            $io->warning(self::MSG_WARNINGS);

            return Command::SUCCESS;
        }

        $io->success(self::MSG_PASSED);

        return Command::SUCCESS;
    }
}
