<?php

namespace Database\Seeders;

use App\Repositories\MatchRepository;
use App\Support\DemoData;
use Illuminate\Database\Seeder;

class EsportSeeder extends Seeder
{
    public function run(MatchRepository $repository): void
    {
        DemoData::populate($repository);
    }
}
