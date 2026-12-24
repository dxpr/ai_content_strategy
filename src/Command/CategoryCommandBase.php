<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\ai_content_strategy\Service\BuiltInCategoryManager;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the recommendation category commands.
 */
abstract class CategoryCommandBase extends AcsCommandBase {

  public function __construct(
    #[Autowire(service: 'entity_type.manager')]
    protected readonly EntityTypeManagerInterface $entityTypeManager,
    #[Autowire(service: 'ai_content_strategy.built_in_category_manager')]
    protected readonly BuiltInCategoryManager $builtInCategoryManager,
  ) {
    parent::__construct();
  }

}
