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
        $this->set(compact('reverses', 'filters'));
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
            $items = [];
            foreach ($assets as $asset) {
                if (!$isAssign && (int)$asset->employee_id !== (int)$employee->id) {
                    throw new \RuntimeException('Sredstvo ' . $asset->inventory_number . ' nije zaduženo na ' . $employee->full_name . '.');
                }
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

        $view = new View($this->request);
        $view->disableAutoLayout();
        $view->set([
            'reverse' => $reverse,
            'company' => (string)Configure::read('Company.name', ''),
        ]);
        $html = $view->render('Reverses/pdf');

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
        $mpdf->SetTitle('Revers ' . $reverse->number);
        $mpdf->WriteHTML($html);
        $pdf = $mpdf->Output('', 'S');

        return $this->response
            ->withType('pdf')
            ->withStringBody($pdf)
            ->withHeader('Content-Disposition', 'inline; filename="' . $reverse->number . '.pdf"');
    }
}
