<?php
declare(strict_types=1);

/**
 * LeadFlow JSON API
 *
 *  GET    api.php?r=leads              list leads + pipeline stats
 *  POST   api.php?r=leads              create lead           {name, company, email, source, need, value}
 *  PATCH  api.php?r=leads&id=1         update stage           {stage}
 *  GET    api.php?r=notes&id=1         notes for a lead
 *  POST   api.php?r=notes&id=1         add a note             {body}
 *  POST   api.php?r=draft&id=1         AI follow-up email     {tone}
 */

require __DIR__ . '/../src/Db.php';
require __DIR__ . '/../src/Ai.php';

use LeadFlow\Ai;
use LeadFlow\Db;

header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Kolkata');

function out(mixed $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function body(): array
{
    $raw = file_get_contents('php://input') ?: '';
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function find_lead(int $id): array
{
    $s = Db::pdo()->prepare('SELECT * FROM leads WHERE id=?');
    $s->execute([$id]);
    return $s->fetch() ?: out(['error' => 'Lead not found'], 404);
}

$pdo = Db::pdo();
$route = $_GET['r'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
$id = (int) ($_GET['id'] ?? 0);
$now = date('Y-m-d H:i:s');

try {
    switch ("$method $route") {
        case 'GET leads':
            $leads = $pdo->query('SELECT * FROM leads ORDER BY updated_at DESC')->fetchAll();
            $stats = ['pipeline' => 0, 'won' => 0, 'count' => count($leads), 'winRate' => 0, 'bySource' => []];
            $closed = 0;
            foreach ($leads as $l) {
                if (in_array($l['stage'], ['new', 'contacted', 'proposal'], true)) {
                    $stats['pipeline'] += $l['value'];
                }
                if ($l['stage'] === 'won') {
                    $stats['won'] += $l['value'];
                }
                if (in_array($l['stage'], ['won', 'lost'], true)) {
                    $closed++;
                }
                $stats['bySource'][$l['source']] = ($stats['bySource'][$l['source']] ?? 0) + 1;
            }
            $wonCount = count(array_filter($leads, fn($l) => $l['stage'] === 'won'));
            $stats['winRate'] = $closed ? round($wonCount / $closed * 100) : 0;
            out(['leads' => $leads, 'stats' => $stats, 'stages' => Db::STAGES]);

        case 'POST leads':
            $b = body();
            $name = trim((string) ($b['name'] ?? ''));
            $email = trim((string) ($b['email'] ?? ''));
            if ($name === '') {
                out(['error' => 'Name is required'], 422);
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                out(['error' => 'Email looks invalid'], 422);
            }
            $pdo->prepare('INSERT INTO leads (name,company,email,source,need,value,stage,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?)')
                ->execute([$name, trim((string) ($b['company'] ?? '')), $email, $b['source'] ?? 'website',
                    trim((string) ($b['need'] ?? '')), max(0, (float) ($b['value'] ?? 0)), 'new', $now, $now]);
            out(find_lead((int) $pdo->lastInsertId()), 201);

        case 'PATCH leads':
            find_lead($id);
            $stage = (string) (body()['stage'] ?? '');
            if (!in_array($stage, Db::STAGES, true)) {
                out(['error' => 'Unknown stage'], 422);
            }
            $pdo->prepare('UPDATE leads SET stage=?, updated_at=? WHERE id=?')->execute([$stage, $now, $id]);
            $pdo->prepare('INSERT INTO notes (lead_id, body, created_at) VALUES (?,?,?)')
                ->execute([$id, "Moved to " . ucfirst($stage), $now]);
            out(find_lead($id));

        case 'GET notes':
            find_lead($id);
            $s = $pdo->prepare('SELECT * FROM notes WHERE lead_id=? ORDER BY created_at DESC');
            $s->execute([$id]);
            out($s->fetchAll());

        case 'POST notes':
            find_lead($id);
            $text = trim((string) (body()['body'] ?? ''));
            if ($text === '') {
                out(['error' => 'Note is empty'], 422);
            }
            $pdo->prepare('INSERT INTO notes (lead_id, body, created_at) VALUES (?,?,?)')->execute([$id, $text, $now]);
            out(['ok' => true], 201);

        case 'POST draft':
            $tone = in_array(body()['tone'] ?? '', ['friendly', 'formal'], true) ? body()['tone'] : 'friendly';
            out(Ai::followUp(find_lead($id), $tone));

        default:
            out(['error' => 'Not found'], 404);
    }
} catch (Throwable $e) {
    out(['error' => 'Server error'], 500);
}
