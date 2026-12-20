<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %NS%;

use Oikaze\Db\Seeder;

/**
 * Seeds the %NAME% tables. Run with `bin/oikaze db/seed --class=DatabaseSeeder`
 * (or call it from DatabaseSeeder with $this->call()).
 */
final class %CLASS% extends Seeder
{
    public function run(): void
    {
        $this->truncate('%NAME_LOWER%'); // idempotent seeds

        $this->batchInsert('%NAME_LOWER%', [
            // ['name' => 'Taro'],
        ]);
    }
}
