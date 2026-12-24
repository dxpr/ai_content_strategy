<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\ai_content_strategy\Service\ContentAnalyzer;
use Drupal\ai_content_strategy\Service\RecommendationStorageService;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the commands that read the content strategy report.
 */
abstract class ReportCommandBase extends AcsCommandBase {

  public function __construct(
    #[Autowire(service: 'ai_content_strategy.recommendation_storage')]
    protected readonly RecommendationStorageService $storage,
    #[Autowire(service: 'ai_content_strategy.content_analyzer')]
    protected readonly ContentAnalyzer $contentAnalyzer,
    #[Autowire(service: 'entity_type.manager')]
    protected readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct();
  }

  /**
   * Formats a list of cards for output.
   */
  protected function formatCards(array $cards): array {
    return array_map([$this, 'formatCard'], $cards);
  }

  /**
   * Formats a single card for output.
   */
  protected function formatCard(array $card): array {
    $formatted = [
      'uuid' => $card['uuid'] ?? NULL,
      'title' => $card['title'] ?? '',
      'description' => $card['description'] ?? '',
      'priority' => $card['priority'] ?? 'medium',
    ];

    if (!empty($card['content_ideas'])) {
      $formatted['content_ideas'] = array_map(function ($idea) {
        if (is_string($idea)) {
          return ['text' => $idea, 'implemented' => FALSE, 'link' => ''];
        }
        return [
          'uuid' => $idea['uuid'] ?? NULL,
          'text' => $idea['text'] ?? '',
          'implemented' => $idea['implemented'] ?? FALSE,
          'link' => $idea['link'] ?? '',
        ];
      }, $card['content_ideas']);
    }

    return $formatted;
  }

}
