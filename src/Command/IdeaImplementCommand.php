<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * Toggles idea implementation status.
 */
#[AsCommand(
  name: 'acs:idea:implement',
  description: '[YAML] Mark idea as implemented, optionally with a URL.',
  aliases: ['acs-ii', 'acs:i:implement'],
)]
class IdeaImplementCommand extends IdeaCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this
      ->addIdeaArguments()
      ->addOption('link', NULL, InputOption::VALUE_REQUIRED, 'URL for the implemented content', '')
      ->addOption('undo', NULL, InputOption::VALUE_NONE, 'Mark idea as not implemented')
      ->addOption('dry-run', NULL, InputOption::VALUE_NONE, 'Validate without saving')
      ->addUsages([
        'acs:idea:implement section CARD IDEA --link=https://example.com/page',
        'acs:idea:implement section CARD IDEA --undo',
      ]);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $section = (string) $input->getArgument('section');
    $uuid = (string) $input->getArgument('uuid');
    $idea_uuid = (string) $input->getArgument('idea_uuid');
    $link = $input->getOption('link');
    $undo = (bool) $input->getOption('undo');

    $resolved = $this->resolveIdea($section, $uuid, $idea_uuid);
    if (is_string($resolved)) {
      return $resolved;
    }

    if ($input->getOption('dry-run')) {
      $action = $undo ? 'marked as not implemented' : 'marked as implemented';
      return $this->success(sprintf('Dry run: idea would be %s.', $action), [
        'dry_run' => TRUE,
        'uuid' => $idea_uuid,
      ]);
    }

    try {
      if ($undo) {
        $this->storage->updateIdeaFieldByUuid($section, $uuid, $idea_uuid, 'implemented', FALSE);
        $this->storage->updateIdeaFieldByUuid($section, $uuid, $idea_uuid, 'link', '');
        return $this->success('Idea marked as not implemented.', ['uuid' => $idea_uuid]);
      }

      $this->storage->updateIdeaFieldByUuid($section, $uuid, $idea_uuid, 'implemented', TRUE);
      if (!empty($link)) {
        $this->storage->updateIdeaFieldByUuid($section, $uuid, $idea_uuid, 'link', $link);
      }

      return $this->success('Idea marked as implemented.', [
        'uuid' => $idea_uuid,
        'link' => $link ?: NULL,
      ]);
    }
    catch (\RuntimeException $e) {
      return $this->error('Failed to update idea.', [$e->getMessage()]);
    }
  }

}
