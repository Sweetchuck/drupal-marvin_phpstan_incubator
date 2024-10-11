<?php

declare(strict_types=1);

namespace Drush\Commands\marvin_phpstan_incubator;

use Consolidation\AnnotatedCommand\Hooks\HookManager;
use Drupal\marvin_incubator\CommandsBaseTrait;
use Drupal\marvin\Attributes as MarvinCLI;
use Drupal\marvin_incubator\Attributes as MarvinIncubatorCLI;
use Drush\Attributes as CLI;
use Drush\Boot\DrupalBootLevels;
use Drush\Commands\marvin_phpstan\PhpstanAnalyzeCommandsBase;
use Robo\Collection\CollectionBuilder;
use Symfony\Component\Console\Input\InputInterface;

class PhpstanAnalyzeCommands extends PhpstanAnalyzeCommandsBase {

  use CommandsBaseTrait;

  /**
   * @phpstan-return array<string, marvin-task-definition>
   *
   * @noinspection PhpUnused
   */
  #[CLI\Hook(
    type: HookManager::ON_EVENT,
    target: 'marvin:git-hook:pre-commit',
  )]
  public function onEventMarvinGitHookPreCommit(InputInterface $input): array {
    $package = $this->normalizeManagedDrupalExtensionName($input->getArgument('packagePath'));
    $packages = [
      $package['name'] => $package,
    ];

    return [
      'marvin.lint.phpcs' => [
        'weight' => -200,
        'task' => $this->cmdMarvinLintPhpstanExecute($packages),
      ],
    ];
  }

  /**
   * @phpstan-return array<string, marvin-task-definition>
   *
   * @noinspection PhpUnused
   */
  #[CLI\Hook(
    type: HookManager::ON_EVENT,
    target: 'marvin:lint',
  )]
  public function onEventMarvinLint(InputInterface $input): array {
    return [
      'marvin.lint.phpcs' => [
        'weight' => -200,
        'task' => $this->cmdMarvinLintPhpstanExecute($input->getArgument('packageNames')),
      ],
    ];
  }

  /**
   * @phpstan-param array<string, marvin-incubator-managed-drupal-extension> $packageNames
   */
  #[CLI\Command(name: 'marvin:lint:phpstan')]
  #[CLI\Help(
    description: 'Runs PHPStan analyze.',
  )]
  #[CLI\Bootstrap(level: DrupalBootLevels::NONE)]
  #[CLI\Argument(
    name: 'packageNames',
    description: 'Package names.',
  )]
  #[MarvinCLI\PreCommandInitLintReporters]
  #[MarvinIncubatorCLI\ValidatePackageNames(
    locators: [
      [
        'type' => 'argument',
        'name' => 'packageNames',
      ],
    ],
  )]
  public function cmdMarvinLintPhpstanExecute(array $packageNames): CollectionBuilder {
    $packages = array_intersect_key(
      $this->getManagedDrupalExtensions(),
      array_flip($packageNames),
    );

    $cb = $this->collectionBuilder();

    foreach ($packages as $package) {
      $cb->addTask($this->getTaskLintPhpstanAnalyzeExtension($package['path']));
    }

    return $cb;
  }

}
