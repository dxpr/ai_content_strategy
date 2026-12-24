<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Creates a new recommendation category.
 */
#[AsCommand(
  name: 'acs:category:create',
  description: '[YAML] Create a new recommendation category.',
  aliases: ['acs-catc', 'acs:cat:create'],
)]
class CategoryCreateCommand extends CategoryCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('id', InputArgument::REQUIRED, 'Machine name for the category')
      ->addArgument('label', InputArgument::REQUIRED, 'Human-readable label')
      ->addOption('instructions', NULL, InputOption::VALUE_REQUIRED, 'AI instructions for this category', '')
      ->addOption('description', NULL, InputOption::VALUE_REQUIRED, 'Admin description', '')
      ->addOption('weight', NULL, InputOption::VALUE_REQUIRED, 'Display weight (default 0)', 0)
      ->addOption('status', NULL, InputOption::VALUE_REQUIRED, 'Enabled (1) or disabled (0), default 1', 1)
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Validate without creating')
      ->addUsages([
        'acs:category:create seasonal "Seasonal Content" --instructions="Identify seasonal opportunities"',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $id = (string) $input->getArgument('id');
    $label = (string) $input->getArgument('label');

    // Validate ID format.
    if (!preg_match('/^[a-z][a-z0-9_]*$/', $id)) {
      return $this->error('Invalid ID format.', ['ID must contain only lowercase letters, numbers, and underscores, and start with a letter.']);
    }

    // Check if already exists.
    $storage = $this->entityTypeManager->getStorage('recommendation_category');
    if ($storage->load($id)) {
      return $this->error(sprintf('Category "%s" already exists.', $id), ['Use acs:category:update to modify it.']);
    }

    if ($input->getOption('dry-run')) {
      return $this->success('Dry run: category would be created.', [
        'dry_run' => TRUE,
        'category' => [
          'id' => $id,
          'label' => $label,
          'status' => (int) $input->getOption('status') ? 'enabled' : 'disabled',
        ],
      ]);
    }

    try {
      /** @var \Drupal\ai_content_strategy\Entity\RecommendationCategory $category */
      $category = $storage->create([
        'id' => $id,
        'label' => $label,
        'instructions' => $input->getOption('instructions'),
        'description' => $input->getOption('description'),
        'weight' => (int) $input->getOption('weight'),
        'status' => (bool) (int) $input->getOption('status'),
      ]);
      $category->save();

      return $this->success('Category created.', [
        'category' => [
          'id' => $category->id(),
          'label' => $category->label(),
          'status' => $category->status() ? 'enabled' : 'disabled',
        ],
      ]);
    }
    catch (\Exception $e) {
      return $this->error('Failed to create category.', [$e->getMessage()]);
    }
  }

}
