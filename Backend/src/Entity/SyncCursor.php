<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\SyncCursorRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * How far a sync has got, so that the next run continues from there.
 */
#[ORM\Entity(repositoryClass: SyncCursorRepository::class)]
class SyncCursor
{
    #[ORM\Id, ORM\Column(length: 50)]
    private string $name;

    /** Modification time of the last record reached, in UTC as sent to the API. */
    #[ORM\Column(length: 20)]
    private string $position;

    public function __construct(string $name, string $position)
    {
        $this->name = $name;
        $this->position = $position;
    }

    public function getPosition(): string
    {
        return $this->position;
    }

    public function setPosition(string $position): static
    {
        $this->position = $position;
        return $this;
    }
}
