<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property string|null $changes JSON: {"Polje": ["stara", "nova"]}
 */
class AssetLog extends Entity
{
    protected array $_accessible = [
        'asset_id' => true,
        'asset_label' => true,
        'user_id' => true,
        'user_name' => true,
        'action' => true,
        'changes' => true,
    ];

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public function changeList(): array
    {
        if (empty($this->changes)) {
            return [];
        }
        $data = json_decode((string)$this->changes, true);

        return is_array($data) ? $data : [];
    }
}
