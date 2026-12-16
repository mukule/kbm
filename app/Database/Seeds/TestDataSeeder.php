<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * The test customers and their sample jobs.
 *
 *   php spark db:seed TestDataSeeder      add them (or put them back)
 *   php spark testdata:delete             remove the jobs again
 */
class TestDataSeeder extends Seeder
{
    public function run()
    {
        $this->call(CustomerSeeder::class);
        $this->call(SampleProjectSeeder::class);
    }
}
