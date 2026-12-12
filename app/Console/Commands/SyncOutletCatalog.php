<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncOutletCatalog extends Command
{
    protected $signature = 'outlet:katalog {--apply : Tambah bahan yang belum ada dan aktifkan sinkronisasi SQLite}';
    protected $description = 'Periksa katalog outlet dan salin bahan gudang dengan saldo awal nol';

    public function handle(): int
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'sqlite' || !is_file($db->getDatabaseName())) {
            $this->error('Gunakan database SQLite lokal berbasis file.');
            return self::FAILURE;
        }
        $this->line($db->getDatabaseName());
        if ($db->table('locations')->where('is_main', 1)->count() !== 1) {
            $this->error('Perlu tepat satu gudang utama.');
            return self::FAILURE;
        }

        [$rows,$insert,$trigger] = self::statements();
        $this->info('Bahan outlet yang perlu dibuat: '.count($db->select($rows)));
        if ($this->option('apply')) {
            $backup = storage_path('app/private/katalog-'.bin2hex(random_bytes(8)).'.sqlite');
            if (!is_dir(dirname($backup))) {
                mkdir(dirname($backup), 0700, true);
            }
            $db->unprepared('VACUUM INTO '.$db->getPdo()->quote($backup));
            $this->line('Cadangan: '.$backup);
            $added = $db->transaction(function () use ($db,$trigger,$insert) {
                $db->unprepared($trigger);
                return $db->affectingStatement($insert);
            });
            $this->info("Ditambahkan: $added. Sinkronisasi bahan baru aktif.");
        }
        foreach ($db->select('SELECT l.name, COUNT(i.id) AS n FROM locations l LEFT JOIN items i ON i.location_id=l.id GROUP BY l.id,l.name ORDER BY l.id') as $r) {
            $this->line("$r->name: $r->n bahan");
        }
        return self::SUCCESS;
    }

    public static function prepareTemporaryCatalog(): void
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'sqlite' || $db->getDatabaseName() !== '/tmp/database.sqlite') {
            return;
        }
        if ($db->selectOne("SELECT 1 FROM sqlite_master WHERE type='trigger' AND name='kh14_outlet_catalog_v1'")) {
            return;
        }
        if ($db->table('locations')->where('is_main', 1)->count() !== 1 ||
            !$db->table('locations')->where('is_main', 0)->exists()) {
            return;
        }
        [, $insert, $trigger] = self::statements();
        $db->transaction(function () use ($db, $insert, $trigger) {
            $db->unprepared($trigger);
            $db->affectingStatement($insert);
        }, 3);
    }

    private static function statements(): array
    {
        $rows = <<<'SQL'
SELECT g.category_id, g.name, g.unit, g.minimum_stock, 0, g.cost_price,
       g.description, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP, o.id
FROM items g JOIN locations w ON w.id=g.location_id AND w.is_main=1
CROSS JOIN locations o
WHERE o.is_main=0
AND NOT EXISTS (SELECT 1 FROM items x WHERE x.location_id=o.id
    AND x.category_id=g.category_id AND x.name=g.name AND x.unit=g.unit)
AND NOT EXISTS (SELECT 1 FROM items y WHERE y.location_id=g.location_id
    AND y.category_id=g.category_id AND y.name=g.name AND y.unit=g.unit AND y.id<g.id)
SQL;
        $insert = <<<'SQL'
INSERT INTO items (category_id,name,unit,minimum_stock,current_stock,cost_price,
                   description,created_at,updated_at,location_id)
SQL;
        $insert .= ' '.$rows;
        $trigger = 'CREATE TRIGGER IF NOT EXISTS kh14_outlet_catalog_v1 AFTER INSERT ON items
            WHEN EXISTS (SELECT 1 FROM locations WHERE id=NEW.location_id AND is_main=1)
            BEGIN '.$insert.' AND g.id=NEW.id; END';
        return [$rows, $insert, $trigger];
    }
}
