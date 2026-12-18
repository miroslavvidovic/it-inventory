<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property string $first_name
 * @property string $last_name
 * @property string $full_name
 */
class Employee extends Entity
{
    protected array $_accessible = [
        'first_name' => true,
        'last_name' => true,
        'position' => true,
        'sector_id' => true,
        'email' => true,
        'phone' => true,
        'active' => true,
    ];

    protected array $_virtual = ['full_name'];

    protected function _getFullName(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));
    }
}
