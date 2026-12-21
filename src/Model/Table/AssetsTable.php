<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\Asset;
use ArrayObject;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\I18n\Date;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use DateTimeInterface;

/**
 * Sredstva. Svaki unos, izmena i brisanje automatski se upisuje u istoriju (asset_logs),
 * ako se pri snimanju prosledi opcija '_user' (prijavljeni korisnik).
 */
class AssetsTable extends Table
{
    public const STATUSES = [
        'u_upotrebi' => 'U upotrebi',
        'na_skladistu' => 'Na skladištu',
        'na_servisu' => 'Na servisu',
        'otpisano' => 'Otpisano',
    ];

    /**
     * Polja koja se prate u istoriji i njihovi nazivi.
     */
    public const LOG_FIELDS = [
        'inventory_number' => 'Inventarni broj',
        'title' => 'Naziv',
        'category_id' => 'Kategorija',
        'manufacturer' => 'Proizvođač',
        'model' => 'Model',
        'serial_number' => 'Serijski broj',
        'os' => 'Operativni sistem',
        'ip_address' => 'IP adresa',
        'mac_address' => 'MAC adresa',
        'cpu' => 'Procesor',
        'ram' => 'RAM',
        'storage' => 'Disk',
        'purchase_date' => 'Datum nabavke',
        'purchase_price' => 'Nabavna cena',
        'warranty_until' => 'Garancija do',
        'status' => 'Status',
        'location_id' => 'Lokacija',
        'employee_id' => 'Zadužen',
        'note' => 'Napomena',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('assets');
        $this->setDisplayField('inventory_number');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Categories');
        $this->belongsTo('Locations');
        $this->belongsTo('Employees');
        $this->hasMany('AssetLogs', ['sort' => ['AssetLogs.created' => 'DESC', 'AssetLogs.id' => 'DESC']]);
        $this->belongsToMany('Tags', [
            'joinTable' => 'assets_tags',
            'sort' => ['Tags.name' => 'ASC'],
        ]);
        $this->belongsToMany('Toners', [
            'joinTable' => 'assets_toners',
            'sort' => ['Toners.name' => 'ASC'],
        ]);
        $this->hasMany('TonerMovements', [
            'sort' => ['TonerMovements.movement_date' => 'DESC', 'TonerMovements.id' => 'DESC'],
        ]);
        $this->hasMany('AssetServices', [
            'dependent' => true,
            'sort' => ['AssetServices.sent_date' => 'DESC', 'AssetServices.id' => 'DESC'],
        ]);
        $this->hasMany('AssetFiles', [
            'dependent' => true,
            'cascadeCallbacks' => true, // briše i fajlove sa diska
            'sort' => ['AssetFiles.created' => 'DESC'],
        ]);
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('inventory_number')
            ->maxLength('inventory_number', 50)
            ->requirePresence('inventory_number', 'create')
            ->notEmptyString('inventory_number', 'Unesite inventarni broj.')
            ->scalar('title')->maxLength('title', 150, 'Naziv može imati najviše 150 znakova.')->allowEmptyString('title')
            ->allowEmptyString('category_id')
            ->scalar('manufacturer')->maxLength('manufacturer', 100)->allowEmptyString('manufacturer')
            ->scalar('model')->maxLength('model', 100)->allowEmptyString('model')
            ->scalar('serial_number')->maxLength('serial_number', 100)->allowEmptyString('serial_number')
            ->scalar('os')->maxLength('os', 100)->allowEmptyString('os')
            ->ip('ip_address', 'both', 'Neispravna IP adresa, npr. 192.168.26.50')->allowEmptyString('ip_address')
            ->regex('mac_address', '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', 'Neispravna MAC adresa, npr. 00:1A:2B:3C:4D:5E')->allowEmptyString('mac_address')
            ->scalar('cpu')->maxLength('cpu', 150)->allowEmptyString('cpu')
            ->scalar('ram')->maxLength('ram', 50)->allowEmptyString('ram')
            ->scalar('storage')->maxLength('storage', 100)->allowEmptyString('storage')
            ->date('purchase_date', ['ymd'], 'Neispravan datum.')->allowEmptyDate('purchase_date')
            ->decimal('purchase_price', null, 'Unesite iznos, npr. 1250.00')->allowEmptyString('purchase_price')
            ->greaterThanOrEqual('purchase_price', 0, 'Cena ne može biti negativna.')
            ->date('warranty_until', ['ymd'], 'Neispravan datum.')->allowEmptyDate('warranty_until')
            ->inList('status', array_keys(self::STATUSES), 'Izaberite status.')
            ->allowEmptyString('location_id')
            ->allowEmptyString('employee_id')
            ->scalar('note')->allowEmptyString('note');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['inventory_number'], 'Ovaj inventarni broj već postoji.'));
        $rules->add($rules->existsIn(['category_id'], 'Categories'), ['errorField' => 'category_id']);
        $rules->add($rules->existsIn(['location_id'], 'Locations'), ['errorField' => 'location_id']);
        $rules->add($rules->existsIn(['employee_id'], 'Employees'), ['errorField' => 'employee_id']);

        return $rules;
    }

    /**
     * Pretraga i filteri za listu sredstava.
     *
     * @param array<string, mixed> $filters q, category_id, location_id, employee_id, status, os, tag_id
     */
    public function findFiltered(SelectQuery $query, array $filters = []): SelectQuery
    {
        $query->contain(['Categories', 'Locations', 'Employees', 'Tags']);
        if (($filters['tag_id'] ?? '') !== '') {
            $query->where(['Assets.id IN' => $this->getConnection()->selectQuery('asset_id', 'assets_tags')
                ->where(['tag_id' => (int)$filters['tag_id']])]);
        }

        // Svaka reč mora da se nađe u nekom od polja: "dell 3060" nalazi Dell OptiPlex 3060
        foreach (self::searchTerms((string)($filters['q'] ?? '')) as $term) {
            $query->where(['OR' => self::termConditions($term)]);
        }
        if (($filters['os'] ?? '') !== '') {
            $query->where($filters['os'] === 'none' ? ['Assets.os IS' => null] : ['Assets.os' => $filters['os']]);
        }
        foreach (['category_id', 'location_id', 'employee_id', 'status'] as $field) {
            $value = $filters[$field] ?? '';
            if ($value === '' || $value === null) {
                continue;
            }
            if ($value === 'none') {
                $query->where(["Assets.$field IS" => null]);
            } else {
                $query->where(["Assets.$field" => $value]);
            }
        }

        return $query;
    }

    /**
     * @return list<string>
     */
    public static function searchTerms(string $q): array
    {
        $terms = preg_split('/\s+/u', trim($q)) ?: [];

        return array_values(array_filter($terms, fn($t) => $t !== ''));
    }

    /**
     * @return array<string, string>
     */
    public static function termConditions(string $term): array
    {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';

        return [
            'Assets.inventory_number LIKE' => $like,
            'Assets.title LIKE' => $like,
            'Assets.manufacturer LIKE' => $like,
            'Assets.model LIKE' => $like,
            'Assets.serial_number LIKE' => $like,
            'Assets.os LIKE' => $like,
            'Assets.ip_address LIKE' => $like,
            'Assets.mac_address LIKE' => $like,
            'Assets.cpu LIKE' => $like,
            'Assets.note LIKE' => $like,
            'Employees.first_name LIKE' => $like,
            'Employees.last_name LIKE' => $like,
            'Categories.name LIKE' => $like,
            'Locations.name LIKE' => $like,
            'Assets.id IN' => \Cake\Datasource\ConnectionManager::get('default')->selectQuery('at.asset_id', ['at' => 'assets_tags'])
                ->innerJoin(['t' => 'tags'], ['t.id = at.tag_id'])
                ->where(['t.name LIKE' => $like]),
        ];
    }

    /**
     * Štampači: sredstva iz kategorije štampača ili ona kojima je dodeljen bar jedan toner.
     */
    public function findPrinters(SelectQuery $query): SelectQuery
    {
        $linked = $this->getConnection()->selectQuery('asset_id', 'assets_toners');

        return $query
            ->contain(['Categories', 'Locations', 'Employees' => ['Sectors']])
            ->leftJoinWith('Categories')
            ->where(['OR' => [
                ['Categories.name LIKE' => '%tamp%'],
                ['Categories.name LIKE' => '%rint%'],
                ['Assets.id IN' => $linked],
            ]])
            ->where(['Assets.status !=' => 'otpisano'])
            ->orderBy(['Assets.inventory_number' => 'ASC']);
    }

    // ---------------------------------------------------------------
    // Istorija izmena
    // ---------------------------------------------------------------

    public function beforeSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        $options['_isNew'] = $entity->isNew();
        $changes = [];
        if (!$entity->isNew()) {
            foreach (self::LOG_FIELDS as $field => $label) {
                if (!$entity->isDirty($field)) {
                    continue;
                }
                $old = $this->formatValue($field, $entity->getOriginal($field));
                $new = $this->formatValue($field, $entity->get($field));
                if ($old !== $new) {
                    $changes[$label] = [$old, $new];
                }
            }
        }
        if (!$entity->isNew() && $entity->isDirty('tags')) {
            $old = $this->Tags->find()
                ->innerJoinWith('Assets', fn($q) => $q->where(['Assets.id' => $entity->get('id')]))
                ->orderBy(['Tags.name' => 'ASC'])
                ->all()
                ->extract('name')
                ->toList();
            $new = array_map(fn($t) => $t->name, (array)$entity->get('tags'));
            sort($new);
            if ($old !== $new) {
                $changes['Tagovi'] = [$old ? implode(', ', $old) : '—', $new ? implode(', ', $new) : '—'];
            }
        }
        $options['_changes'] = $changes;
    }

    public function afterSave(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if (empty($options['_user'])) {
            return;
        }
        $isNew = (bool)($options['_isNew'] ?? false);
        $changes = (array)($options['_changes'] ?? []);
        $action = $options['_action'] ?? ($isNew ? 'kreirano' : 'izmenjeno');

        if (!$isNew && $changes === [] && !isset($options['_action'])) {
            return;
        }

        /** @var \App\Model\Entity\Asset $entity */
        $this->writeLog($entity, $action, $changes, $options['_user'], (int)$entity->id);
    }

    public function afterDelete(EventInterface $event, EntityInterface $entity, ArrayObject $options): void
    {
        if (empty($options['_user'])) {
            return;
        }
        /** @var \App\Model\Entity\Asset $entity */
        $this->writeLog($entity, 'obrisano', [], $options['_user'], null);
    }

    /**
     * @param \App\Model\Entity\Asset $asset
     * @param array<string, array{0: string, 1: string}> $changes
     * @param mixed $user Prijavljeni korisnik (identity)
     */
    public function writeLog(Asset $asset, string $action, array $changes, mixed $user, ?int $assetId): void
    {
        $log = $this->AssetLogs->newEntity([
            'asset_id' => $assetId,
            'asset_label' => mb_substr($asset->label, 0, 255),
            'user_id' => $user['id'] ?? null,
            'user_name' => (string)($user['full_name'] ?? $user['username'] ?? '?'),
            'action' => $action,
            'changes' => $changes === [] ? null : json_encode($changes, JSON_UNESCAPED_UNICODE),
        ]);
        $this->AssetLogs->saveOrFail($log);
    }

    /**
     * Vrednost polja u čitljivom obliku (naziv umesto ID-a, datum dd.mm.gggg.).
     */
    public function formatValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }
        switch ($field) {
            case 'category_id':
                return $this->lookupName($this->Categories->getTarget(), $value);
            case 'location_id':
                return $this->lookupName($this->Locations->getTarget(), $value);
            case 'employee_id':
                return $this->lookupName($this->Employees->getTarget(), $value);
            case 'status':
                return self::STATUSES[$value] ?? (string)$value;
            case 'purchase_price':
                return number_format((float)$value, 2, ',', '.');
        }
        if ($value instanceof DateTimeInterface || $value instanceof Date) {
            return $value->format('d.m.Y.');
        }

        return (string)$value;
    }

    protected function lookupName(Table $table, mixed $id): string
    {
        $row = $table->find()->where([$table->aliasField('id') => $id])->first();
        if ($row === null) {
            return '#' . $id;
        }

        return (string)$row->get($table->getDisplayField());
    }
}
