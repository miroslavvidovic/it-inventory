<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\AssetLogsTable;

/**
 * Istorija izmena svih sredstava.
 *
 * @property \App\Model\Table\AssetLogsTable $AssetLogs
 */
class AssetLogsController extends AppController
{
    protected array $paginate = [
        'limit' => 100,
        'order' => ['AssetLogs.created' => 'DESC', 'AssetLogs.id' => 'DESC'],
    ];

    public function index()
    {
        $filters = [
            'q' => trim((string)$this->request->getQuery('q')),
            'action' => (string)$this->request->getQuery('action'),
            'user' => trim((string)$this->request->getQuery('user')),
        ];
        $query = $this->AssetLogs->find();
        if ($filters['q'] !== '') {
            $query->where(['AssetLogs.asset_label LIKE' => '%' . $filters['q'] . '%']);
        }
        if ($filters['action'] !== '') {
            $query->where(['AssetLogs.action' => $filters['action']]);
        }
        if ($filters['user'] !== '') {
            $query->where(['AssetLogs.user_name LIKE' => '%' . $filters['user'] . '%']);
        }
        $logs = $this->paginate($query);
        $this->set(compact('logs', 'filters'));
        $this->set('actions', AssetLogsTable::ACTIONS);
    }
}
