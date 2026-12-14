<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;

/**
 * Checks AI provider health and configuration.
 */
#[AsCommand(
  name: 'acs:health',
  description: '[YAML] Check AI provider configuration. Returns success/error with provider details.',
  aliases: ['acs-h'],
)]
class HealthCommand extends GenerationCommandBase {

  /**
   * {@inheritdoc}
   */
  protected function configure(): void {
    $this->addUsages(['acs:health']);
  }

  /**
   * {@inheritdoc}
   */
  protected function process(InputInterface $input): string {
    $this->switchToAdmin();

    $error = $this->strategyGenerator->checkHealth();
    if ($error) {
      return $this->error('AI provider not ready.', [(string) $error]);
    }

    $defaults = $this->aiProvider->getDefaultProviderForOperationType('chat');

    return $this->success('AI provider is configured and ready.', [
      'provider' => $defaults['provider_id'] ?? 'unknown',
      'model' => $defaults['model_id'] ?? 'unknown',
    ]);
  }

}
