<?php

declare(strict_types=1);

namespace App\Enum;

enum CommitteeField: string
{
    case Endpoint = 'Commissie';
    case Id = 'Id';
    case Number = 'Nummer';
    case Abbreviation = 'Afkorting';
    case DutchName = 'NaamNL';
    case EnglishName = 'NaamEN';
    case Type = 'Soort';
    case ActiveFrom = 'DatumActief';
    case ActiveUntil = 'DatumInactief';
    case ModifiedAt = 'GewijzigdOp';
    case ApiModifiedAt = 'ApiGewijzigdOp';
    case Deleted = 'Verwijderd';
}
