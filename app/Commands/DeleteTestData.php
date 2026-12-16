<?php

namespace App\Commands;

use App\Libraries\TestData;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class DeleteTestData extends BaseCommand
{
    protected $group       = 'KBM';
    protected $name        = 'testdata:delete';
    protected $description = 'Delete the test customers\' jobs, invoices and payments, and put their stock back.';
    protected $usage       = 'testdata:delete [--accounts] [--yes]';
    protected $options     = [
        '--accounts' => 'Also delete the test customer accounts (staff accounts are never deleted).',
        '--yes'      => 'Do not ask for confirmation.',
    ];

    public function run(array $params)
    {
        $accounts = array_key_exists('accounts', $params) || CLI::getOption('accounts');
        $data     = new TestData();
        $jobs     = $data->jobs();
        $users    = $data->accounts();

        CLI::write('Database: ' . db_connect()->getDatabase());
        if (! $jobs && ! ($accounts && $users)) {
            CLI::write('No test data to delete.');

            return EXIT_SUCCESS;
        }

        if ($jobs) {
            CLI::table(array_map(static fn ($j) => [
                $j['ref_number'], $j['name'], $j['username'], $j['status'], $j['pieces'], $j['invoices'], number_format((float) $j['paid'], 2),
                $j['live_payments'] > 0 ? 'KEEP: live M-Pesa payment' : 'delete',
            ], $jobs), ['Ref', 'Job', 'Customer', 'Status', 'Rows', 'Invoices', 'Paid (KSh)', 'Action']);
        }
        CLI::write('Test accounts ' . ($accounts ? 'to delete' : 'kept') . ': ' . (implode(', ', array_column($users, 'username')) ?: 'none'));
        CLI::write('This cannot be undone. Back up the database first.');

        if (! (array_key_exists('yes', $params) || CLI::getOption('yes')) && CLI::prompt('Type DELETE to continue') !== 'DELETE') {
            CLI::write('Nothing was deleted.');

            return EXIT_SUCCESS;
        }

        try {
            $done = $data->delete((bool) $accounts);
        } catch (\Throwable $e) {
            CLI::error('Nothing was deleted: ' . $e->getMessage());

            return EXIT_ERROR;
        }
        CLI::write("Deleted {$done['jobs']} job(s) and {$done['accounts']} account(s). Kept {$done['kept']} job(s) with live payments.");

        return EXIT_SUCCESS;
    }
}
