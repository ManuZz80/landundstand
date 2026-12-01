<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';
use App\Services\BulkStandImportService;
$service = new BulkStandImportService();
$parse = new ReflectionMethod($service, 'parse');
$normalize = new ReflectionMethod($service, 'normalize');
$files = [];
$results = [];
$fixture = static function (string $contents) use (&$files): string {
    $file = tempnam(sys_get_temp_dir(), 'bulk-format-');
    if ($file === false) throw new RuntimeException('Temporary fixture unavailable.');
    $files[] = $file;
    file_put_contents($file, $contents);
    return $file;
};
$preview = static function (string $file, string $type) use ($parse, $normalize, $service): array {
    return array_map(static fn(array $row): array => $normalize->invoke($service, $row), $parse->invoke($service, $file, $type));
};
$run = static function (string $name, callable $test) use (&$results): void {
    try { $test(); $results[] = ['test' => $name, 'passed' => true]; }
    catch (Throwable $error) { $results[] = ['test' => $name, 'passed' => false, 'assertion' => $error->getMessage()]; }
};
$expected = ['name'=>'Müllers & Söhne','street'=>'Dorfstraße','house_number'=>'7','postal_code'=>'01234','locality'=>'Königs Wusterhausen','latitude'=>'','longitude'=>'','opening_hours'=>'Mo–Fr 8–18 Uhr','issues'=>[]];
try {
    foreach ([','=> 'comma', ';'=>'semicolon', "	"=>'tab'] as $delimiter => $label) {
        foreach ([false, true] as $bom) {
            foreach ([false, true] as $quoted) {
                $run('csv_'.$label.'_'.($bom?'bom':'plain').'_'.($quoted?'quoted':'unquoted'), static function () use ($delimiter, $bom, $quoted, $fixture, $preview, $expected): void {
                    $headers = ['Standname','Straße','Hausnummer','PLZ','Ort','Öffnungszeiten'];
                    $values = ['Müllers & Söhne','Dorfstraße','7','01234','Königs Wusterhausen','Mo–Fr 8–18 Uhr'];
                    if ($quoted) $headers = array_map(static fn(string $v): string => '"'.$v.'"', $headers);
                    $csv = ($bom ? "\xEF\xBB\xBF" : '').implode($delimiter,$headers)."
".implode($delimiter,$values)."
";
                    assert_true($preview($fixture($csv),'csv') === [$expected], 'CSV preview must preserve all fields with either header quoting and optional initial UTF-8 signature.');
                });
            }
        }
    }
    $run('csv_embedded_signature_preserved', static function () use ($fixture,$preview): void {
        $rows=$preview($fixture("Standname;PLZ;Ort;Straße
Vor\xEF\xBB\xBFname;01234;Potsdam;Markt
"),'csv');
        assert_true($rows[0]['name'] === "Vor\xEF\xBB\xBFname", 'Only the initial file signature may be consumed.');
    });
    $run('csv_empty_and_signature_only', static function () use ($fixture,$preview): void {
        assert_true($preview($fixture(''),'csv') === [] && $preview($fixture("\xEF\xBB\xBF"),'csv') === [], 'Empty CSV variants must produce no rows.');
    });
    $run('json_equivalent_preview', static function () use ($fixture,$preview,$expected): void {
        $row=$expected; unset($row['issues']);
        assert_true($preview($fixture(json_encode(['locations'=>[$row]],JSON_THROW_ON_ERROR)),'json') === [$expected], 'JSON positive control must preserve the same preview.');
    });
    $xml = static fn(string $value): string => htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    foreach (['shared','inline','inline_rich','mixed'] as $mode) {
        $run('xlsx_'.$mode, static function () use ($mode,$fixture,$preview,$expected,$xml): void {
            $headers=['Standname','Straße','Hausnummer','PLZ','Ort','Breitengrad','Längengrad','Öffnungszeiten'];
            $values=['Müllers & Söhne','Dorfstraße','7','01234','Königs Wusterhausen','','','Mo–Fr 8–18 Uhr'];
            $strings=[]; $sheet='';
            foreach ([$headers,$values] as $rowIndex=>$row) {
                $sheet.='<row r="'.($rowIndex+1).'">';
                foreach ($row as $column=>$value) {
                    if ($rowIndex === 1 && $column === 5) continue;
                    $ref=chr(65+$column).($rowIndex+1);
                    if ($rowIndex === 1 && $column === 2) { $sheet.='<c r="'.$ref.'"><v>7</v></c>'; continue; }
                    if ($mode === 'shared' || ($mode === 'mixed' && $column%2 === 0)) {
                        $index=count($strings); $strings[]=$value;
                        $sheet.='<c r="'.$ref.'" t="s"><v>'.$index.'</v></c>';
                    } else {
                        if ($mode === 'inline_rich') {
                            $split=mb_strlen($value)>1 ? 1 : 0;
                            $body='<r><t xml:space="preserve">'.$xml(mb_substr($value,0,$split)).'</t></r><r><t xml:space="preserve">'.$xml(mb_substr($value,$split)).'</t></r>';
                        } else { $body='<t xml:space="preserve">'.$xml($value).'</t>'; }
                        $sheet.='<c r="'.$ref.'" t="inlineStr"><is>'.$body.'</is></c>';
                    }
                }
                $sheet.='</row>';
            }
            $file=$fixture(''); $zip=new ZipArchive();
            assert_true($zip->open($file,ZipArchive::OVERWRITE) === true,'XLSX fixture must open.');
            $namespace='http://schemas.openxmlformats.org/spreadsheetml/2006/main';
            $zip->addFromString('xl/worksheets/sheet1.xml','<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="'.$namespace.'"><sheetData>'.$sheet.'</sheetData></worksheet>');
            if ($strings) $zip->addFromString('xl/sharedStrings.xml','<?xml version="1.0" encoding="UTF-8"?><sst xmlns="'.$namespace.'">'.implode('',array_map(static fn(string $s): string=>'<si><t>'.$xml($s).'</t></si>',$strings)).'</sst>');
            $zip->close();
            assert_true($preview($file,'xlsx') === [$expected], 'XLSX preview must preserve equivalent text, rich text, empty cells, numeric cells and column positions.');
        });
    }
} finally { foreach ($files as $file) if (is_file($file)) unlink($file); }
echo json_encode($results,JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
exit(count(array_filter($results,static fn(array $r): bool=>!$r['passed'])) > 0 ? 1 : 0);
