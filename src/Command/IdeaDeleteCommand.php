<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Deletes a single content idea.
 */
#[AsCommand(
  name: 'acs:idea:delete',
  description: '[YAML] Delete a single content idea.',
  aliases: ['acs-id', 'acs:i:delete'],
)]
class IdeaDeleteCommand extends IdeaCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addIdeaArguments()
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Validate without deleting')
      ->addUsages(['acs:idea:delete section CARD IDEA']);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $section = (string) $input->getArgument('section');
    $uuid = (string) $input->getArgument('uuid');
    $idea_uuid = (string) $input->getArgument('idea_uuid');

    $resolved = $this->resolveIdea($section, $uuid, $idea_uuid);
    if (is_string($resolved)) {
      return $resolved;
    }

    // Get idea text for confirmation.
    $idea_text = '';
    $card = $resolved['card'];
    if (isset($card['content_ideas'][$resolved['idea_index']])) {
      $idea = $card['content_ideas'][$resolved['idea_index']];
      $idea_text = is_string($idea) ? $idea : ($idea['text'] ?? '');
    }

    if ($input->getOption('dry-run')) {
      return $this->success('Dry run: idea would be deleted.', [
        'dry_run' => TRUE,
        'idea' => ['uuid' => $idea_uuid, 'text' => $idea_text],
      ]);
    }

    try {
      $this->storage->deleteIdeaByUuid($section, $uuid, $idea_uuid);
      return $this->success('Idea deleted.', [
        'deleted' => ['uuid' => $idea_uuid, 'text' => $idea_text],
      ]);
    }
    catch (\RuntimeException $e) {
      return $this->error('Failed to delete idea.', [$e->getMessage()]);
    }
  }

}
