<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\ai\AiProviderPluginManager;
use Drupal\ai\OperationType\Chat\ChatInput;
use Drupal\ai\OperationType\Chat\ChatMessage;
use Drupal\ai\Service\PromptJsonDecoder\PromptJsonDecoderInterface;
use Drupal\ai_content_strategy\Entity\RecommendationCategory;
use Drupal\ai_content_strategy\Service\CategoryPromptBuilder;
use Drupal\ai_content_strategy\Service\ContentAnalyzer;
use Drupal\ai_content_strategy\Service\RecommendationStorageService;
use Drupal\ai_content_strategy\Service\StrategyGenerator;
use Drupal\Component\Uuid\UuidInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Base class for the commands that generate recommendations with AI.
 */
abstract class GenerationCommandBase extends AcsCommandBase {

  public function __construct(
    #[Autowire(service: 'ai_content_strategy.strategy_generator')]
    protected readonly StrategyGenerator $strategyGenerator,
    #[Autowire(service: 'ai_content_strategy.recommendation_storage')]
    protected readonly RecommendationStorageService $storage,
    #[Autowire(service: 'ai_content_strategy.content_analyzer')]
    protected readonly ContentAnalyzer $contentAnalyzer,
    #[Autowire(service: 'entity_type.manager')]
    protected readonly EntityTypeManagerInterface $entityTypeManager,
    #[Autowire(service: 'ai.provider')]
    protected readonly AiProviderPluginManager $aiProvider,
    #[Autowire(service: 'ai.prompt_json_decode')]
    protected readonly PromptJsonDecoderInterface $promptJsonDecoder,
    #[Autowire(service: 'ai_content_strategy.category_prompt_builder')]
    protected readonly CategoryPromptBuilder $categoryPromptBuilder,
    #[Autowire(service: 'uuid')]
    protected readonly UuidInterface $uuid,
    #[Autowire(service: 'config.factory')]
    protected readonly ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct();
  }

  /**
   * Regenerates recommendations for a single category, replacing existing.
   *
   * Unlike generateForCategory() (used by acs:generate:add), this replaces
   * the category's cards instead of appending.
   */
  protected function regenerateCategory(string $section, bool $dryRun = FALSE): string {
    $category_storage = $this->entityTypeManager->getStorage('recommendation_category');
    $category = $category_storage->load($section);

    if (!$category instanceof RecommendationCategory) {
      return $this->notFound('Category', $section, 'acs:category:list');
    }

    // Dry-run: preview without calling the AI API.
    if ($dryRun) {
      $stored = $this->storage->getStoredData();
      $existing_count = 0;
      if ($stored && isset($stored['data'][$section])) {
        $existing_count = count($stored['data'][$section]);
      }
      return $this->success(
        sprintf('Dry run: would regenerate "%s" (replacing %d existing cards).', $category->label(), $existing_count),
        [
          'dry_run' => TRUE,
          'category' => $section,
          'existing_cards' => $existing_count,
        ],
      );
    }

    try {
      // Use category-specific generation (single AI call for this category).
      return $this->regenerateCategoryViaPrompt($category, $section);
    }
    catch (\Exception $e) {
      return $this->error('Generation failed.', [$e->getMessage()]);
    }
  }

  /**
   * Generates cards for a single category via AI and replaces existing.
   */
  protected function regenerateCategoryViaPrompt(
    RecommendationCategory $category,
    string $section,
  ): string {
    $new_cards = $this->callCategoryAi($category, $section, '');

    // Replace (not append) this category.
    $this->storage->replaceSection($section, $new_cards);

    return $this->success(
      sprintf('Regenerated %d cards for "%s".', count($new_cards), $category->label()),
      [
        'category' => $section,
        'total_cards' => count($new_cards),
      ],
    );
  }

  /**
   * Generates additional recommendations for a category (appends).
   */
  protected function generateForCategory(string $section, bool $dryRun = FALSE): string {
    $category_storage = $this->entityTypeManager->getStorage('recommendation_category');
    $category = $category_storage->load($section);

    if (!$category instanceof RecommendationCategory) {
      return $this->notFound('Category', $section, 'acs:category:list');
    }

    // Dry-run: preview without calling the AI API.
    if ($dryRun) {
      $stored = $this->storage->getStoredData();
      $existing_count = 0;
      if ($stored && isset($stored['data'][$section])) {
        $existing_count = count($stored['data'][$section]);
      }
      return $this->success(
        sprintf('Dry run: would add more cards to "%s".', $category->label()),
        [
          'dry_run' => TRUE,
          'category' => $section,
          'existing_cards' => $existing_count,
        ],
      );
    }

    try {
      // Build existing recommendations context.
      $existing_recommendations = '';
      $stored = $this->storage->getStoredData();
      if ($stored && isset($stored['data'][$section])) {
        $formatted = [];
        foreach ($stored['data'][$section] as $item) {
          $title = $item['title'] ?? '';
          $desc = $item['description'] ?? '';
          if ($title) {
            $formatted[] = "- {$title}: {$desc}";
          }
        }
        $existing_recommendations = implode("\n", $formatted);
      }

      $new_cards = $this->callCategoryAi(
        $category,
        $section,
        $existing_recommendations,
      );

      // Add to storage.
      $this->storage->addToSection($section, $new_cards);

      return $this->success(sprintf('Generated %d new cards for "%s".', count($new_cards), $category->label()), [
        'category' => $section,
        'new_cards' => array_map(fn($card) => [
          'uuid' => $card['uuid'],
          'title' => $card['title'] ?? '',
          'priority' => $card['priority'] ?? 'medium',
        ], $new_cards),
      ]);
    }
    catch (\Exception $e) {
      return $this->error('Failed to generate recommendations.', [$e->getMessage()]);
    }
  }

  /**
   * Calls the AI API for a single category and returns processed cards.
   *
   * Shared by both regenerateCategoryViaPrompt() and generateForCategory()
   * to eliminate code duplication.
   *
   * @param \Drupal\ai_content_strategy\Entity\RecommendationCategory $category
   *   The category entity.
   * @param string $section
   *   The category machine name.
   * @param string $existing_recommendations
   *   Formatted string of existing recommendations for context.
   *
   * @return array
   *   Processed cards with UUIDs.
   */
  protected function callCategoryAi(
    RecommendationCategory $category,
    string $section,
    string $existing_recommendations,
  ): array {
    $site_structure = $this->contentAnalyzer->getSiteStructure();
    $sitemap_urls = $this->contentAnalyzer->getSitemapUrls();

    $prompts = $this->categoryPromptBuilder->buildAddMorePrompts(
      $category,
      $existing_recommendations,
    );

    // Apply global system prompt (same as StrategyGenerator).
    $global_prompt = $this->configFactory
      ->get('ai_content_strategy.settings')
      ->get('system_prompt') ?? '';
    $system_message = $prompts['system'];
    if (!empty($global_prompt)) {
      $system_message = $global_prompt . "\n\n" . $system_message;
    }

    $user_prompt = $this->buildUserPrompt(
      $prompts['user'],
      $site_structure,
      $sitemap_urls,
      $existing_recommendations,
    );

    $defaults = $this->aiProvider->getDefaultProviderForOperationType('chat');
    $provider = $this->aiProvider->createInstance($defaults['provider_id'] ?? '');

    $messages = new ChatInput([
      new ChatMessage('system', $system_message),
      new ChatMessage('user', $user_prompt),
    ]);

    $chat_response = $provider->chat($messages, $defaults['model_id'], ['content_strategy']);
    $data = $this->promptJsonDecoder->decode($chat_response->getNormalized());

    if (!isset($data[$section])) {
      throw new \RuntimeException('AI returned invalid response format. Expected key: ' . $section);
    }

    // Ensure UUIDs on all cards and ideas.
    return array_map(function ($card) {
      if (!isset($card['uuid'])) {
        $card['uuid'] = $this->uuid->generate();
      }
      if (isset($card['content_ideas'])) {
        $card['content_ideas'] = $this->storage
          ->normalizeIdeasWithUuids($card['content_ideas']);
      }
      return $card;
    }, $data[$section]);
  }

  /**
   * Builds the user prompt with site context token replacement.
   *
   * @param string $template
   *   The prompt template from CategoryPromptBuilder.
   * @param array $site_structure
   *   Site structure data.
   * @param array $sitemap_urls
   *   Sitemap URL data.
   * @param string $existing_recommendations
   *   Formatted existing recommendations.
   *
   * @return string
   *   The final user prompt.
   */
  protected function buildUserPrompt(
    string $template,
    array $site_structure,
    array $sitemap_urls,
    string $existing_recommendations,
  ): string {
    $front_content = $site_structure['homepage']['content'] ?? '';
    $menu_items = $site_structure['primary_menu'] ?? [];
    $menu_formatted = [];
    foreach ($menu_items as $item) {
      $menu_formatted[] = '- ' . $item['title'] . (!empty($item['url']) ? ' (' . $item['url'] . ')' : '');
    }

    $url_formatted = [];
    foreach (array_slice($sitemap_urls['urls'] ?? [], 0, 50) as $url) {
      $url_formatted[] = '- ' . $url;
    }

    return strtr($template, [
      '{homepage_title}' => $site_structure['homepage']['title'] ?? '',
      '{homepage_content}' => $front_content,
      '{primary_menu}' => implode("\n", $menu_formatted),
      '{urls}' => implode("\n", $url_formatted),
      '{existing_recommendations}' => $existing_recommendations,
      '{{ homepage.title }}' => $site_structure['homepage']['title'] ?? '',
      '{{ homepage.content }}' => $front_content,
      '{{ navigation }}' => implode("\n", $menu_formatted),
      '{{ content_urls }}' => implode("\n", $url_formatted),
      '{{ existing_recommendations }}' => $existing_recommendations,
    ]);
  }

}
