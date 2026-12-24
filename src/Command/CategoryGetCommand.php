<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\ai_content_strategy\Entity\RecommendationCategory;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Gets full details for a single category.
 */
#[AsCommand(
  name: 'acs:category:get',
  description: '[YAML] Full detail for a single category.',
  aliases: ['acs-catg', 'acs:cat:get'],
)]
class CategoryGetCommand extends CategoryCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('id', InputArgument::REQUIRED, 'Category machine name')
      ->addUsages(['acs:category:get content_gaps']);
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

    return $this->success('Category found.', [
      'category' => [
        'id' => $category->id(),
        'label' => $category->label(),
        'description' => $category->getDescription(),
        'status' => $category->status() ? 'enabled' : 'disabled',
        'locked' => $category->isLocked() ? 'yes' : 'no',
        'weight' => $category->getWeight(),
        'instructions' => $category->getInstructions(),
      ],
    ]);
  }

}
