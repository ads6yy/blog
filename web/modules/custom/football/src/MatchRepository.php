<?php

declare(strict_types=1);

namespace Drupal\football;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;

/**
 * Accès en lecture aux matchs enregistrés et aux saisons configurées.
 */
final class MatchRepository {

  /**
   * Construit le dépôt.
   *
   * @param \Drupal\Core\Database\Connection $database
   *   Connexion à la base.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   Fabrique de configuration.
   */
  public function __construct(
    private readonly Connection $database,
    private readonly ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Liste des saisons configurées.
   *
   * @return array<int,array{gid:int,label:string,current:bool}>
   *   Les saisons.
   */
  public function getSeasons(): array {
    $seasons = $this->configFactory->get('football.settings')->get('seasons') ?? [];
    $out = [];
    foreach ($seasons as $season) {
      if (empty($season['label'])) {
        continue;
      }
      $out[] = [
        'gid' => (int) ($season['gid'] ?? 0),
        'label' => (string) $season['label'],
        'current' => (bool) ($season['current'] ?? FALSE),
      ];
    }
    return $out;
  }

  /**
   * Libellé de la saison courante (ou la première configurée à défaut).
   *
   * @return string|null
   *   Le libellé, ou NULL si aucune saison configurée.
   */
  public function getCurrentSeason(): ?string {
    $seasons = $this->getSeasons();
    foreach ($seasons as $season) {
      if ($season['current']) {
        return $season['label'];
      }
    }
    return $seasons[0]['label'] ?? NULL;
  }

  /**
   * Matchs d'une saison, du plus récent au plus ancien.
   *
   * @param string $season
   *   Libellé de la saison.
   *
   * @return array<int,object>
   *   Les lignes de matchs.
   */
  public function getMatches(string $season): array {
    return $this->database->select('football_match', 'm')
      ->fields('m')
      ->condition('season', $season)
      ->orderBy('match_date', 'DESC')
      ->orderBy('id', 'DESC')
      ->execute()
      ->fetchAll();
  }

}
