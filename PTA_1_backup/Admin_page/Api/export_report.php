<?php

require_once __DIR__ . '/../../LOGIN_PAGE/auth_helpers.php';
requireRole('admin', '../../LOGIN_PAGE/login.php');

function xmlText($value): string
{
    $value = trim((string) ($value ?? ''));
    if ($value === '') {
        $value = '-';
    }
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function wordCell(string $value, bool $header = false): string
{
    $bold = $header ? '<w:b/>' : '';
    $fill = $header ? '<w:shd w:fill="DCE6F1"/>' : '';
    return '<w:tc><w:tcPr><w:tcW w:w="1800" w:type="dxa"/>' . $fill .
        '</w:tcPr><w:p><w:pPr><w:jc w:val="left"/></w:pPr><w:r><w:rPr>' . $bold .
        '</w:rPr><w:t xml:space="preserve">' . xmlText($value) . '</w:t></w:r></w:p></w:tc>';
}

function failExport(string $message, int $status = 400): void
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
    exit;
}

if (!class_exists('ZipArchive')) {
    failExport('Sambungan PHP ZipArchive tidak tersedia pada pelayan.', 500);
}

$request = json_decode(file_get_contents('php://input'), true);
$rows = $request['data'] ?? null;
if (!is_array($rows) || count($rows) === 0 || count($rows) > 10000) {
    failExport('Data laporan tiada atau melebihi had.');
}

$filename = basename((string) ($request['filename'] ?? 'laporan_alumni.docx'));
if (!preg_match('/^laporan_(alumni|kerjaya|pengajian)\.docx$/', $filename)) {
    $filename = 'laporan_alumni.docx';
}
$reportTitles = [
    'laporan_alumni.docx' => 'Laporan Alumni',
    'laporan_kerjaya.docx' => 'Laporan Kerjaya',
    'laporan_pengajian.docx' => 'Laporan Pengajian',
];
$reportTitle = $reportTitles[$filename];

$headers = ['No.IC', 'Nama', 'Tahun Tamat', 'Program', 'Email', 'No telefon', 'status'];
$fields = ['studentId', 'name', 'year', 'program', 'email', 'phone', 'status'];
$tableRows = '<w:tr>';
foreach ($headers as $label) {
    $tableRows .= wordCell($label, true);
}
$tableRows .= '</w:tr>';

foreach ($rows as $row) {
    if (!is_array($row)) {
        continue;
    }
    $tableRows .= '<w:tr>';
    foreach ($fields as $field) {
        $tableRows .= wordCell((string) ($row[$field] ?? ''));
    }
    $tableRows .= '</w:tr>';
}

$documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
    '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>' .
    '<w:p><w:r><w:rPr><w:b/><w:sz w:val="28"/></w:rPr><w:t>' . xmlText($reportTitle) . '</w:t></w:r></w:p>' .
    '<w:tbl><w:tblPr><w:tblW w:w="0" w:type="auto"/><w:tblBorders>' .
    '<w:top w:val="single" w:sz="4" w:color="808080"/><w:left w:val="single" w:sz="4" w:color="808080"/>' .
    '<w:bottom w:val="single" w:sz="4" w:color="808080"/><w:right w:val="single" w:sz="4" w:color="808080"/>' .
    '<w:insideH w:val="single" w:sz="4" w:color="B7B7B7"/><w:insideV w:val="single" w:sz="4" w:color="B7B7B7"/>' .
    '</w:tblBorders></w:tblPr><w:tblGrid>' . str_repeat('<w:gridCol w:w="1800"/>', 7) .
    '</w:tblGrid>' . $tableRows . '</w:tbl><w:sectPr><w:pgSz w:w="15840" w:h="12240" w:orient="landscape"/>' .
    '<w:pgMar w:top="720" w:right="720" w:bottom="720" w:left="720" w:header="360" w:footer="360" w:gutter="0"/>' .
    '</w:sectPr></w:body></w:document>';

$contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
    '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
    '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
    '<Default Extension="xml" ContentType="application/xml"/>' .
    '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>' .
    '</Types>';
$relationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
    '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
    '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>' .
    '</Relationships>';
$documentRelationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
    '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"/>';

$tempFile = tempnam(sys_get_temp_dir(), 'admin_report_');
$zip = new ZipArchive();
if ($tempFile === false || $zip->open($tempFile, ZipArchive::OVERWRITE) !== true) {
    failExport('Tidak dapat menyediakan fail Word.', 500);
}
$zip->addFromString('[Content_Types].xml', $contentTypes);
$zip->addFromString('_rels/.rels', $relationships);
$zip->addFromString('word/document.xml', $documentXml);
$zip->addFromString('word/_rels/document.xml.rels', $documentRelationships);
$zip->close();

header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . filesize($tempFile));
header('Cache-Control: no-store, no-cache, must-revalidate');
readfile($tempFile);
unlink($tempFile);

