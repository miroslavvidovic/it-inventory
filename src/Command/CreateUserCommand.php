<?php
declare(strict_types=1);

namespace App\Command;

use Cake\Command\Command;
use Cake\Console\Arguments;
use Cake\Console\ConsoleIo;
use Cake\Console\ConsoleOptionParser;
use Cake\Utility\Hash;

/**
 * Kreiranje korisnika iz komandne linije (za prvog editora):
 *   bin/cake create_user admin "Ime Prezime" editor
 */
class CreateUserCommand extends Command
{
    public static function defaultName(): string
    {
        return 'create_user';
    }

    protected function buildOptionParser(ConsoleOptionParser $parser): ConsoleOptionParser
    {
        return $parser
            ->setDescription('Kreira korisnika. Lozinka se unosi interaktivno.')
            ->addArgument('username', ['required' => true, 'help' => 'Korisničko ime'])
            ->addArgument('full_name', ['required' => true, 'help' => 'Ime i prezime'])
            ->addArgument('role', ['required' => false, 'default' => 'editor', 'choices' => ['editor', 'viewer']]);
    }

    public function execute(Arguments $args, ConsoleIo $io): int
    {
        $password = (string)$io->ask('Lozinka (najmanje 8 znakova)');
        $users = $this->fetchTable('Users');
        $user = $users->newEntity([
            'username' => $args->getArgument('username'),
            'full_name' => $args->getArgument('full_name'),
            'role' => $args->getArgument('role') ?? 'editor',
            'password' => $password,
            'active' => true,
        ]);
        if (!$users->save($user)) {
            $io->error('Korisnik nije kreiran: ' . implode(' ', Hash::flatten($user->getErrors())));

            return static::CODE_ERROR;
        }
        $io->success('Korisnik "' . $user->username . '" je kreiran (' . $user->role . ').');

        return static::CODE_SUCCESS;
    }
}
