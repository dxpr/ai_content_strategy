<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Restores missing built-in categories to their shipped defaults.
 */
#[AsCommand(
  name: 'acs:category:reset',
  description: '[YAML] Restore missing built-in categories.',
  aliases: ['acs-catr', 'acs:cat:reset'],
)]
class CategoryResetCommand extends CategoryCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'List what would be restored without making changes')
      ->addUsages([
        'acs:category:reset',
        'acs:category:reset --dry-run',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $missing = $this->builtInCategoryManager->getMissing();

    if (empty($missing)) {
      return $this->success('All built-in categories are present.', ['missing' => 0]);
    }

    if ($input->getOption('dry-run')) {
      $items = array_map(fn($data) => ['id' => $data['id'], 'label' => $data['label']], $missing);
      return $this->success('Dry run: categories that would be restored.', [
        'dry_run' => TRUE,
        'missing' => $items,
      ]);
    }

    $restored = $this->builtInCategoryManager->restoreMissing();

    return $this->success(sprintf('Restored %d built-in categories.', $restored), [
      'restored' => $restored,
    ]);
  }

}
