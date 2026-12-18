<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\ReversesTable;
use Cake\Core\Configure;
use Cake\I18n\Date;
use Cake\ORM\Exception\PersistenceFailedException;
use Cake\View\View;
use Mpdf\Mpdf;

/**
 * Reversi (zaduženje / razduženje opreme) sa PDF-om za potpis.
 *
 * @property \App\Model\Table\ReversesTable $Reverses
 */
class ReversesController extends AppController
{
    protected array $paginate = [
        'limit' => 50,
        'sortableFields' => ['Reverses.number', 'Reverses.issue_date', 'Reverses.type', 'Reverses.employee_name'],
        'order' => ['Reverses.issue_date' => 'DESC', 'Reverses.id' => 'DESC'],
    ];

    public function index()
    {
        $filters = [
            'q' => trim((string)$this->request->getQuery('q')),
            'type' => (string)$this->request->getQuery('type'),
        ];
        $query = $this->Reverses->find()->contain(['ReverseItems']);
        if ($filters['q'] !== '') {
            $like = '%' . $filters['q'] . '%';
            $query->where(['OR' => [
                'Reverses.number LIKE' => $like,
                'Reverses.employee_name LIKE' => $like,
                'Reverses.sector_name LIKE' => $like,
            ]]);
        }
        if ($filters['type'] !== '') {
            $query->where(['Reverses.type' => $filters['type']]);
        }
        $reverses = $this->paginate($query);
        $uncovered = $this->currentUser()['role'] === 'editor' ? count($this->uncoveredAssignments()) : 0;
        $this->set(compact('reverses', 'filters', 'uncovered'));
        $this->set('types', ReversesTable::TYPES);
    }

    public function view(?string $id = null)
    {
        $reverse = $this->Reverses->get($id, contain: ['ReverseItems']);
        $this->set(compact('reverse'));
    }

    /**
     * Novi revers. Zaduženje: sredstva se dodeljuju zaposlenom (status "U upotrebi").
     * Razduženje: sredstva se skidaju sa zaposlenog (status "Na skladištu").
     */
    public function add()
    {
        $assetsTable = $this->fetchTable('Assets');
        $reverse = $this->Reverses->newEmptyEntity();
        $reverse->type = (string)$this->request->getQuery('type', 'zaduzenje');
        $reverse->issue_date = Date::now();
        $reverse->employee_id = $this->request->getQuery('employee_id');
        $selected = array_filter([(string)$this->request->getQuery('asset_id')]);

        if ($this->request->is('post')) {
            $data = $this->request->getData();
            $selected = array_values(array_filter((array)($data['asset_ids'] ?? [])));
            unset($data['asset_ids'], $data['reverse_items']);
            $reverse = $this->Reverses->patchEntity($reverse, $data);

            if ($selected === []) {
                $this->Flash->error('Izaberite bar jedno sredstvo.');
            } elseif (!$reverse->getErrors()) {
                try {
                    $saved = $this->saveReverse($reverse, $selected);
                    $this->Flash->success('Revers ' . $saved->number . ' je kreiran.');

                    return $this->redirect(['action' => 'view', $saved->id]);
                } catch (PersistenceFailedException $e) {
                    $this->Flash->error('Revers nije sačuvan: ' . implode(' ', \Cake\Utility\Hash::flatten($e->getEntity()->getErrors())));
                } catch (\RuntimeException $e) {
                    $this->Flash->error($e->getMessage());
                }
            } else {
                $this->Flash->error('Revers nije sačuvan. Proverite polja.');
            }
        }

        $employees = $this->Reverses->Employees->find()
            ->contain(['Sectors'])
            ->where(['OR' => ['Employees.active' => true, 'Employees.id' => (int)$reverse->employee_id]])
            ->orderBy(['last_name' => 'ASC', 'first_name' => 'ASC'])
            ->all();
        $assets = $assetsTable->find()
            ->contain(['Categories', 'Employees'])
            ->where(['Assets.status !=' => 'otpisano'])
            ->orderBy(['Assets.inventory_number' => 'ASC'])
            ->all();

        $this->set(compact('reverse', 'employees', 'assets', 'selected'));
        $this->set('types', ReversesTable::TYPES);
    }

    /**
     * @param array<int|string> $assetIds
     */
    protected function saveReverse($reverse, array $assetIds)
    {
        $assetsTable = $this->fetchTable('Assets');
        $user = $this->currentUser();

        return $this->Reverses->getConnection()->transactional(function () use ($reverse, $assetIds, $assetsTable, $user) {
            $employee = $this->Reverses->Employees->get($reverse->employee_id, contain: ['Sectors']);
            $assets = $assetsTable->find()
                ->contain(['Categories'])
                ->where(['Assets.id IN' => $assetIds])
                ->orderBy(['Assets.inventory_number' => 'ASC'])
                ->all();
            if ($assets->isEmpty()) {
                throw new \RuntimeException('Izabrana sredstva ne postoje.');
            }

            $isAssign = $reverse->type === 'zaduzenje';
            foreach ($assets as $asset) {
                if (!$isAssign && (int)$asset->employee_id !== (int)$employee->id) {
                    throw new \RuntimeException('Sredstvo ' . $asset->inventory_number . ' nije zaduženo na ' . $employee->full_name . '.');
                }
            }
            $this->fillReverse($reverse, $employee, $assets, $user);
            $this->Reverses->saveOrFail($reverse, ['atomic' => false]);

            // Ažuriranje sredstava + upis u istoriju
            foreach ($assets as $asset) {
                $asset = $assetsTable->patchEntity($asset, [
                    'employee_id' => $isAssign ? $employee->id : null,
                    'status' => $isAssign ? 'u_upotrebi' : 'na_skladistu',
                ], ['accessibleFields' => ['employee_id' => true, 'status' => true]]);
                $assetsTable->saveOrFail($asset, $this->logOptions([
                    'atomic' => false,
                    '_action' => $isAssign ? 'zaduzeno' : 'razduzeno',
                ]));
            }

            return $reverse;
        });
    }

    /**
     * Popunjava revers podacima o zaposlenom i sredstvima (kopija u trenutku izdavanja).
     *
     * @param iterable<\App\Model\Entity\Asset> $assets
     */
    protected function fillReverse($reverse, $employee, iterable $assets, mixed $user): void
    {
        $items = [];
        foreach ($assets as $asset) {
            $items[] = $this->Reverses->ReverseItems->newEntity([
                'asset_id' => $asset->id,
                'inventory_number' => $asset->inventory_number,
                'description' => mb_substr(
                    trim(trim(($asset->category?->name ?? '') . ' ' . $asset->hardware) . ($asset->title ? ', ' . $asset->title : ''), ', '),
                    0,
                    255,
                ) ?: $asset->inventory_number,
                'serial_number' => $asset->serial_number,
            ]);
        }
        $reverse->set('number', $this->Reverses->nextNumber($reverse->issue_date));
        $reverse->set('employee_name', $employee->full_name);
        $reverse->set('employee_position', $employee->position);
        $reverse->set('sector_name', $employee->sector?->name);
        $reverse->set('user_id', $user->getIdentifier());
        $reverse->set('issued_by', (string)($user['full_name'] ?? $user['username']));
        $reverse->set('reverse_items', $items);
    }

    /**
     * Zaduženja bez reversa: sredstva koja su na zaposlenom, a nemaju revers o zaduženju
     * (npr. uvezena iz PDQ-a ili zadužena direktno u izmeni sredstva).
     *
     * @return array<int, array{employee: \App\Model\Entity\Employee, assets: list<\App\Model\Entity\Asset>}>
     */
    protected function uncoveredAssignments(?string $sectorId = null): array
    {
        $assets = $this->fetchTable('Assets')->find()
            ->contain(['Categories', 'Employees' => ['Sectors']])
            ->where(['Assets.employee_id IS NOT' => null])
            ->orderBy(['Assets.inventory_number' => 'ASC']);
        if ($sectorId === 'none') {
            $assets->where(['Employees.sector_id IS' => null]);
        } elseif ($sectorId) {
            $assets->where(['Employees.sector_id' => $sectorId]);
        }

        // Poslednji revers za svako sredstvo
        $latest = [];
        $rows = $this->Reverses->ReverseItems->find()
            ->select(['asset_id' => 'ReverseItems.asset_id', 'type' => 'Reverses.type', 'employee_id' => 'Reverses.employee_id'])
            ->innerJoinWith('Reverses')
            ->where(['ReverseItems.asset_id IS NOT' => null])
            ->orderBy(['Reverses.issue_date' => 'ASC', 'Reverses.id' => 'ASC'])
            ->disableHydration()
            ->all();
        foreach ($rows as $r) {
            $latest[(int)$r['asset_id']] = $r;
        }

        $groups = [];
        foreach ($assets as $asset) {
            $last = $latest[(int)$asset->id] ?? null;
            if ($last && $last['type'] === 'zaduzenje' && (int)$last['employee_id'] === (int)$asset->employee_id) {
                continue;
            }
            $eid = (int)$asset->employee_id;
            $groups[$eid] ??= ['employee' => $asset->employee, 'assets' => []];
            $groups[$eid]['assets'][] = $asset;
        }
        uasort($groups, fn($a, $b) => strcmp(
            $a['employee']->last_name . ' ' . $a['employee']->first_name,
            $b['employee']->last_name . ' ' . $b['employee']->first_name,
        ));

        return $groups;
    }

    /**
     * Grupno kreiranje reversa za zaduženja koja nemaju revers.
     */
    public function bulk()
    {
        $sectorId = (string)$this->request->getQuery('sector_id');

        if ($this->request->is('post')) {
            $employeeIds = array_map('intval', (array)$this->request->getData('employee_ids'));
            $date = (string)$this->request->getData('issue_date') ?: Date::now()->format('Y-m-d');
            $note = trim((string)$this->request->getData('note'));
            $groups = array_intersect_key($this->uncoveredAssignments(), array_flip($employeeIds));
            if (!$groups) {
                $this->Flash->error('Niste izabrali nijednog zaposlenog.');

                return $this->redirect(['action' => 'bulk', '?' => array_filter(['sector_id' => $sectorId])]);
            }
            $user = $this->currentUser();
            $created = $this->Reverses->getConnection()->transactional(function () use ($groups, $date, $note, $user) {
                $ids = [];
                foreach ($groups as $group) {
                    $reverse = $this->Reverses->newEntity([
                        'type' => 'zaduzenje',
                        'issue_date' => $date,
                        'employee_id' => $group['employee']->id,
                        'note' => $note !== '' ? $note : null,
                    ]);
                    $this->fillReverse($reverse, $group['employee'], $group['assets'], $user);
                    $this->Reverses->saveOrFail($reverse, ['atomic' => false]);
                    $ids[] = (int)$reverse->id;
                }

                return $ids;
            });
            $this->request->getSession()->write('BulkReverses', $created);
            $this->Flash->success('Kreirano reversa: ' . count($created) . '.');

            return $this->redirect(['action' => 'bulkDone']);
        }

        $groups = $this->uncoveredAssignments($sectorId !== '' ? $sectorId : null);
        $sectors = $this->Reverses->Employees->Sectors->find('list')->orderBy(['name' => 'ASC'])->all();
        $this->set(compact('groups', 'sectors', 'sectorId'));
    }

    /**
     * Rezultat grupnog kreiranja: spisak i zbirni PDF.
     */
    public function bulkDone()
    {
        $ids = (array)$this->request->getSession()->read('BulkReverses');
        $reverses = $ids
            ? $this->Reverses->find()->contain(['ReverseItems'])->where(['Reverses.id IN' => $ids])->orderBy(['Reverses.number' => 'ASC'])->all()
            : [];
        $this->set(compact('reverses', 'ids'));
    }

    /**
     * Više reversa u jednom PDF-u (svaki na svojoj strani), za štampu odjednom.
     */
    public function pdfBatch()
    {
        $ids = array_values(array_filter(array_map('intval', (array)$this->request->getQuery('ids'))));
        if (!$ids) {
            $ids = array_map('intval', (array)$this->request->getSession()->read('BulkReverses'));
        }
        $reverses = $this->Reverses->find()->contain(['ReverseItems'])
            ->where(['Reverses.id IN' => $ids ?: [0]])
            ->orderBy(['Reverses.employee_name' => 'ASC'])
            ->all()
            ->toList();
        if (!$reverses) {
            $this->Flash->error('Nema reversa za štampu.');

            return $this->redirect(['action' => 'index']);
        }

        return $this->pdfResponse($reverses, 'reversi-' . Date::now()->format('Y-m-d') . '.pdf');
    }

    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $reverse = $this->Reverses->get($id);
        if ($this->Reverses->delete($reverse)) {
            $this->Flash->success('Revers ' . $reverse->number . ' je obrisan. Zaduženja na sredstvima nisu menjana.');
        } else {
            $this->Flash->error('Revers nije obrisan.');
        }

        return $this->redirect(['action' => 'index']);
    }

    /**
     * PDF reversa za štampu i potpis.
     */
    public function pdf(?string $id = null)
    {
        $reverse = $this->Reverses->get($id, contain: ['ReverseItems']);

        return $this->pdfResponse([$reverse], $reverse->number . '.pdf');
    }

    /**
     * @param list<\App\Model\Entity\Reverse> $reverses
     */
    protected function pdfResponse(array $reverses, string $filename)
    {
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'margin_top' => 18,
            'margin_bottom' => 18,
            'margin_left' => 18,
            'margin_right' => 18,
            'default_font' => 'dejavusans',
            'tempDir' => TMP . 'mpdf',
        ]);
        $mpdf->SetTitle(count($reverses) === 1 ? 'Revers ' . $reverses[0]->number : 'Reversi');
        $company = (string)Configure::read('Company.name', '');
        foreach ($reverses as $i => $reverse) {
            $view = new View($this->request);
            $view->disableAutoLayout();
            $view->set(['reverse' => $reverse, 'company' => $company]);
            if ($i > 0) {
                $mpdf->AddPage();
            }
            $mpdf->WriteHTML($view->render('Reverses/pdf'));
        }

        return $this->response
            ->withType('pdf')
            ->withStringBody($mpdf->Output('', 'S'))
            ->withHeader('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

}
