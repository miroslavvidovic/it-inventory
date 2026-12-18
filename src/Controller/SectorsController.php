<?php
declare(strict_types=1);

namespace App\Controller;

class SectorsController extends LookupController
{
    protected string $title = 'Sektori';
    protected string $singular = 'sektor';
    protected string $usedBy = 'Employees';
    protected string $usedByLabel = 'Zaposlenih';
}
