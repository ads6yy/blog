<?php

declare(strict_types=1);

namespace Drupal\football\Drush\Commands;

use Drupal\football\MatchSync;
use Drush\Attributes as CLI;
use Drush\Commands\DrushCommands;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Commandes Drush du module Football.
 */
final class FootballCommands extends DrushCommands {

  /**
   * Construit le jeu de commandes.
   *
   * @param \Drupal\football\MatchSync $sync
   *   Service de synchro.
   */
  public function __construct(private readonly MatchSync $sync) {
    parent::__construct();
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): self {
    return new self($container->get('football.sync'));
  }

  /**
   * Synchronise les matchs depuis le classeur Google Sheets.
   */
  #[CLI\Command(name: 'football:sync', aliases: ['fbsync'])]
  #[CLI\Usage(name: 'drush football:sync', description: 'Lance une synchro immédiate des matchs.')]
  public function sync(): void {
    $report = $this->sync->run();
    foreach ($report as $label => $count) {
      $this->io()->writeln(sprintf('%s : %d matchs', $label, $count));
    }
    $this->io()->success(sprintf('Synchro terminée (%d matchs au total).', array_sum($report)));
  }

}
