<?php
declare(strict_types=1);

namespace App\Controller;

/**
 * @property \App\Model\Table\EmployeesTable $Employees
 */
class EmployeesController extends AppController
{
    protected array $paginate = [
        'limit' => 50,
        'sortableFields' => ['Employees.last_name', 'Employees.first_name', 'Employees.position', 'Sectors.name', 'asset_count'],
        'order' => ['Employees.last_name' => 'ASC', 'Employees.first_name' => 'ASC'],
    ];

    public function index()
    {
        $filters = [
            'q' => trim((string)$this->request->getQuery('q')),
            'sector_id' => (string)$this->request->getQuery('sector_id'),
            'active' => (string)$this->request->getQuery('active', '1'),
        ];
        $query = $this->Employees->find()->contain(['Sectors']);
        $query->select($this->Employees)
            ->select($this->Employees->Sectors)
            ->select(['asset_count' => $query->func()->count('Assets.id')])
            ->leftJoinWith('Assets')
            ->groupBy(['Employees.id', 'Sectors.id']);

        foreach (\App\Model\Table\AssetsTable::searchTerms($filters['q']) as $term) {
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
            $query->where(['OR' => [
                'Employees.first_name LIKE' => $like,
                'Employees.last_name LIKE' => $like,
                'Employees.position LIKE' => $like,
                'Employees.email LIKE' => $like,
                'Sectors.name LIKE' => $like,
            ]]);
        }
        if ($filters['sector_id'] !== '') {
            $query->where(['Employees.sector_id' => $filters['sector_id']]);
        }
        if ($filters['active'] !== '') {
            $query->where(['Employees.active' => (bool)$filters['active']]);
        }

        $employees = $this->paginate($query);
        $sectors = $this->Employees->Sectors->find('list')->orderBy(['name' => 'ASC'])->all();
        $this->set(compact('employees', 'sectors', 'filters'));
    }

    public function view(?string $id = null)
    {
        $employee = $this->Employees->get($id, contain: [
            'Sectors',
            'Assets' => ['Categories', 'Locations', 'sort' => ['Assets.inventory_number' => 'ASC']],
            'Reverses' => ['sort' => ['Reverses.issue_date' => 'DESC', 'Reverses.id' => 'DESC']],
        ]);
        $this->set(compact('employee'));
    }

    public function add()
    {
        $employee = $this->Employees->newEmptyEntity();
        $employee->active = true;
        if ($this->request->is('post')) {
            $employee = $this->Employees->patchEntity($employee, $this->request->getData());
            if ($this->Employees->save($employee)) {
                $this->Flash->success('Zaposleni je dodat.');

                return $this->redirect(['action' => 'view', $employee->id]);
            }
            $this->Flash->error('Nije sačuvano. Proverite polja.');
        }
        $this->setFormData($employee);
    }

    public function edit(?string $id = null)
    {
        $employee = $this->Employees->get($id);
        if ($this->request->is(['post', 'put', 'patch'])) {
            $employee = $this->Employees->patchEntity($employee, $this->request->getData());
            if ($this->Employees->save($employee)) {
                $this->Flash->success('Zaposleni je sačuvan.');

                return $this->redirect(['action' => 'view', $employee->id]);
            }
            $this->Flash->error('Nije sačuvano. Proverite polja.');
        }
        $this->setFormData($employee);
    }

    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $employee = $this->Employees->get($id);
        if ($this->Employees->delete($employee)) {
            $this->Flash->success('Zaposleni je obrisan. Sredstva koja su bila na njemu više nisu zadužena ni na koga.');
        } else {
            $this->Flash->error('Zaposleni nije obrisan.');
        }

        return $this->redirect(['action' => 'index']);
    }

    protected function setFormData($employee): void
    {
        $sectors = $this->Employees->Sectors->find('list')->orderBy(['name' => 'ASC'])->all();
        $this->set(compact('employee', 'sectors'));
        $this->render('form');
    }
}
