<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\ai_content_strategy\Entity\RecommendationCategory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Lists all recommendation categories.
 */
#[AsCommand(
  name: 'acs:category:list',
  description: '[YAML] List all categories with status, weight, and instruction preview.',
  aliases: ['acs-catl', 'acs:cat:list'],
)]
class CategoryListCommand extends CategoryCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addUsages(['acs:category:list']);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $storage = $this->entityTypeManager->getStorage('recommendation_category');
    /** @var \Drupal\ai_content_strategy\Entity\RecommendationCategory[] $categories */
    $categories = $storage->loadMultiple();

    if (empty($categories)) {
      return $this->error('No categories found.');
    }

    // Sort by weight.
    uasort($categories, static fn(RecommendationCategory $a, RecommendationCategory $b): int => $a->getWeight() <=> $b->getWeight());

    $items = [];
    foreach ($categories as $category) {
      $instructions = $category->getInstructions();
      $items[] = [
        'id' => $category->id(),
        'label' => $category->label(),
        'status' => $category->status() ? 'enabled' : 'disabled',
        'locked' => $category->isLocked() ? 'yes' : 'no',
        'weight' => $category->getWeight(),
        'instructions' => strlen($instructions) > 80 ? substr($instructions, 0, 80) . '...' : $instructions,
      ];
    }

    return $this->successList($items);
  }

}
