<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\ai_content_strategy\Entity\RecommendationCategory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Updates an existing category.
 */
#[AsCommand(
  name: 'acs:category:update',
  description: '[YAML] Update an existing category.',
  aliases: ['acs-catu', 'acs:cat:update'],
)]
class CategoryUpdateCommand extends CategoryCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('id', InputArgument::REQUIRED, 'Category machine name')
      ->addOption('label', NULL, InputOption::VALUE_REQUIRED, 'New label')
      ->addOption('instructions', NULL, InputOption::VALUE_REQUIRED, 'New AI instructions')
      ->addOption('description', NULL, InputOption::VALUE_REQUIRED, 'New admin description')
      ->addOption('weight', NULL, InputOption::VALUE_REQUIRED, 'New weight')
      ->addOption('status', NULL, InputOption::VALUE_REQUIRED, 'Enabled (1) or disabled (0)')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Validate without updating')
      ->addUsages([
        'acs:category:update content_gaps --status=0',
        'acs:category:update trust_signals --weight=5',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $id = (string) $input->getArgument('id');
    $storage = $this->entityTypeManager->getStorage('recommendation_category');
    $category = $storage->load($id);

    if (!$category instanceof RecommendationCategory) {
      return $this->notFound('Category', $id, 'acs:category:list');
    }

    $label = $input->getOption('label');
    $changes = [];
    if ($label !== NULL && $label !== '') {
      $changes['label'] = $label;
    }
    if ($label !== NULL && $label === '') {
      return $this->error('Label cannot be empty.');
    }
    if ($input->getOption('instructions') !== NULL) {
      $changes['instructions'] = $input->getOption('instructions');
    }
    if ($input->getOption('description') !== NULL) {
      $changes['description'] = $input->getOption('description');
    }
    if ($input->getOption('weight') !== NULL) {
      $changes['weight'] = (int) $input->getOption('weight');
    }
    if ($input->getOption('status') !== NULL) {
      $changes['status'] = (bool) (int) $input->getOption('status');
    }

    if (empty($changes)) {
      return $this->noChanges();
    }

    if ($input->getOption('dry-run')) {
      return $this->success('Dry run: category would be updated.', [
        'dry_run' => TRUE,
        'changes' => $changes,
      ]);
    }

    try {
      foreach ($changes as $field => $value) {
        $category->set($field, $value);
      }
      $category->save();

      return $this->success('Category updated.', [
        'category' => [
          'id' => $category->id(),
          'label' => $category->label(),
          'status' => $category->status() ? 'enabled' : 'disabled',
          'weight' => $category->getWeight(),
        ],
      ]);
    }
    catch (\Exception $e) {
      return $this->error('Failed to update category.', [$e->getMessage()]);
    }
  }

}
