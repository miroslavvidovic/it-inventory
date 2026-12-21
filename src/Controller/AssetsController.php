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
        $asset = $this->Assets->get($id, contain: [
            'Categories', 'Locations', 'Employees' => ['Sectors'], 'AssetLogs', 'AssetServices', 'AssetFiles', 'Tags', 'Toners',
        ]);
        $categoryName = mb_strtolower((string)$asset->category?->name);
        $isPrinter = $asset->toners || str_contains($categoryName, 'tamp') || str_contains($categoryName, 'print');
        $tonerMoves = [];
        $tonerYear = ['qty' => 0, 'cost' => 0.0];
        if ($isPrinter) {
            $moves = $this->fetchTable('TonerMovements');
            $tonerMoves = $moves->find()->contain(['Toners'])
                ->where(['TonerMovements.asset_id' => $asset->id, 'TonerMovements.type' => 'izdavanje'])
                ->orderBy(['movement_date' => 'DESC', 'TonerMovements.id' => 'DESC'])
                ->limit(10)
                ->all();
            $q = $moves->find();
            $row = $q->select([
                    'qty' => $q->func()->sum('-quantity'),
                    'cost' => $q->expr('SUM(-quantity * COALESCE(unit_price, 0))'),
                ])
                ->where(['asset_id' => $asset->id, 'type' => 'izdavanje', 'movement_date >=' => Date::now()->startOfYear()])
                ->disableHydration()
                ->first();
            $tonerYear = ['qty' => (int)($row['qty'] ?? 0), 'cost' => (float)($row['cost'] ?? 0)];
        }
        $this->set(compact('isPrinter', 'tonerMoves', 'tonerYear'));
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
            $asset = $this->Assets->patchEntity($asset, $this->withTags($this->request->getData()), ['associated' => ['Tags']]);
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
        $asset = $this->Assets->get($id, contain: ['Tags']);
        if ($this->request->is(['post', 'put', 'patch'])) {
            $asset = $this->Assets->patchEntity($asset, $this->withTags($this->request->getData()), ['associated' => ['Tags']]);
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
     * Formati nalepnica (mere u mm): naziv, širina, visina, kolona, redova,
     * gornja margina, leva margina, razmak između kolona.
     */
    public const LABEL_FORMATS = [
        'a4-3x8' => ['A4, 3 × 8 nalepnica (70 × 37 mm)', 70, 37, 3, 8, 0.5, 0, 0],
        'a4-3x7' => ['A4, 3 × 7 nalepnica (63,5 × 38,1 mm, L7160)', 63.5, 38.1, 3, 7, 15.15, 7.21, 2.54],
        'a4-2x7' => ['A4, 2 × 7 nalepnica (99,1 × 38,1 mm, L7163)', 99.1, 38.1, 2, 7, 15.15, 4.65, 2.54],
        'roll-62' => ['Traka 62 × 29 mm (Brother QL)', 62, 29, 1, 1, 0, 0, 0],
    ];

    /**
     * Štampa nalepnica sa QR kodom. Izabrana sredstva (ids[]) ili sva iz trenutne pretrage.
     */
    public function labels()
    {
        $ids = array_values(array_filter(array_map('intval', (array)$this->request->getQuery('ids'))));
        $query = $ids
            ? $this->Assets->find()->contain(['Categories'])->where(['Assets.id IN' => $ids])
            : $this->Assets->find('filtered', filters: $this->filters());
        $assets = $query->orderBy(['Assets.inventory_number' => 'ASC'])->limit(1000)->all();

        $format = (string)$this->request->getQuery('format', 'a4-3x8');
        if (!isset(self::LABEL_FORMATS[$format])) {
            $format = 'a4-3x8';
        }
        $skip = max(0, min(100, (int)$this->request->getQuery('skip', 0)));

        $options = new \chillerlan\QRCode\QROptions([
            'outputInterface' => \chillerlan\QRCode\Output\QRMarkupSVG::class,
            'outputBase64' => false,
            'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 1,
            'drawLightModules' => false,
            'connectPaths' => true,
            'svgAddXmlHeader' => false,
        ]);
        $codes = [];
        foreach ($assets as $asset) {
            $url = \Cake\Routing\Router::url(['controller' => 'Assets', 'action' => 'view', $asset->id], true);
            $codes[$asset->id] = (new \chillerlan\QRCode\QRCode($options))->render($url);
        }

        $this->viewBuilder()->setLayout('print');
        $this->set(compact('assets', 'codes', 'format', 'skip', 'ids'));
        $this->set('formats', self::LABEL_FORMATS);
        $this->set('company', (string)\Cake\Core\Configure::read('Company.name', ''));
        $this->set('filters', $ids ? [] : array_filter($this->filters(), fn($v) => $v !== ''));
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

        if ($field === 'tag_add' || $field === 'tag_remove') {
            $tags = $this->Assets->Tags;
            $tag = $tags->find()->where(['Tags.id' => (int)$value])->first();
            if ($tag === null) {
                $this->Flash->error('Izaberite tag.');

                return $this->redirect($back);
            }
            $this->Assets->getConnection()->transactional(function () use ($ids, $tag, $field, &$done) {
                $assets = $this->Assets->find()->contain(['Tags'])->where(['Assets.id IN' => $ids])->all();
                foreach ($assets as $asset) {
                    $current = array_map(fn($t) => (int)$t->id, (array)$asset->tags);
                    $has = in_array((int)$tag->id, $current, true);
                    if ($field === 'tag_add' && $has || $field === 'tag_remove' && !$has) {
                        continue;
                    }
                    $newIds = $field === 'tag_add'
                        ? array_merge($current, [(int)$tag->id])
                        : array_values(array_diff($current, [(int)$tag->id]));
                    $asset = $this->Assets->patchEntity($asset, ['tags' => ['_ids' => $newIds]], ['fields' => ['tags'], 'associated' => ['Tags']]);
                    $this->Assets->saveOrFail($asset, $this->logOptions(['atomic' => false]));
                    $done++;
                }
            });
            $this->Flash->success(($field === 'tag_add' ? 'Tag „' . $tag->name . '" dodat na ' : 'Tag „' . $tag->name . '" uklonjen sa ') . $done . ' sredstava.');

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
            'Inventarni broj', 'Naziv', 'Kategorija', 'Proizvođač', 'Model', 'Serijski broj',
            'Operativni sistem', 'IP adresa', 'MAC adresa', 'Procesor', 'RAM', 'Disk', 'Tagovi', 'Status',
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
                $a->os,
                $a->ip_address,
                $a->mac_address,
                $a->cpu,
                $a->ram,
                $a->storage,
                implode(', ', array_map(fn($t) => $t->name, (array)$a->tags)),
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
     * Tagovi iz forme: postojeći (tags[_ids][]) + novi upisani nazivi (new_tags[]), koji se odmah prave.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function withTags(array $data): array
    {
        $ids = array_map('intval', array_filter((array)($data['tags']['_ids'] ?? [])));
        $new = array_filter(array_map('strval', (array)($data['new_tags'] ?? [])));
        if ($new) {
            $ids = array_merge($ids, $this->Assets->Tags->getTarget()->idsForNames($new));
        }
        unset($data['new_tags']);
        $data['tags'] = ['_ids' => array_values(array_unique($ids))];

        return $data;
    }

    /**
     * @return array<string, string>
     */
    protected function filters(): array
    {
        $filters = [];
        foreach (['q', 'category_id', 'location_id', 'employee_id', 'status', 'os', 'tag_id'] as $key) {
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
        $osList = $this->Assets->find()
            ->select(['os', 'cnt' => $this->Assets->find()->func()->count('*')])
            ->where(['os IS NOT' => null])
            ->groupBy(['os'])
            ->orderBy(['os' => 'ASC'])
            ->disableHydration()
            ->all();
        $oses = [];
        foreach ($osList as $row) {
            $oses[$row['os']] = $row['os'] . ' (' . $row['cnt'] . ')';
        }
        $this->set('oses', $oses);
        $this->set('allTags', $this->Assets->Tags->find()->orderBy(['Tags.name' => 'ASC'])->all());
    }
}
