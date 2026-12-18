<?php
declare(strict_types=1);

namespace App\Model\Table;

use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\ORM\Table;

class AssetFilesTable extends Table
{
    /** Najveća dozvoljena veličina priloga (bajtova). */
    public const MAX_SIZE = 15 * 1024 * 1024;

    /** Dozvoljeni tipovi: ekstenzija => MIME tipovi koje prihvatamo. */
    public const ALLOWED = [
        'pdf' => ['application/pdf'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'webp' => ['image/webp'],
        'heic' => ['image/heic', 'image/heif', 'application/octet-stream'],
        'doc' => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls' => ['application/vnd.ms-excel', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'txt' => ['text/plain'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('asset_files');
        $this->addBehavior('Timestamp', ['events' => ['Model.beforeSave' => ['created' => 'new']]]);
        $this->belongsTo('Assets');
        $this->belongsTo('Users');
    }

    /**
     * Brisanje zapisa briše i fajl sa diska.
     */
    public function afterDelete(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        /** @var \App\Model\Entity\AssetFile $entity */
        $path = $entity->path();
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
