<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\ai_content_strategy\Entity\RecommendationCategory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Deletes a category.
 */
#[AsCommand(
  name: 'acs:category:delete',
  description: '[YAML] Delete a category.',
  aliases: ['acs-catd', 'acs:cat:delete'],
)]
class CategoryDeleteCommand extends CategoryCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('id', InputArgument::REQUIRED, 'Category machine name')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Validate without deleting')
      ->addUsages(['acs:category:delete seasonal']);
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

    if ($category->isLocked()) {
      return $this->error(sprintf('The "%s" category is built-in and cannot be deleted.', $category->label()), ['Use acs:category:update --status=0 to disable it instead.']);
    }

    if ($input->getOption('dry-run')) {
      return $this->success('Dry run: category would be deleted.', [
        'dry_run' => TRUE,
        'category' => ['id' => $id, 'label' => $category->label()],
      ]);
    }

    try {
      $label = $category->label();
      $category->delete();
      return $this->success('Category deleted.', [
        'deleted' => ['id' => $id, 'label' => $label],
      ]);
    }
    catch (\Exception $e) {
      return $this->error('Failed to delete category.', [$e->getMessage()]);
    }
  }

}
