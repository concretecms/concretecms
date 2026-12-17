<?php

declare(strict_types=1);

namespace Concrete\Core\Console\Command;

use Concrete\Core\Console\Command;
use Concrete\Core\Package\BrokenPackage;
use Concrete\Core\Package\PackageService;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

defined('C5_EXECUTE') or die('Access Denied.');

class ListPackagesCommand extends Command
{
    private const WHICH_ALL = 'all';

    private const WHICH_INSTALLED = 'installed';

    private const WHICH_INSTALLABLE = 'installable';

    private const WHICH_UPGRADABLE = 'upgradable';

    private const FORMAT_TABLE = 'table';

    private const FORMAT_HANDLES = 'handles';

    private const FORMAT_JSON = 'json';

    protected function configure()
    {
        $okExitCode = static::SUCCESS;
        $errExitCode = static::FAILURE;
        $this
            ->setName('concrete:package:list')
            ->setDescription('List the installed and/or the installable packages')
            ->addEnvOption()
            ->addOption('which', 'w', InputOption::VALUE_REQUIRED, 'The packages to be listed: ' . implode(', ', $this->getWhichValues()), self::WHICH_INSTALLED)
            ->addOption('format', 'f', InputOption::VALUE_REQUIRED, 'The output format: ' . implode(', ', $this->getFormatValues()), self::FORMAT_TABLE)
            ->addOption('ignore-broken', null, InputOption::VALUE_NONE, 'Skip the packages whose controller cannot be loaded, instead of failing')
            ->setHelp(
                <<<EOT
                The installable packages are the ones available in the packages directory that are not installed.
                The upgradable packages are the installed ones whose code has a version newer than the installed one.
                The installed packages whose controller cannot be loaded are listed (with --ignore-broken), but they are never upgradable.

                Returns codes:
                  {$okExitCode} operation completed successfully
                  {$errExitCode} errors occurred
                EOT
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $which = $input->getOption('which');
        if (!in_array($which, $this->getWhichValues(), true)) {
            throw new InvalidOptionException(sprintf('Invalid value of the --which option. Valid values are: %s', implode(', ', $this->getWhichValues())));
        }
        $format = $input->getOption('format');
        if (!in_array($format, $this->getFormatValues(), true)) {
            throw new InvalidOptionException(sprintf('Invalid value of the --format option. Valid values are: %s', implode(', ', $this->getFormatValues())));
        }
        $packages = $this->getPackages($which, (bool) $input->getOption('ignore-broken'));
        switch ($format) {
            case self::FORMAT_HANDLES:
                foreach ($packages as $package) {
                    $output->writeln($package['handle'], OutputInterface::OUTPUT_RAW);
                }
                break;
            case self::FORMAT_JSON:
                $output->writeln(json_encode($packages, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), OutputInterface::OUTPUT_RAW);
                break;
            default:
                $this->outputTable($output, $packages, $which === self::WHICH_ALL, $which !== self::WHICH_INSTALLABLE);
                break;
        }

        return static::SUCCESS;
    }

    /**
     * @return string[]
     */
    protected function getWhichValues(): array
    {
        return [self::WHICH_INSTALLED, self::WHICH_INSTALLABLE, self::WHICH_UPGRADABLE, self::WHICH_ALL];
    }

    /**
     * @return string[]
     */
    protected function getFormatValues(): array
    {
        return [self::FORMAT_TABLE, self::FORMAT_HANDLES, self::FORMAT_JSON];
    }

    /**
     * @throws \Exception if some packages are broken and $ignoreBroken is false
     *
     * @return array[] array keys: handle, name, version, installed, upgradableTo (only for installed packages: empty string if up to date, NULL if broken)
     */
    protected function getPackages(string $which, bool $ignoreBroken): array
    {
        $packageService = app(PackageService::class);
        $result = [];
        $brokenHandles = [];
        if ($which === self::WHICH_ALL || $which === self::WHICH_INSTALLED || $which === self::WHICH_UPGRADABLE) {
            foreach ($packageService->getInstalledList() as $package) {
                $handle = (string) $package->getPackageHandle();
                $version = (string) $package->getPackageVersion();
                $controller = $packageService->getClass($handle);
                if ($controller instanceof BrokenPackage) {
                    $brokenHandles[] = $handle;
                    $upgradableTo = null;
                } else {
                    $codeVersion = (string) $controller->getPackageVersion();
                    $upgradableTo = version_compare($codeVersion, $version, '>') ? $codeVersion : '';
                }
                if ($which === self::WHICH_UPGRADABLE && (string) $upgradableTo === '') {
                    continue;
                }
                $result[] = [
                    'handle' => $handle,
                    'name' => (string) $package->getPackageName(),
                    'version' => $version,
                    'installed' => true,
                    'upgradableTo' => $upgradableTo,
                ];
            }
        }
        if ($which === self::WHICH_ALL || $which === self::WHICH_INSTALLABLE) {
            foreach ($packageService->getAvailablePackages(true) as $package) {
                if ($package instanceof BrokenPackage) {
                    $brokenHandles[] = (string) $package->getPackageHandle();
                    continue;
                }
                $result[] = [
                    'handle' => (string) $package->getPackageHandle(),
                    'name' => (string) $package->getPackageName(),
                    'version' => (string) $package->getPackageVersion(),
                    'installed' => false,
                ];
            }
        }
        if ($brokenHandles !== [] && !$ignoreBroken) {
            throw new \Exception(sprintf("The controller of these packages can't be loaded: %s\nUse the --ignore-broken option to skip them.", implode(', ', $brokenHandles)));
        }
        usort($result, static function (array $a, array $b): int {
            return strcasecmp($a['handle'], $b['handle']);
        });

        return $result;
    }

    protected function outputTable(OutputInterface $output, array $packages, bool $showInstalled, bool $showUpgradable): void
    {
        $table = new Table($output);
        $headers = ['Handle', 'Name', 'Version'];
        if ($showInstalled) {
            $headers[] = 'Installed';
        }
        if ($showUpgradable) {
            $headers[] = 'Upgradable';
        }
        $table->setHeaders($headers);
        foreach ($packages as $package) {
            $row = [$package['handle'], $package['name'], $package['version']];
            if ($showInstalled) {
                $row[] = $package['installed'] ? 'yes' : 'no';
            }
            if ($showUpgradable) {
                $upgradableTo = $package['upgradableTo'] ?? null;
                if ($upgradableTo === null) {
                    $row[] = '';
                } else {
                    $row[] = $upgradableTo === '' ? 'no' : "yes ({$upgradableTo})";
                }
            }
            $table->addRow(array_map([OutputFormatter::class, 'escape'], $row));
        }
        $table->render();
    }
}
