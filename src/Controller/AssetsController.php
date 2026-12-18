<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\AssetsTable;
use Cake\I18n\Date;

/**
 * @property \App\Model\Table\AssetsTable $Assets
 */
class AssetsController extends AppController
{
    protected array $paginate = [
        'limit' => 50,
        'sortableFields' => [
            'Assets.inventory_number', 'Assets.title', 'Categories.name', 'Assets.manufacturer', 'Assets.model',
            'Assets.serial_number', 'Assets.status', 'Locations.name', 'Employees.last_name',
            'Assets.purchase_date', 'Assets.warranty_until',
        ],
        'order' => ['Assets.inventory_number' => 'ASC'],
    ];

    public function index()
    {
        $filters = $this->filters();
        $query = $this->Assets->find('filtered', filters: $filters);
        $assets = $this->paginate($query);

        $counts = $this->Assets->find()
            ->select(['status', 'cnt' => $this->Assets->find()->func()->count('*')])
            ->groupBy(['status'])
            ->all()
            ->combine('status', 'cnt')
            ->toArray();

        $this->set(compact('assets', 'filters', 'counts'));
        $this->setLists();
    }

    public function view(?string $id = null)
    {
        $asset = $this->Assets->get($id, contain: ['Categories', 'Locations', 'Employees' => ['Sectors'], 'AssetLogs']);
        $reverses = $this->fetchTable('Reverses')->find()
            ->innerJoinWith('ReverseItems', fn($q) => $q->where(['ReverseItems.asset_id' => $asset->id]))
            ->orderBy(['Reverses.issue_date' => 'DESC', 'Reverses.id' => 'DESC'])
            ->distinct(['Reverses.id'])
            ->all();
        $this->set(compact('asset', 'reverses'));
    }

    public function add()
    {
        $asset = $this->Assets->newEmptyEntity();
        $asset->status = 'na_skladistu';
        if ($this->request->is('post')) {
            $asset = $this->Assets->patchEntity($asset, $this->request->getData());
            if ($this->Assets->save($asset, $this->logOptions())) {
                $this->Flash->success('Sredstvo je dodato.');
                if ($this->request->getData('save_and_new')) {
                    return $this->redirect(['action' => 'add']);
                }

                return $this->redirect(['action' => 'view', $asset->id]);
            }
            $this->Flash->error('Sredstvo nije sačuvano. Proverite polja.');
        }
        $this->set(compact('asset'));
        $this->setLists();
        $this->render('form');
    }

    public function edit(?string $id = null)
    {
        $asset = $this->Assets->get($id);
        if ($this->request->is(['post', 'put', 'patch'])) {
            $asset = $this->Assets->patchEntity($asset, $this->request->getData());
            if ($this->Assets->save($asset, $this->logOptions())) {
                $this->Flash->success('Sredstvo je sačuvano.');

                return $this->redirect(['action' => 'view', $asset->id]);
            }
            $this->Flash->error('Sredstvo nije sačuvano. Proverite polja.');
        }
        $this->set(compact('asset'));
        $this->setLists();
        $this->render('form');
    }

    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $asset = $this->Assets->get($id);
        if ($this->Assets->delete($asset, $this->logOptions())) {
            $this->Flash->success('Sredstvo je obrisano.');
        } else {
            $this->Flash->error('Sredstvo nije obrisano.');
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * Brza izmena naziva iz liste (AJAX). Vraća JSON sa novim nazivom.
     */
    public function rename(?string $id = null)
    {
        $this->request->allowMethod(['post']);
        $asset = $this->Assets->get($id);
        $asset = $this->Assets->patchEntity($asset, ['title' => trim((string)$this->request->getData('title'))], ['fields' => ['title']]);
        $ok = (bool)$this->Assets->save($asset, $this->logOptions());

        return $this->response->withType('json')->withStringBody((string)json_encode([
            'ok' => $ok,
            'title' => $asset->title,
            'hardware' => $asset->hardware,
            'error' => $ok ? null : implode(' ', \Cake\Utility\Hash::flatten($asset->getErrors())),
        ], JSON_UNESCAPED_UNICODE));
    }

    /**
     * Grupna izmena izabranih sredstava: status, lokacija, kategorija ili brisanje.
     * Svaka izmena se upisuje u istoriju pojedinačnog sredstva.
     */
    public function bulk()
    {
        $this->request->allowMethod(['post']);
        $ids = array_values(array_filter(array_map('intval', (array)$this->request->getData('ids'))));
        $field = (string)$this->request->getData('field');
        $value = $this->request->getData('value');
        $back = $this->referer(['action' => 'index'], true);

        if ($ids === []) {
            $this->Flash->error('Niste izabrali nijedno sredstvo.');

            return $this->redirect($back);
        }

        $assets = $this->Assets->find()->where(['Assets.id IN' => $ids])->all();
        $done = 0;

        if ($field === 'delete') {
            $this->Assets->getConnection()->transactional(function () use ($assets, &$done) {
                foreach ($assets as $asset) {
                    $this->Assets->deleteOrFail($asset, $this->logOptions(['atomic' => false]));
                    $done++;
                }
            });
            $this->Flash->success('Obrisano sredstava: ' . $done . '.');

            return $this->redirect($back);
        }

        if (!in_array($field, ['status', 'location_id', 'category_id'], true)) {
            $this->Flash->error('Izaberite šta menjate.');

            return $this->redirect($back);
        }
        if ($value === '' || $value === null) {
            $value = null;
            if ($field === 'status') {
                $this->Flash->error('Izaberite novi status.');

                return $this->redirect($back);
            }
        }

        $this->Assets->getConnection()->transactional(function () use ($assets, $field, $value, &$done) {
            foreach ($assets as $asset) {
                $asset = $this->Assets->patchEntity($asset, [$field => $value], ['fields' => [$field]]);
                $this->Assets->saveOrFail($asset, $this->logOptions(['atomic' => false]));
                $done++;
            }
        });
        $this->Flash->success('Izmenjeno sredstava: ' . $done . '.');

        return $this->redirect($back);
    }

    /**
     * Export trenutne liste (sa filterima) u CSV koji Excel otvara direktno.
     */
    public function export()
    {
        $filters = $this->filters();
        $assets = $this->Assets->find('filtered', filters: $filters)
            ->orderBy(['Assets.inventory_number' => 'ASC'])
            ->all();

        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF"); // BOM, da Excel prepozna UTF-8 (č, ć, ž, š, đ)
        $header = [
            'Inventarni broj', 'Naziv', 'Kategorija', 'Proizvođač', 'Model', 'Serijski broj', 'Status',
            'Lokacija', 'Zadužen', 'Datum nabavke', 'Nabavna cena', 'Garancija do', 'Napomena',
        ];
        fputcsv($out, $header, ';', '"', '');
        foreach ($assets as $a) {
            fputcsv($out, [
                $a->inventory_number,
                $a->title,
                $a->category?->name,
                $a->manufacturer,
                $a->model,
                $a->serial_number,
                $a->status_label,
                $a->location?->name,
                $a->employee?->full_name,
                $a->purchase_date?->format('d.m.Y.'),
                $a->purchase_price === null ? '' : number_format((float)$a->purchase_price, 2, ',', ''),
                $a->warranty_until?->format('d.m.Y.'),
                $a->note,
            ], ';', '"', '');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);

        $name = 'it-sredstva-' . Date::now()->format('Y-m-d') . '.csv';

        return $this->response
            ->withType('csv')
            ->withCharset('UTF-8')
            ->withStringBody($csv)
            ->withDownload($name);
    }

    /**
     * @return array<string, string>
     */
    protected function filters(): array
    {
        $filters = [];
        foreach (['q', 'category_id', 'location_id', 'employee_id', 'status'] as $key) {
            $filters[$key] = trim((string)$this->request->getQuery($key));
        }

        return $filters;
    }

    protected function setLists(): void
    {
        $this->set('categories', $this->Assets->Categories->find('list')->orderBy(['name' => 'ASC'])->all());
        $this->set('locations', $this->Assets->Locations->find('list')->orderBy(['name' => 'ASC'])->all());
        $this->set('employees', $this->Assets->Employees->find('list')
            ->orderBy(['last_name' => 'ASC', 'first_name' => 'ASC'])->all());
        $this->set('statuses', AssetsTable::STATUSES);
    }
}
