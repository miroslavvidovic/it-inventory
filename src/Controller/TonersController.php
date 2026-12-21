<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\TonerMovementsTable;
use App\Model\Table\TonersTable;
use Cake\Http\Exception\BadRequestException;
use Cake\I18n\Date;
use RuntimeException;

/**
 * Toneri: šifarnik sa stanjem, prijem, izdavanje na štampač, korekcija i potrošnja.
 *
 * @property \App\Model\Table\TonersTable $Toners
 */
class TonersController extends AppController
{
    public function index()
    {
        $filters = [
            'q' => trim((string)$this->request->getQuery('q')),
            'low' => (string)$this->request->getQuery('low'),
            'color' => (string)$this->request->getQuery('color'),
        ];
        $query = $this->Toners->find()->contain(['Assets'])->orderBy(['Toners.name' => 'ASC']);
        foreach (\App\Model\Table\AssetsTable::searchTerms($filters['q']) as $term) {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
            $query->where(['OR' => [
                'Toners.name LIKE' => $like,
                'Toners.part_number LIKE' => $like,
                'Toners.note LIKE' => $like,
                'Toners.id IN' => $this->Toners->getConnection()->selectQuery('at.toner_id', ['at' => 'assets_toners'])
                    ->innerJoin(['a' => 'assets'], ['a.id = at.asset_id'])
                    ->where(['OR' => ['a.inventory_number LIKE' => $like, 'a.title LIKE' => $like, 'a.model LIKE' => $like]]),
            ]]);
        }
        if ($filters['low'] === '1') {
            $query->find('low');
        }
        if ($filters['color'] !== '') {
            $query->where(['Toners.color' => $filters['color']]);
        }
        $toners = $query->all();

        // Izdato ove godine, po toneru
        $year = Date::now()->startOfYear();
        $issued = $this->fetchTable('TonerMovements')->find()
            ->select(['toner_id', 'qty' => $this->Toners->find()->func()->sum('-quantity')])
            ->where(['type' => 'izdavanje', 'movement_date >=' => $year])
            ->groupBy(['toner_id'])
            ->all()
            ->combine('toner_id', 'qty')
            ->toArray();

        $lowCount = $this->Toners->find('low')->count();
        $this->set(compact('toners', 'filters', 'issued', 'lowCount'));
        $this->set('colors', TonersTable::COLORS);
        $this->set('year', Date::now()->format('Y'));
    }

    public function view(?string $id = null)
    {
        $toner = $this->Toners->get($id, contain: ['Assets' => ['Locations', 'Employees']]);
        $movements = $this->fetchTable('TonerMovements')->find()
            ->where(['toner_id' => $toner->id])
            ->orderBy(['movement_date' => 'DESC', 'TonerMovements.id' => 'DESC'])
            ->limit(200)
            ->all();
        $this->set(compact('toner', 'movements'));
    }

    public function add()
    {
        $toner = $this->Toners->newEntity(['color' => 'black', 'kind' => 'toner', 'min_stock' => 1], ['validate' => false]);
        if ($this->request->is('post')) {
            $toner = $this->Toners->patchEntity($toner, $this->printerIds($this->request->getData()), ['associated' => ['Assets']]);
            $initial = max(0, (int)$this->request->getData('initial_stock'));
            if ($this->Toners->save($toner)) {
                if ($initial > 0) {
                    $this->move((int)$toner->id, 'prijem', $initial, [
                        'movement_date' => Date::now(),
                        'unit_price' => $toner->unit_price,
                        'note' => 'Početno stanje',
                    ]);
                }
                $this->Flash->success('Toner „' . $toner->name . '" je dodat.');

                return $this->redirect(['action' => 'view', $toner->id]);
            }
            $this->Flash->error('Toner nije sačuvan. Proverite polja.');
        }
        $this->setForm($toner);
    }

    public function edit(?string $id = null)
    {
        $toner = $this->Toners->get($id, contain: ['Assets']);
        if ($this->request->is(['post', 'put', 'patch'])) {
            $toner = $this->Toners->patchEntity($toner, $this->printerIds($this->request->getData()), ['associated' => ['Assets']]);
            if ($this->Toners->save($toner)) {
                $this->Flash->success('Toner je sačuvan.');

                return $this->redirect(['action' => 'view', $toner->id]);
            }
            $this->Flash->error('Toner nije sačuvan. Proverite polja.');
        }
        $this->setForm($toner);
    }

    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $toner = $this->Toners->get($id);
        if ($this->Toners->delete($toner)) {
            $this->Flash->success('Toner „' . $toner->name . '" je obrisan zajedno sa evidencijom prijema i izdavanja.');
        } else {
            $this->Flash->error('Toner nije obrisan.');
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Prijem tonera na stanje (nabavka).
     */
    public function receive(?string $id = null)
    {
        $toner = $id ? $this->Toners->get($id) : null;
        if ($this->request->is('post')) {
            $data = $this->request->getData();
            try {
                $tonerId = (int)($data['toner_id'] ?? 0);
                $qty = (int)($data['quantity'] ?? 0);
                if ($qty < 1) {
                    throw new RuntimeException('Količina mora biti bar 1.');
                }
                $price = ($data['unit_price'] ?? '') === '' ? null : (float)str_replace(',', '.', (string)$data['unit_price']);
                $this->move($tonerId, 'prijem', $qty, [
                    'movement_date' => $data['movement_date'] ?: Date::now(),
                    'unit_price' => $price,
                    'supplier' => trim((string)($data['supplier'] ?? '')) ?: null,
                    'note' => trim((string)($data['note'] ?? '')) ?: null,
                ]);
                $this->Flash->success('Prijem je upisan.');

                return $this->redirect(['action' => 'view', $tonerId]);
            } catch (RuntimeException $e) {
                $this->Flash->error($e->getMessage());
            }
        }
        $this->set('toner', $toner);
        $this->set('tonerList', $this->tonerOptions());
    }

    /**
     * Izdavanje tonera za štampač (potrošnja).
     */
    public function issue(?string $id = null)
    {
        $assetsTable = $this->fetchTable('Assets');
        if ($this->request->is('post')) {
            $data = $this->request->getData();
            try {
                $tonerId = (int)($data['toner_id'] ?? 0);
                $assetId = (int)($data['asset_id'] ?? 0);
                $qty = (int)($data['quantity'] ?? 0);
                if ($qty < 1) {
                    throw new RuntimeException('Količina mora biti bar 1.');
                }
                if (!$assetId) {
                    throw new RuntimeException('Izaberite štampač.');
                }
                $printer = $assetsTable->get($assetId, contain: ['Locations', 'Employees' => ['Sectors'], 'Toners']);
                $movement = $this->move($tonerId, 'izdavanje', -$qty, [
                    'movement_date' => $data['movement_date'] ?: Date::now(),
                    'asset_id' => $printer->id,
                    'asset_label' => mb_substr($printer->label, 0, 255),
                    'sector_name' => $printer->employee?->sector?->name,
                    'location_name' => $printer->location?->name,
                    'employee_name' => $printer->employee?->full_name,
                    'note' => trim((string)($data['note'] ?? '')) ?: null,
                ]);
                $toner = $this->Toners->get($tonerId);

                // Ako toner još nije vezan za ovaj štampač, veže se automatski
                $linked = array_map(fn($t) => (int)$t->id, (array)$printer->toners);
                if (!in_array($tonerId, $linked, true)) {
                    $this->Toners->getAssociation('Assets')->link($toner, [$assetsTable->get($printer->id)]);
                }
                $assetsTable->writeLog($printer, 'toner', [
                    'Toner' => ['—', $toner->name . ' × ' . $qty],
                ], $this->logOptions()['_user'], (int)$printer->id);

                $this->Flash->success('Izdato: ' . $toner->name . ' × ' . $qty . ' za ' . $printer->inventory_number
                    . '. Na stanju: ' . $movement->stock_after . '.');
                $back = $this->request->getData('back') === 'asset'
                    ? ['controller' => 'Assets', 'action' => 'view', $printer->id, '#' => 'toneri']
                    : ['action' => 'index'];

                return $this->redirect($back);
            } catch (RuntimeException $e) {
                $this->Flash->error($e->getMessage());
            }
        }

        $printers = $assetsTable->find('printers')->contain(['Toners'])->all();
        $this->set('printers', $printers);
        $this->set('tonerList', $this->Toners->find()->orderBy(['name' => 'ASC'])->all());
        $this->set('selectedToner', $id ?? $this->request->getData('toner_id'));
        $this->set('selectedAsset', $this->request->getQuery('asset_id') ?? $this->request->getData('asset_id'));
        $this->set('back', (string)$this->request->getQuery('back', $this->request->getData('back', '')));
    }

    /**
     * Korekcija stanja posle prebrojavanja (inventure).
     */
    public function adjust(?string $id = null)
    {
        $toner = $this->Toners->get($id);
        if ($this->request->is(['post', 'put'])) {
            $actual = $this->request->getData('actual_stock');
            if ($actual === '' || $actual === null || !is_numeric($actual) || (int)$actual < 0) {
                $this->Flash->error('Unesite stvarno stanje (0 ili više).');
            } else {
                $diff = (int)$actual - (int)$toner->stock;
                if ($diff === 0) {
                    $this->Flash->success('Stanje je već tačno, ništa nije menjano.');
                } else {
                    $this->move((int)$toner->id, 'korekcija', $diff, [
                        'movement_date' => Date::now(),
                        'note' => trim((string)$this->request->getData('note')) ?: 'Prebrojavanje',
                    ]);
                    $this->Flash->success('Stanje je ispravljeno na ' . (int)$actual . '.');
                }

                return $this->redirect(['action' => 'view', $toner->id]);
            }
        }
        $this->set(compact('toner'));
    }

    /**
     * Storno pogrešno upisanog prijema/izdavanja: zapis se briše, a stanje vraća.
     */
    public function cancelMovement(?string $id = null)
    {
        $this->request->allowMethod(['post']);
        $movements = $this->fetchTable('TonerMovements');
        $movement = $movements->get($id);
        $this->Toners->getConnection()->transactional(function () use ($movements, $movement) {
            $toner = $this->Toners->find()->where(['Toners.id' => $movement->toner_id])->epilog('FOR UPDATE')->firstOrFail();
            $toner->set('stock', (int)$toner->stock - (int)$movement->quantity, ['guard' => false]);
            $this->Toners->saveOrFail($toner, ['atomic' => false]);
            $movements->deleteOrFail($movement, ['atomic' => false]);
        });
        $this->Flash->success('Zapis je storniran i stanje je vraćeno.');

        return $this->redirect($this->referer(['action' => 'view', $movement->toner_id], true));
    }

    /**
     * Izveštaj o potrošnji: po štampaču, toneru, sektoru ili mesecu, za izabrani period.
     */
    public function consumption()
    {
        $from = $this->dateParam('from', Date::now()->startOfYear());
        $to = $this->dateParam('to', Date::now());
        $group = (string)$this->request->getQuery('group', 'printer');
        $groups = [
            'printer' => ['Štampač', 'COALESCE(asset_label, \'(obrisan štampač)\')'],
            'toner' => ['Toner', 'Toners.name'],
            'sector' => ['Sektor', 'COALESCE(sector_name, \'— bez sektora —\')'],
            'location' => ['Lokacija', 'COALESCE(location_name, \'— bez lokacije —\')'],
            'month' => ['Mesec', "DATE_FORMAT(movement_date, '%Y-%m')"],
        ];
        if (!isset($groups[$group])) {
            $group = 'printer';
        }
        [$groupLabel, $expr] = $groups[$group];

        $movements = $this->fetchTable('TonerMovements');
        $q = $movements->find();
        $rows = $q
            ->select([
                'label' => $q->expr($expr),
                'qty' => $q->func()->sum('-TonerMovements.quantity'),
                'cost' => $q->expr('SUM(-TonerMovements.quantity * COALESCE(TonerMovements.unit_price, 0))'),
                'unpriced' => $q->expr('SUM(CASE WHEN TonerMovements.unit_price IS NULL THEN -TonerMovements.quantity ELSE 0 END)'),
            ])
            ->innerJoinWith('Toners')
            ->where([
                'TonerMovements.type' => 'izdavanje',
                'TonerMovements.movement_date >=' => $from,
                'TonerMovements.movement_date <=' => $to,
            ])
            ->groupBy([$q->expr($expr)])
            ->orderBy($group === 'month' ? ['label' => 'ASC'] : ['qty' => 'DESC', 'label' => 'ASC'])
            ->disableHydration()
            ->all()
            ->toList();

        if ($this->request->getQuery('format') === 'csv') {
            $out = fopen('php://temp', 'r+');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [$groupLabel, 'Komada', 'Trošak'], ';', '"', '');
            foreach ($rows as $r) {
                fputcsv($out, [$r['label'], (int)$r['qty'], number_format((float)$r['cost'], 2, ',', '')], ';', '"', '');
            }
            rewind($out);
            $csv = (string)stream_get_contents($out);

            return $this->response->withType('csv')->withCharset('UTF-8')->withStringBody($csv)
                ->withDownload('potrosnja-tonera-' . $from->format('Y-m-d') . '-' . $to->format('Y-m-d') . '.csv');
        }

        $this->set(compact('rows', 'from', 'to', 'group', 'groupLabel'));
        $this->set('groups', array_map(fn($g) => $g[0], $groups));
    }

    // ------------------------------------------------------------------

    /**
     * Jedna promena stanja, u transakciji, sa zaključavanjem reda tonera.
     *
     * @param array<string, mixed> $extra
     */
    protected function move(int $tonerId, string $type, int $quantity, array $extra = []): \App\Model\Entity\TonerMovement
    {
        if (!isset(TonerMovementsTable::TYPES[$type]) || $quantity === 0) {
            throw new BadRequestException('Neispravna promena stanja.');
        }
        $movements = $this->fetchTable('TonerMovements');
        $user = $this->currentUser();

        return $this->Toners->getConnection()->transactional(function () use ($tonerId, $type, $quantity, $extra, $movements, $user) {
            $toner = $this->Toners->find()->where(['Toners.id' => $tonerId])->epilog('FOR UPDATE')->first();
            if ($toner === null) {
                throw new RuntimeException('Izaberite toner.');
            }
            $newStock = (int)$toner->stock + $quantity;
            if ($newStock < 0) {
                throw new RuntimeException('Nema dovoljno na stanju: ' . $toner->name . ' ima ' . (int)$toner->stock . ' kom.');
            }
            if ($type === 'izdavanje' && !array_key_exists('unit_price', $extra)) {
                $extra['unit_price'] = $toner->unit_price;
            }
            $movement = $movements->newEmptyEntity();
            $movement->patch([
                'toner_id' => $toner->id,
                'type' => $type,
                'quantity' => $quantity,
                'stock_after' => $newStock,
                'user_id' => $user->getIdentifier(),
                'user_name' => (string)($user['full_name'] ?? $user['username']),
            ] + $extra, ['guard' => false]);
            $movements->saveOrFail($movement, ['atomic' => false]);

            $toner->set('stock', $newStock, ['guard' => false]);
            if ($type === 'prijem' && ($extra['unit_price'] ?? null) !== null) {
                $toner->set('unit_price', $extra['unit_price'], ['guard' => false]);
            }
            $this->Toners->saveOrFail($toner, ['atomic' => false]);

            return $movement;
        });
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function printerIds(array $data): array
    {
        $ids = array_map('intval', array_filter((array)($data['assets']['_ids'] ?? [])));
        $data['assets'] = ['_ids' => array_values(array_unique($ids))];

        return $data;
    }

    protected function setForm($toner): void
    {
        $this->set('toner', $toner);
        $this->set('printers', $this->fetchTable('Assets')->find('printers')->all());
        $this->set('colors', TonersTable::COLORS);
        $this->set('kinds', TonersTable::KINDS);
        $this->render('form');
    }

    /**
     * @return array<int, string>
     */
    protected function tonerOptions(): array
    {
        $list = [];
        foreach ($this->Toners->find()->orderBy(['name' => 'ASC'])->all() as $t) {
            $list[$t->id] = $t->label . ' (na stanju: ' . (int)$t->stock . ')';
        }

        return $list;
    }

    protected function dateParam(string $key, Date $default): Date
    {
        $value = (string)$this->request->getQuery($key);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            try {
                return Date::parse($value);
            } catch (\Throwable) {
                return $default;
            }
        }

        return $default;
    }
}
