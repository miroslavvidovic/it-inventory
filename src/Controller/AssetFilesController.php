<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Table\AssetFilesTable;
use Cake\Http\Exception\NotFoundException;
use Psr\Http\Message\UploadedFileInterface;

/**
 * Prilozi uz sredstva: račun, garancijski list, fotografija, zapisnik...
 * Fajlovi su van webroot-a i preuzimaju se samo preko aplikacije (uz prijavu).
 *
 * @property \App\Model\Table\AssetFilesTable $AssetFiles
 */
class AssetFilesController extends AppController
{
    /**
     * Otpremanje jednog ili više fajlova.
     */
    public function add(?string $assetId = null)
    {
        $this->request->allowMethod(['post']);
        $assets = $this->fetchTable('Assets');
        $asset = $assets->get($assetId);

        $files = $this->request->getData('files');
        $files = is_array($files) ? $files : [$files];
        $description = trim((string)$this->request->getData('description'));
        $user = $this->currentUser();

        if (!is_dir(UPLOADS)) {
            @mkdir(UPLOADS, 0775, true);
        }

        $saved = [];
        $errors = [];
        foreach ($files as $file) {
            if (!$file instanceof UploadedFileInterface || $file->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $name = basename(str_replace('\\', '/', (string)$file->getClientFilename()));
            $error = $this->checkFile($file, $name);
            if ($error !== null) {
                $errors[] = $name . ': ' . $error;
                continue;
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $stored = bin2hex(random_bytes(16)) . '.' . $ext;
            $file->moveTo(UPLOADS . $stored);

            $entity = $this->AssetFiles->newEmptyEntity();
            $entity->patch([
                'asset_id' => $asset->id,
                'original_name' => mb_substr($name, 0, 255),
                'stored_name' => $stored,
                'mime_type' => $this->detectMime(UPLOADS . $stored),
                'size' => (int)$file->getSize(),
                'description' => $description !== '' ? mb_substr($description, 0, 255) : null,
                'user_id' => $user->getIdentifier(),
                'user_name' => (string)($user['full_name'] ?? $user['username']),
            ], ['guard' => false]);

            if ($this->AssetFiles->save($entity)) {
                $saved[] = $name;
            } else {
                @unlink(UPLOADS . $stored);
                $errors[] = $name . ': nije sačuvan.';
            }
        }

        if ($saved) {
            $assets->writeLog($asset, 'prilog', ['Prilog' => ['—', implode(', ', $saved)]], $this->logOptions()['_user'], (int)$asset->id);
            $this->Flash->success(count($saved) === 1 ? 'Prilog je dodat.' : 'Dodato priloga: ' . count($saved) . '.');
        }
        if ($errors) {
            $this->Flash->error(implode(' ', $errors));
        }
        if (!$saved && !$errors) {
            $this->Flash->error('Izaberite fajl za otpremanje.');
        }

        return $this->redirect(['controller' => 'Assets', 'action' => 'view', $asset->id, '#' => 'prilozi']);
    }

    /**
     * Prikaz ili preuzimanje priloga (dostupno i ulozi "pregled").
     */
    public function view(?string $id = null)
    {
        $file = $this->AssetFiles->get($id);
        $path = $file->path();
        if (!is_file($path)) {
            throw new NotFoundException('Fajl nije pronađen na disku.');
        }
        $inline = $file->isImage() || $file->mime_type === 'application/pdf';
        if ($this->request->getQuery('download')) {
            $inline = false;
        }

        return $this->response
            ->withFile($path, ['download' => !$inline, 'name' => $file->original_name])
            ->withType($file->mime_type)
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('Cache-Control', 'private, max-age=3600');
    }

    public function delete(?string $id = null)
    {
        $this->request->allowMethod(['post', 'delete']);
        $file = $this->AssetFiles->get($id, contain: ['Assets']);
        if ($this->AssetFiles->delete($file)) {
            $this->fetchTable('Assets')->writeLog($file->asset, 'prilog', ['Prilog' => [$file->original_name, 'obrisan']], $this->logOptions()['_user'], (int)$file->asset_id);
            $this->Flash->success('Prilog je obrisan.');
        } else {
            $this->Flash->error('Prilog nije obrisan.');
        }

        return $this->redirect(['controller' => 'Assets', 'action' => 'view', $file->asset_id, '#' => 'prilozi']);
    }

    private function checkFile(UploadedFileInterface $file, string $name): ?string
    {
        if ($file->getError() === UPLOAD_ERR_INI_SIZE || $file->getError() === UPLOAD_ERR_FORM_SIZE) {
            return 'fajl je prevelik (najviše 15 MB).';
        }
        if ($file->getError() !== UPLOAD_ERR_OK) {
            return 'otpremanje nije uspelo.';
        }
        if ((int)$file->getSize() > AssetFilesTable::MAX_SIZE) {
            return 'fajl je prevelik (najviše 15 MB).';
        }
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!isset(AssetFilesTable::ALLOWED[$ext])) {
            return 'ovaj tip fajla nije dozvoljen (PDF, slike, Word, Excel, TXT, ZIP).';
        }
        $tmp = $file->getStream()->getMetadata('uri');
        if (is_string($tmp) && is_file($tmp)) {
            $mime = $this->detectMime($tmp);
            if (!in_array($mime, AssetFilesTable::ALLOWED[$ext], true)) {
                return 'sadržaj fajla ne odgovara ekstenziji.';
            }
        }

        return null;
    }

    private function detectMime(string $path): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);

        return (string)($finfo->file($path) ?: 'application/octet-stream');
    }
}
