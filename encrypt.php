<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once('vendor/autoload.php');

use setasign\Fpdi\Tcpdf\Fpdi;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['pdf'])) {
        http_response_code(400);
        echo "Missing PDF file in POST request.";
        exit;
    }

    $password = isset($_POST['password']) ? $_POST['password'] : "";
    $original_filename = isset($_POST['filename']) ? $_POST['filename'] : "hasil";
    
    // Clean filename
    $safe_filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $original_filename) . "_wm.pdf";

    try {
        if (ob_get_level()) {
            ob_end_clean();
        }

        $pdf = new Fpdi();
        
        $tmp_file = $_FILES['pdf']['tmp_name'];
        if (empty($tmp_file) || !file_exists($tmp_file)) {
            throw new Exception("Temporary file not found or upload failed. Check post_max_size and upload_max_filesize in php.ini");
        }

        if (filesize($tmp_file) === 0) {
            throw new Exception("Uploaded file is empty.");
        }

        $pageCount = $pdf->setSourceFile($tmp_file);
        for ($n = 1; $n <= $pageCount; $n++) {
            $tplIdx = $pdf->importPage($n);
            $size = $pdf->getTemplateSize($tplIdx);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($tplIdx);
        }

        if ($password !== "") {
            $pdf->SetProtection(array('print', 'copy'), $password, null, 0, null);
        }

        // Use 'D' to force download if 'I' is failing in some environments
        // But for fetch().blob(), 'I' is generally better. 
        // Let's try 'S' (return as string) and echo it to be 100% sure.
        $pdfData = $pdf->Output('', 'S');
        
        if (empty($pdfData)) {
            throw new Exception("TCPDF generated an empty PDF string.");
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $safe_filename . '"');
        header('Content-Length: ' . strlen($pdfData));
        echo $pdfData;
        exit;

    } catch (Exception $e) {
        if (ob_get_level()) {
            ob_end_clean();
        }
        http_response_code(500);
        header('Content-Type: text/plain');
        echo "Error: " . $e->getMessage();
        exit;
    }
}
?>
