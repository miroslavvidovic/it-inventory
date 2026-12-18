<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Jedan odlazak sredstva na servis (ili popravka na licu mesta).
 *
 * @property \Cake\I18n\Date $sent_date
 * @property \Cake\I18n\Date|null $returned_date
 * @property bool $is_open
 */
class AssetService extends Entity
{
    protected array $_accessible = [
        'sent_date' => true,
        'returned_date' => true,
        'problem' => true,
        'work_done' => true,
        'vendor' => true,
        'cost' => true,
    ];

    protected array $_virtual = ['is_open'];

    protected function _getIsOpen(): bool
    {
        return empty($this->returned_date);
    }
}
