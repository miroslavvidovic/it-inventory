<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Model\Table\AssetsTable;
use Cake\ORM\Entity;

/**
 * @property string $inventory_number
 * @property string|null $manufacturer
 * @property string|null $model
 * @property string|null $serial_number
 * @property string $status
 * @property int|null $employee_id
 */
class Asset extends Entity
{
    protected array $_accessible = [
        'inventory_number' => true,
        'category_id' => true,
        'manufacturer' => true,
        'model' => true,
        'serial_number' => true,
        'purchase_date' => true,
        'purchase_price' => true,
        'warranty_until' => true,
        'status' => true,
        'location_id' => true,
        'employee_id' => true,
        'note' => true,
    ];

    protected array $_virtual = ['name', 'label', 'status_label'];

    /**
     * Proizvođač + model, npr. "Dell Latitude 5440".
     */
    protected function _getName(): string
    {
        $manufacturer = trim((string)$this->manufacturer);
        $model = trim((string)$this->model);
        if ($model !== '' && ($manufacturer === '' || stripos($model, $manufacturer) === 0 || str_starts_with($model, 'Sklopljeni'))) {
            $name = $model;
        } else {
            $name = trim($manufacturer . ' ' . $model);
        }
        if ($name === '' && $this->has('category')) {
            $name = (string)$this->category?->name;
        }

        return $name;
    }

    /**
     * Inventarni broj + naziv, za liste i istoriju.
     */
    protected function _getLabel(): string
    {
        $name = $this->name;

        return $name === '' ? (string)$this->inventory_number : $this->inventory_number . ' – ' . $name;
    }

    protected function _getStatusLabel(): string
    {
        return AssetsTable::STATUSES[$this->status] ?? (string)$this->status;
    }
}
