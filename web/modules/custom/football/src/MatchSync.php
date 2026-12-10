<?php

declare(strict_types=1);

namespace Drupal\football;

use Drupal\Core\Cache\CacheTagsInvalidatorInterface;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Database\Connection;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Synchronise les matchs du classeur vers la table football_match.
 */
final class MatchSync {

  /**
   * Construit le service de synchro.
   *
   * @param \Drupal\football\SheetClient $sheetClient
   *   Client de récupération du CSV.
   * @param \Drupal\Core\Database\Connection $database
   *   Connexion à la base.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $configFactory
   *   Fabrique de configuration.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   Fabrique de canaux de journalisation.
   * @param \Drupal\Core\Cache\CacheTagsInvalidatorInterface $cacheTagsInvalidator
   *   Invalidateur de tags de cache.
   */
  public function __construct(
    private readonly SheetClient $sheetClient,
    private readonly Connection $database,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly LoggerChannelFactoryInterface $loggerFactory,
    private readonly CacheTagsInvalidatorInterface $cacheTagsInvalidator,
  ) {}

  /**
   * Lance la synchro de toutes les saisons configurées.
   *
   * @return array<string,int>
   *   Rapport : nombre de matchs enregistrés par saison.
   */
  public function run(): array {
    $parser = new CsvMatchParser();
    $seasons = $this->configFactory->get('football.settings')->get('seasons') ?? [];
    $report = [];

    foreach ($seasons as $season) {
      $gid = (int) ($season['gid'] ?? 0);
      $label = (string) ($season['label'] ?? '');
      if ($label === '') {
        continue;
      }
      $csv = $this->sheetClient->fetchCsv($gid);
      $records = $parser->parse($csv, $label, $gid);
      $this->storeSeason($gid, $records);
      $report[$label] = count($records);
    }

    $this->cacheTagsInvalidator->invalidateTags(['football_match_list']);
    $this->loggerFactory->get('football')->info('Synchro terminée : @n saisons, @m matchs.', [
      '@n' => count($report),
      '@m' => array_sum($report),
    ]);

    return $report;
  }

  /**
   * Enregistre (upsert) les matchs d'un onglet et retire les lignes obsolètes.
   *
   * @param int $gid
   *   Onglet source.
   * @param \Drupal\football\MatchRecord[] $records
   *   Matchs analysés.
   */
  private function storeSeason(int $gid, array $records): void {
    $transaction = $this->database->startTransaction();
    try {
      foreach ($records as $record) {
        $fields = $record->toArray();
        unset($fields['gid'], $fields['row_index']);
        $this->database->merge('football_match')
          ->keys(['gid' => $gid, 'row_index' => $record->rowIndex])
          ->fields($fields)
          ->execute();
      }

      // Supprime les lignes de cet onglet qui n'existent plus dans le classeur.
      $this->database->delete('football_match')
        ->condition('gid', $gid)
        ->condition('row_index', count($records), '>=')
        ->execute();
    }
    catch (\Throwable $e) {
      $transaction->rollBack();
      throw $e;
    }
  }

}
