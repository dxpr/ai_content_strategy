<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Drupal\ai\OperationType\Chat\ChatInput;
use Drupal\ai\OperationType\Chat\ChatMessage;
use Drupal\Component\Serialization\Json;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Generates more ideas for a specific card.
 */
#[AsCommand(
  name: 'acs:generate:more',
  description: '[YAML] Generate 5 more content ideas for a specific card.',
  aliases: ['acs-gm', 'acs:g:more'],
)]
class GenerateMoreCommand extends GenerationCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addArgument('section', InputArgument::REQUIRED, 'Category machine name')
      ->addArgument('uuid', InputArgument::REQUIRED, 'Card UUID')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Preview without saving')
      ->setHelp(self::BASE_URL_HELP)
      ->addUsages(['acs:generate:more content_gaps UUID']);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $section = (string) $input->getArgument('section');
    $uuid = (string) $input->getArgument('uuid');

    $card = $this->storage->getCardByUuid($section, $uuid);
    if (!$card) {
      return $this->notFound('Card', $uuid, 'acs:report');
    }

    $title = $card['title'] ?? '';
    $existing_count = count($card['content_ideas'] ?? []);

    // Dry-run: preview without calling the AI API.
    if ($input->getOption('dry-run')) {
      return $this->success(
        sprintf('Dry run: would generate 5 new ideas for "%s".', $title),
        [
          'dry_run' => TRUE,
          'card_uuid' => $uuid,
          'card_title' => $title,
          'existing_ideas' => $existing_count,
        ],
      );
    }

    try {
      // Get site context.
      $site_structure = $this->contentAnalyzer->getSiteStructure();
      $sitemap_urls = $this->contentAnalyzer->getSitemapUrls();

      // Get default provider and model.
      $defaults = $this->aiProvider->getDefaultProviderForOperationType('chat');
      $provider = $this->aiProvider->createInstance($defaults['provider_id'] ?? '');

      // Build prompt.
      $prompt = sprintf(
        "Based on this website's content (homepage: %s, %d pages in sitemap), " .
        "generate 5 additional, unique content ideas for the topic \"%s\" in the " .
        "\"%s\" category. Return ONLY a JSON array of strings.",
        $site_structure['homepage']['title'] ?? 'Unknown',
        count($sitemap_urls['urls'] ?? []),
        $title,
        $section,
      );

      $messages = new ChatInput([
        new ChatMessage('user', $prompt),
      ]);

      $response = $provider->chat($messages, $defaults['model_id'], ['content_strategy']);
      $text = $response->getNormalized()->getText();

      // Extract JSON array from response.
      $start = strpos($text, '[');
      if ($start === FALSE) {
        return $this->error('AI returned invalid response format.');
      }
      $json_candidate = substr($text, $start);
      $ideas = Json::decode($json_candidate);
      if (!is_array($ideas)) {
        return $this->error('AI returned invalid JSON.');
      }

      // Normalize and append ideas.
      $normalized_ideas = $this->storage->normalizeIdeasWithUuids($ideas);
      $this->storage->appendIdeasByUuid($section, $uuid, $normalized_ideas);

      return $this->success(sprintf('Generated %d new ideas for "%s".', count($normalized_ideas), $title), [
        'card_uuid' => $uuid,
        'new_ideas' => array_map(fn($idea) => ['uuid' => $idea['uuid'], 'text' => $idea['text']], $normalized_ideas),
      ]);
    }
    catch (\Exception $e) {
      return $this->error('Failed to generate more ideas.', [$e->getMessage()]);
    }
  }

}
