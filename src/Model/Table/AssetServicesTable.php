<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

class AssetServicesTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('asset_services');
        $this->addBehavior('Timestamp');
        $this->belongsTo('Assets');
        $this->belongsTo('Users');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->date('sent_date', ['ymd'], 'Neispravan datum.')
            ->requirePresence('sent_date', 'create')
            ->notEmptyDate('sent_date', 'Unesite datum.')
            ->date('returned_date', ['ymd'], 'Neispravan datum.')
            ->allowEmptyDate('returned_date')
            ->add('returned_date', 'afterSent', [
                'rule' => fn($value, $context) => empty($value) || empty($context['data']['sent_date'])
                    || (string)$value >= (string)$context['data']['sent_date'],
                'message' => 'Datum povratka ne može biti pre datuma slanja.',
            ])
            ->scalar('problem')
            ->maxLength('problem', 255)
            ->requirePresence('problem', 'create')
            ->notEmptyString('problem', 'Opišite kvar ili razlog servisa.')
            ->scalar('work_done')->allowEmptyString('work_done')
            ->scalar('vendor')->maxLength('vendor', 150)->allowEmptyString('vendor')
            ->decimal('cost', null, 'Unesite iznos, npr. 85.00')->allowEmptyString('cost')
            ->greaterThanOrEqual('cost', 0, 'Iznos ne može biti negativan.');
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->existsIn(['asset_id'], 'Assets'), ['errorField' => 'asset_id']);

        return $rules;
    }
}
