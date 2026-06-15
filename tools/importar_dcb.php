<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Execucao permitida apenas por linha de comando.');
}

require_once __DIR__ . '/../inc/functions.php';

$path = $argv[1] ?? '';
$sourceVersion = $argv[2] ?? 'IN 439/2026 - 16/04/2026';

if ($path === '' || !is_file($path)) {
    fwrite(STDERR, "Uso: php tools/importar_dcb.php <arquivo.xlsx> [versao]\n");
    exit(1);
}

if (!class_exists(ZipArchive::class)) {
    fwrite(STDERR, "A extensao PHP zip precisa estar habilitada.\n");
    exit(1);
}

$zip = new ZipArchive();

if ($zip->open($path) !== true) {
    fwrite(STDERR, "Nao foi possivel abrir o arquivo XLSX.\n");
    exit(1);
}

$sharedStrings = [];
$sharedXml = $zip->getFromName('xl/sharedStrings.xml');

if ($sharedXml !== false) {
    $xml = simplexml_load_string($sharedXml);

    if ($xml !== false) {
        foreach ($xml->si as $item) {
            $parts = [];

            if (isset($item->t)) {
                $parts[] = (string)$item->t;
            }

            foreach ($item->r as $run) {
                $parts[] = (string)$run->t;
            }

            $sharedStrings[] = implode('', $parts);
        }
    }
}

$sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
$zip->close();

if ($sheetXml === false) {
    fwrite(STDERR, "A primeira planilha nao foi encontrada.\n");
    exit(1);
}

$sheet = simplexml_load_string($sheetXml);

if ($sheet === false) {
    fwrite(STDERR, "A planilha nao pode ser interpretada.\n");
    exit(1);
}

$cellValue = static function (SimpleXMLElement $cell) use ($sharedStrings): string {
    $type = (string)($cell['t'] ?? '');

    if ($type === 'inlineStr') {
        return trim((string)$cell->is->t);
    }

    $value = (string)($cell->v ?? '');

    if ($type === 's') {
        return trim((string)($sharedStrings[(int)$value] ?? ''));
    }

    return trim($value);
};

$rows = [];

foreach ($sheet->sheetData->row as $row) {
    $number = (int)($row['r'] ?? 0);

    if ($number <= 2) {
        continue;
    }

    $values = ['A' => '', 'B' => '', 'C' => '', 'D' => '', 'E' => ''];

    foreach ($row->c as $cell) {
        $reference = (string)($cell['r'] ?? '');
        $column = preg_replace('/\d+/', '', $reference);

        if (isset($values[$column])) {
            $values[$column] = $cellValue($cell);
        }
    }

    if ($values['A'] === '' || $values['B'] === '') {
        continue;
    }

    $rows[] = $values;
}

ensure_data_setup();
$pdo = db();
$pdo->beginTransaction();

try {
    $pdo->exec('DELETE FROM dcb_referencias');
    $stmt = $pdo->prepare(
        'INSERT INTO dcb_referencias
            (codigo_dcb, denominacao, cas, classificacao, historico, fonte_versao)
        VALUES
            (:codigo, :denominacao, :cas, :classificacao, :historico, :fonte)'
    );

    foreach ($rows as $row) {
        $stmt->execute([
            'codigo' => $row['A'],
            'denominacao' => $row['B'],
            'cas' => $row['C'] !== '' ? $row['C'] : null,
            'classificacao' => $row['D'] !== '' ? $row['D'] : null,
            'historico' => $row['E'] !== '' ? $row['E'] : null,
            'fonte' => $sourceVersion,
        ]);
    }

    $pdo->commit();
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}

echo 'DCB importada: ' . count($rows) . " referencias.\n";
