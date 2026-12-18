<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Tagovi: slobodne oznake za opremu (npr. "Rezerva", "Za otpis 2027", "Kancelarija direktora").
 */
class TagsTable extends Table
{
    /** Boje taga: ključ => naziv */
    public const COLORS = [
        'gray' => 'Siva',
        'blue' => 'Plava',
        'teal' => 'Tirkizna',
        'green' => 'Zelena',
        'yellow' => 'Žuta',
        'orange' => 'Narandžasta',
        'red' => 'Crvena',
        'purple' => 'Ljubičasta',
    ];

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('tags');
        $this->setDisplayField('name');
        $this->addBehavior('Timestamp');
        $this->belongsToMany('Assets', ['joinTable' => 'assets_tags']);
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->scalar('name')
            ->maxLength('name', 50, 'Tag može imati najviše 50 znakova.')
            ->requirePresence('name', 'create')
            ->notEmptyString('name', 'Unesite naziv taga.')
            ->inList('color', array_keys(self::COLORS), 'Izaberite boju.');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['name'], 'Tag sa ovim nazivom već postoji.'));

        return $rules;
    }

    /**
     * Vraća ID-jeve tagova za date nazive; one kojih nema napravi (siva boja).
     *
     * @param list<string> $names
     * @return list<int>
     */
    public function idsForNames(array $names): array
    {
        $ids = [];
        foreach ($names as $name) {
            $name = trim((string)preg_replace('/\s+/u', ' ', (string)$name));
            if ($name === '') {
                continue;
            }
            $name = mb_substr($name, 0, 50);
            $tag = $this->find()->where(['name' => $name])->first();
            if ($tag === null) {
                $tag = $this->saveOrFail($this->newEntity(['name' => $name, 'color' => 'gray']));
            }
            $ids[] = (int)$tag->id;
        }

        return array_values(array_unique($ids));
    }
}
