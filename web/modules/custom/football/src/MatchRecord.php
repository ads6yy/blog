<?php

declare(strict_types=1);

namespace Drupal\football;

/**
 * Valeur immuable représentant un match importé depuis le classeur.
 */
final class MatchRecord {

  /**
   * Construit un match.
   *
   * @param int $gid
   *   Identifiant de l'onglet source.
   * @param int $rowIndex
   *   Position de la ligne dans l'onglet (base 0).
   * @param string $season
   *   Libellé de la saison.
   * @param string|null $date
   *   Date ISO (Y-m-d) ou NULL si absente ou invalide.
   * @param string $competition
   *   Compétition.
   * @param string $watched
   *   Mode de visionnage (colonne « Vu »).
   * @param string|null $homeTeam
   *   Équipe à domicile, ou NULL (multiplex).
   * @param string|null $awayTeam
   *   Équipe visiteuse, ou NULL (multiplex).
   * @param int|null $homeScore
   *   Score à domicile, ou NULL.
   * @param int|null $awayScore
   *   Score visiteur, ou NULL.
   * @param int|null $rating
   *   Note sur 20, ou NULL.
   * @param string|null $motm
   *   Homme du match, ou NULL.
   * @param string|null $notes
   *   Remarques, ou NULL.
   */
  public function __construct(
    public readonly int $gid,
    public readonly int $rowIndex,
    public readonly string $season,
    public readonly ?string $date,
    public readonly string $competition,
    public readonly string $watched,
    public readonly ?string $homeTeam,
    public readonly ?string $awayTeam,
    public readonly ?int $homeScore,
    public readonly ?int $awayScore,
    public readonly ?int $rating,
    public readonly ?string $motm,
    public readonly ?string $notes,
  ) {}

  /**
   * Convertit le match en tableau de champs de la table football_match.
   *
   * @return array<string,mixed>
   *   Les champs, clés comprises.
   */
  public function toArray(): array {
    return [
      'gid' => $this->gid,
      'row_index' => $this->rowIndex,
      'season' => $this->season,
      'match_date' => $this->date,
      'competition' => $this->competition,
      'watched' => $this->watched,
      'home_team' => $this->homeTeam,
      'away_team' => $this->awayTeam,
      'home_score' => $this->homeScore,
      'away_score' => $this->awayScore,
      'rating' => $this->rating,
      'motm' => $this->motm,
      'notes' => $this->notes,
    ];
  }

}
