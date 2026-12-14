<?php

declare(strict_types=1);

namespace Drupal\ai_content_strategy\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Yaml\Yaml;

/**
 * Base class for all AI Content Strategy console commands.
 *
 * The commands run under Drupal core's console (vendor/bin/dr) and, through
 * the thin subclasses in \Drupal\ai_content_strategy\Drush\Commands, under
 * Drush 13. They print YAML (or raw export data) to stdout and always exit
 * with 0; the result's "success" key tells whether the operation worked.
 *
 * Provides admin user switching, YAML output formatting, validation
 * helpers, and result sanitization.
 */
abstract class AcsCommandBase extends Command {

  /**
   * Help text for commands that need the site's base URL.
   */
  protected const BASE_URL_HELP = 'Requires the base URL of the site: drush -l https://example.com, or dr --url=https://example.com.';

  /**
   * The output of the running command.
   */
  protected ?OutputInterface $output = NULL;

  /**
   * Builds the command result.
   *
   * @param \Symfony\Component\Console\Input\InputInterface $input
   *   The console input.
   *
   * @return string
   *   The text to print, usually YAML.
   */
  abstract protected function process(InputInterface $input): string;

  /**
   * {@inheritdoc}
   */
  protected function execute(InputInterface $input, OutputInterface $output): int {
    $this->output = $output;
    $result = $this->process($input);
    // Print raw: the result may contain markup that the console formatter
    // would otherwise interpret as style tags.
    $output->writeln($result, OutputInterface::OUTPUT_RAW);
    return Command::SUCCESS;
  }

  /**
   * Adds usage examples, given as full command lines.
   *
   * @param string[] $usages
   *   Command lines such as 'acs:report --priority=high'. The leading command
   *   name or alias is stripped: Symfony prepends the command name.
   *
   * @return $this
   */
  protected function addUsages(array $usages): static {
    $names = array_map(static fn(string $name): string => preg_quote($name, '/'), array_merge([(string) $this->getName()], $this->getAliases()));
    foreach ($usages as $usage) {
      $usage = (string) preg_replace('/^(' . implode('|', $names) . ')(\s+|$)/', '', $usage);
      // A bare command line adds nothing to the synopsis Symfony shows.
      if ($usage !== '') {
        $this->addUsage($usage);
      }
    }
    return $this;
  }

  /**
   * Writes a warning to the error output.
   */
  protected function warning(string $message): void {
    if ($this->output === NULL) {
      return;
    }
    $error_output = $this->output instanceof ConsoleOutputInterface ? $this->output->getErrorOutput() : $this->output;
    $error_output->writeln(' [warning] ' . $message, OutputInterface::OUTPUT_RAW);
  }

  /**
   * Switches to admin user for the duration of the process.
   *
   * Does not call switchBack(), relying on process termination after
   * command execution.
   */
  protected function switchToAdmin(): void {
    // @phpstan-ignore-next-line
    if (!\Drupal::hasContainer()) {
      return;
    }

    try {
      /** @var \Drupal\Core\Session\AccountSwitcherInterface $account_switcher */
      // @phpstan-ignore-next-line
      $account_switcher = \Drupal::service('account_switcher');
      /** @var \Drupal\user\UserStorageInterface $user_storage */
      // @phpstan-ignore-next-line
      $user_storage = \Drupal::entityTypeManager()->getStorage('user');
      $admin = $user_storage->load(1);

      if ($admin) {
        $account_switcher->switchTo($admin);
      }
      else {
        $this->warning('Admin user (UID 1) not found. Running as current user.');
      }
    }
    catch (\Exception $e) {
      $this->warning('Could not switch to admin: ' . $e->getMessage());
    }
  }

  /**
   * Gets the module path.
   */
  protected function getModulePath(): ?string {
    try {
      // @phpstan-ignore-next-line
      $path = \Drupal::service('extension.list.module')->getPath('ai_content_strategy');
      return $path ? DRUPAL_ROOT . '/' . $path : NULL;
    }
    catch (\Exception $e) {
      return NULL;
    }
  }

  /**
   * Gets the Composer project root.
   */
  protected function getProjectRoot(): ?string {
    $dir = defined('DRUPAL_ROOT') ? DRUPAL_ROOT : getcwd();
    for ($i = 0; $i < 5; $i++) {
      if (file_exists($dir . '/composer.json')) {
        return $dir;
      }
      $parent = dirname($dir);
      if ($parent === $dir) {
        break;
      }
      $dir = $parent;
    }
    return NULL;
  }

  /**
   * Outputs data as YAML.
   *
   * @param array $data
   *   The data to output.
   * @param int $inline
   *   Level at which to switch to inline YAML (default 4).
   *
   * @return string
   *   YAML string.
   */
  protected function yaml(array $data, int $inline = 4): string {
    return Yaml::dump($data, $inline, 2);
  }

  /**
   * Returns a success response as YAML.
   *
   * @param string $message
   *   Success message.
   * @param array $data
   *   Additional data to include.
   *
   * @return string
   *   YAML string.
   */
  protected function success(string $message, array $data = []): string {
    return $this->yaml(array_merge([
      'success' => TRUE,
      'message' => $message,
    ], $data));
  }

  /**
   * Returns an error response as YAML.
   *
   * @param string $message
   *   Error message.
   * @param array $errors
   *   Array of error details.
   *
   * @return string
   *   YAML string.
   */
  protected function error(string $message, array $errors = []): string {
    $data = [
      'success' => FALSE,
      'message' => $message,
    ];
    if (!empty($errors)) {
      $data['errors'] = $errors;
    }
    return $this->yaml($data);
  }

  /**
   * Returns "not found" error response.
   *
   * @param string $type
   *   The entity/item type.
   * @param string $id
   *   The identifier that was not found.
   * @param string $listCmd
   *   The list command to suggest.
   *
   * @return string
   *   YAML error response.
   */
  protected function notFound(string $type, string $id, string $listCmd): string {
    return $this->error(
      sprintf('%s "%s" not found.', $type, $id),
      [sprintf('Use %s to see available items.', $listCmd)]
    );
  }

  /**
   * Returns "no changes specified" error response.
   *
   * @return string
   *   YAML error response.
   */
  protected function noChanges(): string {
    return $this->error('No changes specified.', ['Provide at least one option.']);
  }

  /**
   * Returns validation error if errors exist.
   *
   * @param array $errors
   *   Validation errors.
   *
   * @return string|null
   *   YAML error response, or NULL if no errors.
   */
  protected function validationError(array $errors): ?string {
    return empty($errors) ? NULL : $this->error('Validation failed.', $errors);
  }

  /**
   * Returns success response with items list.
   *
   * @param array $items
   *   The items array.
   * @param array $extra
   *   Extra data to include.
   * @param string $message
   *   Optional message (defaults to item count).
   *
   * @return string
   *   YAML success response.
   */
  protected function successList(array $items, array $extra = [], string $message = ''): string {
    return $this->yaml(array_merge([
      'success' => TRUE,
      'message' => $message ?: sprintf('Found %d items.', count($items)),
      'count' => count($items),
      'items' => $items,
    ], $extra));
  }

}
