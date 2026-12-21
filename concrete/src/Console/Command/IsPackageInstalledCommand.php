<?php

declare(strict_types=1);

namespace Concrete\Core\Console\Command;

use Concrete\Core\Console\Command;
use Concrete\Core\Package\PackageService;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

defined('C5_EXECUTE') or die('Access Denied.');

class IsPackageInstalledCommand extends Command
{
    private const PACKAGE_IS_INSTALLED = self::SUCCESS;

    private const PACKAGE_IS_NOT_INSTALLED = self::FAILURE;

    protected function configure()
    {
        $installedExitCode = self::PACKAGE_IS_INSTALLED;
        $notInstalledExitCode = self::PACKAGE_IS_NOT_INSTALLED;
        $this
            ->setName('concrete:package:installed')
            ->setDescription('Check if a package is installed')
            ->addEnvOption()
            ->addArgument('package', InputArgument::REQUIRED, 'The handle of the package to be checked')
            ->setHelp(
                <<<EOT
                This command prints out if a package is installed (unless the --quiet option is specified),
                and sets the following return codes:

                  {$installedExitCode} the package is installed
                  {$notInstalledExitCode} the package is not installed, or errors occurred
                EOT
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output)
    {
        $pkgHandle = $input->getArgument('package');
        $pkg = app(PackageService::class)->getByHandle($pkgHandle);
        if ($pkg === null || !$pkg->isPackageInstalled()) {
            $output->writeln(sprintf('The package %s is not installed', $pkgHandle));

            return self::PACKAGE_IS_NOT_INSTALLED;
        }
        $output->writeln(sprintf('The package %s (%s) is installed', $pkg->getPackageHandle(), $pkg->getPackageName()));

        return self::PACKAGE_IS_INSTALLED;
    }
}
