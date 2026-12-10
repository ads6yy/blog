<?php

declare(strict_types=1);

namespace Drupal\football;

/**
 * Analyse le CSV d'un onglet saison en objets MatchRecord.
 *
 * Classe pure : aucune dépendance réseau ni Drupal, afin de rester testable
 * unitairement. La détection des colonnes se fait par en-tête, car le schéma
 * varie selon les onglets (la colonne HDM est absente en 2023-2024 par ex.).
 * Le parsing s'appuie sur fgetcsv via un flux mémoire pour gérer correctement
 * les guillemets, virgules et retours à la ligne encadrés (colonne Remarques).
 */
final class CsvMatchParser {

  /**
   * Analyse un contenu CSV complet.
   *
   * @param string $csv
   *   Contenu CSV brut (RFC 4180, UTF-8).
   * @param string $season
   *   Libellé de la saison.
   * @param int $gid
   *   Identifiant de l'onglet source.
   *
   * @return \Drupal\football\MatchRecord[]
   *   Les matchs analysés, dans l'ordre du classeur.
   */
  public function parse(string $csv, string $season, int $gid): array {
    $stream = fopen('php://temp', 'r+');
    if ($stream === FALSE) {
      throw new \RuntimeException('Impossible d\'ouvrir un flux mémoire pour le parsing CSV.');
    }
    fwrite($stream, $csv);
    rewind($stream);

    $header = fgetcsv($stream, NULL, ',', '"', '');
    if (!is_array($header)) {
      fclose($stream);
      return [];
    }
    $map = $this->mapColumns($header);

    $records = [];
    $index = 0;
    while (($row = fgetcsv($stream, NULL, ',', '"', '')) !== FALSE) {
      if (!is_array($row)) {
        continue;
      }
      $record = $this->buildRecord($row, $map, $season, $gid, $index);
      if ($record !== NULL) {
        $records[] = $record;
        $index++;
      }
    }
    fclose($stream);

    return $records;
  }

  /**
   * Associe chaque champ logique à un index de colonne, d'après l'en-tête.
   *
   * @param array<int,string|null> $header
   *   Ligne d'en-tête.
   *
   * @return array<string,int|null>
   *   Index de colonne par champ logique.
   */
  private function mapColumns(array $header): array {
    $map = [
      'date' => NULL,
      'competition' => NULL,
      'watched' => NULL,
      'home_team' => NULL,
      'away_team' => NULL,
      'home_score' => NULL,
      'away_score' => NULL,
      'rating' => NULL,
      'motm' => NULL,
      'notes' => NULL,
    ];

    foreach ($header as $i => $label) {
      $key = mb_strtolower(trim((string) $label));
      if ($key === '') {
        continue;
      }

      if (str_contains($key, 'date')) {
        $map['date'] ??= $i;
      }
      elseif (str_contains($key, 'comp')) {
        $map['competition'] ??= $i;
      }
      elseif ($key === 'vu') {
        $map['watched'] ??= $i;
      }
      elseif (str_contains($key, 'domicile')) {
        $map['home_team'] ??= $i;
      }
      elseif (str_contains($key, 'visiteur')) {
        $map['away_team'] ??= $i;
      }
      elseif ($key === 'score') {
        $map['home_score'] ??= $i;
        // La colonne suivante (en-tête vide) contient le score visiteur.
        $map['away_score'] ??= $i + 1;
      }
      elseif (str_contains($key, 'note')) {
        $map['rating'] ??= $i;
      }
      elseif ($key === 'hdm') {
        $map['motm'] ??= $i;
      }
      elseif (str_contains($key, 'remarque') || str_contains($key, 'résumé') || str_contains($key, 'resume')) {
        $map['notes'] ??= $i;
      }
    }

    return $map;
  }

  /**
   * Construit un match à partir d'une ligne de données.
   *
   * @param array<int,string|null> $row
   *   Ligne de données.
   * @param array<string,int|null> $map
   *   Index de colonne par champ logique.
   * @param string $season
   *   Libellé de la saison.
   * @param int $gid
   *   Onglet source.
   * @param int $index
   *   Position de la ligne retenue (base 0).
   *
   * @return \Drupal\football\MatchRecord|null
   *   Le match, ou NULL si la ligne est vide.
   */
  private function buildRecord(array $row, array $map, string $season, int $gid, int $index): ?MatchRecord {
    $value = static function (string $field) use ($row, $map): ?string {
      $i = $map[$field] ?? NULL;
      if ($i === NULL || !array_key_exists($i, $row)) {
        return NULL;
      }
      $v = trim((string) $row[$i]);
      return $v === '' ? NULL : $v;
    };

    $date = $this->toIsoDate($value('date'));
    $competition = $value('competition') ?? '';
    $watched = $value('watched') ?? '';
    $homeTeam = $value('home_team');
    $awayTeam = $value('away_team');
    $homeScore = $this->toInt($value('home_score'));
    $awayScore = $this->toInt($value('away_score'));
    $rating = $this->toInt($value('rating'));
    $motm = $value('motm');
    $notes = $value('notes');

    // Ignore les lignes totalement vides (lignes résiduelles du classeur).
    $hasContent = $date !== NULL
      || $competition !== ''
      || $watched !== ''
      || $homeTeam !== NULL
      || $awayTeam !== NULL
      || $rating !== NULL
      || $motm !== NULL
      || $notes !== NULL;

    if (!$hasContent) {
      return NULL;
    }

    return new MatchRecord(
      $gid,
      $index,
      $season,
      $date,
      $competition,
      $watched,
      $homeTeam,
      $awayTeam,
      $homeScore,
      $awayScore,
      $rating,
      $motm,
      $notes,
    );
  }

  /**
   * Convertit une date jj/mm/aaaa en ISO (Y-m-d).
   *
   * @param string|null $raw
   *   Valeur brute.
   *
   * @return string|null
   *   Date ISO, ou NULL si absente ou invalide.
   */
  private function toIsoDate(?string $raw): ?string {
    if ($raw === NULL) {
      return NULL;
    }
    $date = \DateTimeImmutable::createFromFormat('!d/m/Y', $raw);
    $errors = \DateTimeImmutable::getLastErrors();
    if ($date === FALSE) {
      return NULL;
    }
    if (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) {
      return NULL;
    }
    return $date->format('Y-m-d');
  }

  /**
   * Convertit une valeur en entier, ou NULL si non numérique.
   *
   * @param string|null $raw
   *   Valeur brute.
   *
   * @return int|null
   *   Entier, ou NULL.
   */
  private function toInt(?string $raw): ?int {
    if ($raw === NULL) {
      return NULL;
    }
    if (preg_match('/^-?\d+$/', $raw) !== 1) {
      return NULL;
    }
    return (int) $raw;
  }

}
