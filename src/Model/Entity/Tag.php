<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $name
 * @property string $color
 */
class Tag extends Entity
{
    protected array $_accessible = [
        'name' => true,
        'color' => true,
    ];

    protected function _setName(?string $name): string
    {
        return trim((string)preg_replace('/\s+/u', ' ', (string)$name));
    }
}
