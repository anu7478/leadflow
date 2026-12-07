<?php
declare(strict_types=1);

namespace LeadFlow;

use PDO;

final class Db
{
    public const STAGES = ['new', 'contacted', 'proposal', 'won', 'lost'];

    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo) {
            return self::$pdo;
        }
        $path = __DIR__ . '/../data/leadflow.sqlite';
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }
        $fresh = !file_exists($path);
        self::$pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if ($fresh) {
            self::migrate();
            self::seed();
        }
        return self::$pdo;
    }

    private static function migrate(): void
    {
        self::$pdo->exec(<<<SQL
        CREATE TABLE leads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            company TEXT,
            email TEXT,
            source TEXT NOT NULL DEFAULT 'website',
            need TEXT,
            value REAL NOT NULL DEFAULT 0,
            stage TEXT NOT NULL DEFAULT 'new',
            created_at TEXT NOT NULL,
            updated_at TEXT NOT NULL
        );
        CREATE TABLE notes (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            lead_id INTEGER NOT NULL REFERENCES leads(id) ON DELETE CASCADE,
            body TEXT NOT NULL,
            created_at TEXT NOT NULL
        );
        SQL);
    }

    private static function seed(): void
    {
        $rows = [
            ['Rohan Mehta', 'GreenBasket', 'rohan@greenbasket.test', 'linkedin', 'Grocery delivery app with admin panel', 85000, 'new'],
            ['Sara Khan', 'FitZone Gym', 'sara@fitzone.test', 'referral', 'Member booking and payments dashboard', 60000, 'new'],
            ['David Lee', 'Lee Logistics', 'david@leelogistics.test', 'upwork', 'Fleet tracking web dashboard', 140000, 'contacted'],
            ['Neha Iyer', 'Bloom Salon', 'neha@bloom.test', 'website', 'Appointment booking website', 35000, 'contacted'],
            ['Arjun Rao', 'EduSpark', 'arjun@eduspark.test', 'linkedin', 'Course platform with student dashboard', 120000, 'proposal'],
            ['Meera Pillai', 'CraftNest', 'meera@craftnest.test', 'instagram', 'E-commerce store for handmade products', 55000, 'proposal'],
            ['Tom Walker', 'Walker Realty', 'tom@walkerrealty.test', 'upwork', 'Property listing site + CRM', 95000, 'won'],
            ['Ananya Bose', 'Kolkata Bakes', 'ananya@kbakes.test', 'referral', 'Online ordering + billing', 40000, 'won'],
            ['Vikram Singh', 'AutoFix', 'vikram@autofix.test', 'website', 'Service booking app', 30000, 'lost'],
        ];
        $ins = self::$pdo->prepare('INSERT INTO leads (name,company,email,source,need,value,stage,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?)');
        foreach ($rows as $i => $r) {
            $t = date('Y-m-d H:i:s', strtotime('-' . (20 - $i * 2) . ' days'));
            $ins->execute([...$r, $t, $t]);
        }
    }
}
