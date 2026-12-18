<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Prilog uz sredstvo (račun, garancija, fotografija...). Sam fajl je u UPLOADS.
 *
 * @property string $original_name
 * @property string $stored_name
 * @property string $mime_type
 * @property int $size
 */
class AssetFile extends Entity
{
    protected array $_accessible = [
        'description' => true,
    ];

    public function path(): string
    {
        return UPLOADS . $this->stored_name;
    }

    public function isImage(): bool
    {
        return str_starts_with((string)$this->mime_type, 'image/');
    }

    public function sizeLabel(): string
    {
        $size = (int)$this->size;
        if ($size >= 1048576) {
            return number_format($size / 1048576, 1, ',', '.') . ' MB';
        }

        return max(1, (int)round($size / 1024)) . ' KB';
    }

    public function extension(): string
    {
        return strtolower(pathinfo((string)$this->original_name, PATHINFO_EXTENSION));
    }
}
