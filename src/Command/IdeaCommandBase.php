<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\ai_content_strategy\Service\RecommendationStorageService;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the commands that manage content ideas within cards.
 */
abstract class IdeaCommandBase extends AcsCommandBase {

  public function __construct(
    #[Autowire(service: 'ai_content_strategy.recommendation_storage')]
    protected readonly RecommendationStorageService $storage,
  ) {
    parent::__construct();
  }

  /**
   * Adds the section, uuid and idea_uuid arguments.
   *
   * @return $this
   */
  protected function addIdeaArguments(): static {
    return $this
      ->addArgument('section', InputArgument::REQUIRED, 'Category machine name')
      ->addArgument('uuid', InputArgument::REQUIRED, 'Card UUID')
      ->addArgument('idea_uuid', InputArgument::REQUIRED, 'Idea UUID');
  }

  /**
   * Resolves a card and idea by UUID, returning data or a YAML error.
   *
   * @param string $section
   *   Category machine name.
   * @param string $uuid
   *   Card UUID.
   * @param string $idea_uuid
   *   Idea UUID.
   *
   * @return array|string
   *   Array with 'card' and 'idea_index' keys on success, or YAML error string.
   */
  protected function resolveIdea(string $section, string $uuid, string $idea_uuid): array|string {
    $card = $this->storage->getCardByUuid($section, $uuid);
    if (!$card) {
      return $this->notFound('Card', $uuid, 'acs:report');
    }

    $idea_index = $this->storage->findIdeaIndexByUuid($section, $uuid, $idea_uuid);
    if ($idea_index === NULL) {
      return $this->notFound('Idea', $idea_uuid, 'acs:report:card');
    }

    return ['card' => $card, 'idea_index' => $idea_index];
  }

}
