<?php
declare(strict_types=1);

namespace App\Model\Entity;

use App\Model\Table\AssetsTable;
use Cake\ORM\Entity;

/**
 * @property string $inventory_number
 * @property string|null $title
 * @property string $name
 * @property string $hardware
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
        'title' => true,
        'category_id' => true,
        'manufacturer' => true,
        'model' => true,
        'serial_number' => true,
        'os' => true,
        'ip_address' => true,
        'mac_address' => true,
        'cpu' => true,
        'ram' => true,
        'storage' => true,
        'purchase_date' => true,
        'purchase_price' => true,
        'warranty_until' => true,
        'status' => true,
        'location_id' => true,
        'employee_id' => true,
        'note' => true,
        'tags' => true,
    ];

    protected array $_virtual = ['name', 'hardware', 'label', 'status_label'];

    /**
     * Naziv za prikaz: ručno uneti naziv, a ako ga nema, proizvođač + model.
     */
    protected function _getName(): string
    {
        $title = trim((string)$this->title);
        if ($title !== '') {
            return $title;
        }
        $hardware = $this->hardware;
        if ($hardware === '' && $this->has('category')) {
            $hardware = (string)$this->category?->name;
        }

        return $hardware;
    }

    /**
     * Proizvođač + model, npr. "Dell Latitude 5440".
     */
    protected function _getHardware(): string
    {
        $manufacturer = trim((string)$this->manufacturer);
        $model = trim((string)$this->model);
        if ($model !== '' && ($manufacturer === '' || stripos($model, $manufacturer) === 0 || str_starts_with($model, 'Sklopljeni'))) {
            $name = $model;
        } else {
            $name = trim($manufacturer . ' ' . $model);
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

    /**
     * MAC adresa u obliku AA:BB:CC:DD:EE:FF (prihvata i crtice, tačke ili bez razmaka).
     */
    protected function _setMacAddress(?string $mac): ?string
    {
        $mac = trim((string)$mac);
        if ($mac === '') {
            return null;
        }
        $hex = strtoupper((string)preg_replace('/[^0-9A-Fa-f]/', '', $mac));
        if (strlen($hex) === 12) {
            return implode(':', str_split($hex, 2));
        }

        return $mac;
    }
}
