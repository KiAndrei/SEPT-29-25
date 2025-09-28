<?php
require_once 'session_manager.php';
validateUserAccess('employee');
require_once 'config.php';
require_once 'audit_logger.php';
require_once 'action_logger_helper.php';
require_once __DIR__ . '/vendor/autoload.php';

$employee_id = $_SESSION['user_id'];

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    switch ($_POST['action']) {
        case 'get_document_data':
            $file_id = intval($_POST['file_id']);
            $stmt = $conn->prepare("SELECT document_data FROM client_request_form WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $data = json_decode($row['document_data'], true);
                echo json_encode(['status' => 'success', 'data' => $data]);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Document not found']);
            }
            exit;
            
        case 'generate_pdf':
            $file_id = intval($_POST['file_id']);
            $document_type = $_POST['document_type'];
            
            // Get document data
            $stmt = $conn->prepare("SELECT document_data, request_id FROM client_request_form WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $form_data = json_decode($row['document_data'], true);
                $request_id = $row['request_id'];
                
                // Generate PDF using the existing document generation logic
                try {
                    // Define TCPDF constants if not already defined
                    if (!defined('PDF_PAGE_ORIENTATION')) {
                        define('PDF_PAGE_ORIENTATION', 'P');
                    }
                    if (!defined('PDF_UNIT')) {
                        define('PDF_UNIT', 'mm');
                    }
                    if (!defined('PDF_PAGE_FORMAT')) {
                        define('PDF_PAGE_FORMAT', 'A4');
                    }
                    
                    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
                    
                    // Set document information
                    $pdf->SetCreator('Opiña Law Office');
                    $pdf->SetAuthor('Opiña Law Office');
                    $pdf->SetTitle($document_type);
                    $pdf->SetSubject($document_type);
                    
                    // Set default header data
                    $pdf->SetHeaderData('', '', '', '');
                    $pdf->setPrintHeader(false);
                    $pdf->setPrintFooter(false);
                    
                    // Set margins
                    $pdf->SetMargins(28, 5, 28);
                    $pdf->SetAutoPageBreak(FALSE);
                    
                    // Set font
                    $pdf->SetFont('times', '', 11);
                    
                    // Add a page
                    $pdf->AddPage();
                    
                    // Generate HTML content based on document type
                    $html = generateDocumentHTML($document_type, $form_data);
                    
                    // Debug: Log the HTML being generated
                    error_log("PDF Generation Debug - HTML: " . $html);
                    
                    $pdf->writeHTML($html, true, false, true, false, '');
                    
                    // Generate filename and path
                    $pdf_filename = $document_type . '_' . $request_id . '.pdf';
                    $pdf_path = 'uploads/documents/' . $pdf_filename;
                    
                    // Create uploads directory if it doesn't exist
                    if (!file_exists('uploads/documents/')) {
                        mkdir('uploads/documents/', 0755, true);
                    }
                    
                    // Save PDF to file
                    $pdf->Output($pdf_path, 'F');
                    
                    // Update database with PDF path
                    $update_stmt = $conn->prepare("UPDATE client_request_form SET pdf_file_path = ?, pdf_filename = ? WHERE id = ?");
                    $update_stmt->bind_param("ssi", $pdf_path, $pdf_filename, $file_id);
                    $update_stmt->execute();
                    
                    echo json_encode([
                        'status' => 'success', 
                        'pdf_path' => $pdf_path, 
                        'pdf_filename' => $pdf_filename,
                        'message' => 'PDF generated successfully',
                        'debug_info' => [
                            'file_id' => $file_id,
                            'document_type' => $document_type,
                            'request_id' => $request_id,
                            'pdf_path' => $pdf_path
                        ]
                    ]);
                } catch (Exception $e) {
                    error_log("PDF Generation Error: " . $e->getMessage());
                    echo json_encode([
                        'status' => 'error', 
                        'message' => 'Failed to generate PDF: ' . $e->getMessage(),
                        'debug_info' => [
                            'file_id' => $file_id,
                            'document_type' => $document_type,
                            'error_line' => $e->getLine(),
                            'error_file' => $e->getFile()
                        ]
                    ]);
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Document not found']);
            }
            exit;
            
        case 'approve_document':
            $file_id = intval($_POST['file_id']);
            $stmt = $conn->prepare("UPDATE client_request_form SET status = 'Approved' WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            
            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'Document approved successfully']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to approve document']);
            }
            exit;
            
        case 'reject_document':
            $file_id = intval($_POST['file_id']);
            $reason = $_POST['reason'] ?? '';
            $stmt = $conn->prepare("UPDATE client_request_form SET status = 'Rejected', document_data = CONCAT(document_data, ',\"rejection_reason\":\"', ?, '\"') WHERE id = ?");
            $stmt->bind_param("si", $reason, $file_id);
            
            if ($stmt->execute()) {
                echo json_encode(['status' => 'success', 'message' => 'Document rejected successfully']);
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Failed to reject document']);
            }
            exit;
            
        case 'download_pdf':
            $file_id = intval($_POST['file_id']);
            $stmt = $conn->prepare("SELECT pdf_file_path, pdf_filename FROM client_request_form WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $pdf_path = $row['pdf_file_path'];
                $pdf_filename = $row['pdf_filename'];
                
                if (file_exists($pdf_path)) {
                    // Set headers for download
                    header('Content-Type: application/pdf');
                    header('Content-Disposition: attachment; filename="' . $pdf_filename . '"');
                    header('Content-Length: ' . filesize($pdf_path));
                    readfile($pdf_path);
                    exit;
                } else {
                    echo json_encode(['status' => 'error', 'message' => 'PDF file not found']);
                }
            } else {
                echo json_encode(['status' => 'error', 'message' => 'Document not found']);
            }
            exit;
            
        case 'debug_data':
            $file_id = intval($_POST['file_id']);
            
            // Get document data
            $stmt = $conn->prepare("SELECT document_data, request_id, document_type FROM client_request_form WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $form_data = json_decode($row['document_data'], true);
                
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => 'success',
                    'data' => [
                        'file_id' => $file_id,
                        'request_id' => $row['request_id'],
                        'document_type' => $row['document_type'],
                        'form_data' => $form_data,
                        'raw_data' => $row['document_data']
                    ]
                ]);
            } else {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Document not found']);
            }
            exit;
            
        case 'generate_pdf_download':
            $file_id = intval($_POST['file_id']);
            $document_type = $_POST['document_type'];
            
            // Get document data
            $stmt = $conn->prepare("SELECT document_data, request_id FROM client_request_form WHERE id = ?");
            $stmt->bind_param("i", $file_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($row = $result->fetch_assoc()) {
                $form_data = json_decode($row['document_data'], true);
                $request_id = $row['request_id'];
                
                // Generate filename
                $pdf_filename = $document_type . '_' . $request_id . '.pdf';
                
                try {
                    // Use the exact same TCPDF setup as the working generate_affidavit_of_loss.php
                    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
                    
                    // Set document information
                    $pdf->SetCreator('Opiña Law Office');
                    $pdf->SetAuthor('Opiña Law Office');
                    $pdf->SetTitle($document_type);
                    $pdf->SetSubject($document_type);
                    
                    // Set default header data
                    $pdf->SetHeaderData('', '', '', '');
                    $pdf->setPrintHeader(false);
                    $pdf->setPrintFooter(false);
                    
                    // Set margins
                    $pdf->SetMargins(28, 5, 28);
                    $pdf->SetAutoPageBreak(FALSE);
                    
                    // Set font
                    $pdf->SetFont('times', '', 11);
                    
                    // Add a page
                    $pdf->AddPage();
                    
                    // Generate HTML content based on document type
                    $html = generateDocumentHTML($document_type, $form_data);
                    
                    $pdf->writeHTML($html, true, false, true, false, '');
                    
                    // Output PDF directly for download (same as working file)
                    $pdf->Output($pdf_filename, 'D');
                    exit;
                    
                } catch (Exception $e) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'status' => 'error', 
                        'message' => 'Failed to generate PDF: ' . $e->getMessage()
                    ]);
                    exit;
                }
            } else {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Document not found']);
                exit;
            }
    }
}

// Function to generate document HTML (simplified version)
function generateDocumentHTML($document_type, $form_data) {
    switch ($document_type) {
        case 'affidavitLoss':
            return generateAffidavitLossHTML($form_data);
        case 'soloParent':
            return generateSoloParentHTML($form_data);
        case 'pwdLoss':
            return generatePWDLossHTML($form_data);
        case 'boticabLoss':
            return generateBoticabLossHTML($form_data);
        default:
            return '<p>Document type not supported</p>';
    }
}

function generateAffidavitLossHTML($data) {
    $fullName = $data['fullName'] ?? '';
    $completeAddress = $data['completeAddress'] ?? '';
    $specifyItemLost = $data['specifyItemLost'] ?? '';
    $itemLost = $data['itemLost'] ?? '';
    $itemDetails = $data['itemDetails'] ?? '';
    $dateOfNotary = $data['dateOfNotary'] ?? '';
    
    // Use the exact same HTML format as the working generate_affidavit_of_loss.php
    return <<<EOD
<div style="font-size:11pt; line-height:1.2;">
    <br/>
    
    <div style="margin-top:10px;">
        REPUBLIC OF THE PHILIPPINES)<br/>&nbsp;
        PROVINCE OF LAGUNA;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>S.S</b><br/>&nbsp;
        CITY OF CABUYAO&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;)<br/>
    </div>
    
    <div style="text-align:center; font-size:12pt; font-weight:bold; margin-top:-15px 0;">
        AFFIDAVIT OF LOSS
    </div>
    <br/>
    
    <div style="text-align:justify; margin-bottom:15px;">
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;I, <u><b>{$fullName}</b></u>, Filipino, of legal age, and with residence and <br/>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; post office address at <u><b>{$completeAddress}</b></u>, after <br/>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; being duly sworn in accordance with law hereby depose and say that:
    </div>
    <br>
    
    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;1. &nbsp;That &nbsp;&nbsp;&nbsp; I &nbsp;&nbsp;&nbsp;&nbsp;&nbsp; am &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; the &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; true &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; and lawful owner/possessor of <br>
    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <u><b>{$specifyItemLost}</b></u>;<br>
    
    <div style="margin-left: 40px;">
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;2. &nbsp;That unfortunately the said <u><b>{$itemLost}</b></u> was lost under the following<br>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; circumstance:<br>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <u><b>{$itemDetails}</b></u><br>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ________________________________________________________________<br>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ________________________________________________________________<br>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; ________________________________________________________________;
    </div>
    
    <div style="margin-left: 40px;">
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;3. &nbsp;&nbsp;Despite diligent effort to search for the missing item, the same can no longer <br>
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;be found;
    </div>
    <br>
    
    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;4. &nbsp;&nbsp;I am executing this affidavit to attest the truth of the foregoing facts and<br>
    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;for whatever intents it may serve in accordance with law.
    <br/>
    
    <div style="text-align:justify; margin-bottom:15px;">
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;IN WITNESS WHEREOF, &nbsp; I &nbsp; have &nbsp; hereunto &nbsp; set my hand this ________ day of<br/>
        <u><b>{$dateOfNotary}</b></u>, in the City of Cabuyao, Laguna.
    </div>
    
    <br/>
    <div style="text-align:center; margin:15px 0;">
        <u><b>{$fullName}</b></u><br/>
        <b>AFFIANT</b>
    </div>
    
    <br/>
    <div style="text-align:justify; margin-bottom:15px;">
SUBSCRIBED AND SWORN TO before me this date above mentioned at the City of <br>
Cabuyao, Laguna, affiant exhibiting to me his/her respective proofs of identity, <br>
indicated below their names personally attesting that the foregoing statements is true <br>
to their best of knowledge and belief.
    </div>
    
    <br/>
    <div style="text-align:left; margin-left: -5px;">
Doc. No._______<br/>
        Page No._______<br/>
        Book No._______<br/>
        Series of _______
    </div>
</div>
EOD;
}

function generateSoloParentHTML($data) {
    $fullName = $data['fullName'] ?? '[FULL NAME]';
    $completeAddress = $data['completeAddress'] ?? '[COMPLETE ADDRESS]';
    $childrenNames = $data['childrenNames'] ?? '[CHILDREN NAMES]';
    $yearsUnderCase = $data['yearsUnderCase'] ?? '[YEARS]';
    $reasonSection = $data['reasonSection'] ?? '[REASON]';
    $employmentStatus = $data['employmentStatus'] ?? '[EMPLOYMENT STATUS]';
    $dateOfNotary = $data['dateOfNotary'] ?? '[DATE OF NOTARY]';
    
    // Simplified HTML to avoid PDF corruption
    $html = '<div style="font-family: Times, serif; font-size: 12pt; line-height: 1.5;">';
    $html .= '<br><br>';
    $html .= '<div style="text-align: center; font-weight: bold; font-size: 14pt;">SWORN AFFIDAVIT OF SOLO PARENT</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: justify;">';
    $html .= 'I, <strong>' . htmlspecialchars($fullName) . '</strong>, Filipino, of legal age, and with residence and post office address at <strong>' . htmlspecialchars($completeAddress) . '</strong>, after being duly sworn in accordance with law hereby depose and say that:';
    $html .= '</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: justify;">';
    $html .= '1. That I am a solo parent with the following children: <strong>' . htmlspecialchars($childrenNames) . '</strong>;';
    $html .= '</div>';
    $html .= '<br>';
    $html .= '<div style="text-align: justify;">';
    $html .= '2. That I have been a solo parent for <strong>' . htmlspecialchars($yearsUnderCase) . '</strong>;';
    $html .= '</div>';
    $html .= '<br>';
    $html .= '<div style="text-align: justify;">';
    $html .= '3. That the reason for being a solo parent is: <strong>' . htmlspecialchars($reasonSection) . '</strong>;';
    $html .= '</div>';
    $html .= '<br>';
    $html .= '<div style="text-align: justify;">';
    $html .= '4. That my employment status is: <strong>' . htmlspecialchars($employmentStatus) . '</strong>;';
    $html .= '</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: justify;">';
    $html .= 'IN WITNESS WHEREOF, I have hereunto set my hand this ________ day of <strong>' . htmlspecialchars($dateOfNotary) . '</strong>, in the City of Cabuyao, Laguna.';
    $html .= '</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: center;">';
    $html .= '<strong>' . htmlspecialchars($fullName) . '</strong><br>';
    $html .= '<strong>AFFIANT</strong>';
    $html .= '</div>';
    $html .= '</div>';
    
    return $html;
}

function generatePWDLossHTML($data) {
    $fullName = $data['fullName'] ?? '[FULL NAME]';
    $fullAddress = $data['fullAddress'] ?? '[FULL ADDRESS]';
    $detailsOfLoss = $data['detailsOfLoss'] ?? '[DETAILS OF LOSS]';
    $dateOfNotary = $data['dateOfNotary'] ?? '[DATE OF NOTARY]';
    
    // Simplified HTML to avoid PDF corruption
    $html = '<div style="font-family: Times, serif; font-size: 12pt; line-height: 1.5;">';
    $html .= '<br><br>';
    $html .= '<div style="text-align: center; font-weight: bold; font-size: 14pt;">AFFIDAVIT OF LOSS (PWD ID)</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: justify;">';
    $html .= 'I, <strong>' . htmlspecialchars($fullName) . '</strong>, Filipino, of legal age, and with residence and post office address at <strong>' . htmlspecialchars($fullAddress) . '</strong>, after being duly sworn in accordance with law hereby depose and say that:';
    $html .= '</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: justify;">';
    $html .= '1. That I am the lawful owner of a PWD ID;';
    $html .= '</div>';
    $html .= '<br>';
    $html .= '<div style="text-align: justify;">';
    $html .= '2. That the said PWD ID was lost under the following circumstances:';
    $html .= '</div>';
    $html .= '<br>';
    $html .= '<div style="text-align: justify; margin-left: 20px;">';
    $html .= htmlspecialchars($detailsOfLoss);
    $html .= '</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: justify;">';
    $html .= 'IN WITNESS WHEREOF, I have hereunto set my hand this ________ day of <strong>' . htmlspecialchars($dateOfNotary) . '</strong>, in the City of Cabuyao, Laguna.';
    $html .= '</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: center;">';
    $html .= '<strong>' . htmlspecialchars($fullName) . '</strong><br>';
    $html .= '<strong>AFFIANT</strong>';
    $html .= '</div>';
    $html .= '</div>';
    
    return $html;
}

function generateBoticabLossHTML($data) {
    $fullName = $data['fullName'] ?? '[FULL NAME]';
    $fullAddress = $data['fullAddress'] ?? '[FULL ADDRESS]';
    $detailsOfLoss = $data['detailsOfLoss'] ?? '[DETAILS OF LOSS]';
    $dateOfNotary = $data['dateOfNotary'] ?? '[DATE OF NOTARY]';
    
    // Simplified HTML to avoid PDF corruption
    $html = '<div style="font-family: Times, serif; font-size: 12pt; line-height: 1.5;">';
    $html .= '<br><br>';
    $html .= '<div style="text-align: center; font-weight: bold; font-size: 14pt;">AFFIDAVIT OF LOSS (BOTICAB BOOKLET/ID)</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: justify;">';
    $html .= 'I, <strong>' . htmlspecialchars($fullName) . '</strong>, Filipino, of legal age, and with residence and post office address at <strong>' . htmlspecialchars($fullAddress) . '</strong>, after being duly sworn in accordance with law hereby depose and say that:';
    $html .= '</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: justify;">';
    $html .= '1. That I am the lawful owner of a Boticab Booklet/ID;';
    $html .= '</div>';
    $html .= '<br>';
    $html .= '<div style="text-align: justify;">';
    $html .= '2. That the said Boticab Booklet/ID was lost under the following circumstances:';
    $html .= '</div>';
    $html .= '<br>';
    $html .= '<div style="text-align: justify; margin-left: 20px;">';
    $html .= htmlspecialchars($detailsOfLoss);
    $html .= '</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: justify;">';
    $html .= 'IN WITNESS WHEREOF, I have hereunto set my hand this ________ day of <strong>' . htmlspecialchars($dateOfNotary) . '</strong>, in the City of Cabuyao, Laguna.';
    $html .= '</div>';
    $html .= '<br><br>';
    $html .= '<div style="text-align: center;">';
    $html .= '<strong>' . htmlspecialchars($fullName) . '</strong><br>';
    $html .= '<strong>AFFIANT</strong>';
    $html .= '</div>';
    $html .= '</div>';
    
    return $html;
}

// Fetch employee profile image, email, and name
$stmt = $conn->prepare("SELECT profile_image, email, name FROM user_form WHERE id=?");
$stmt->bind_param("i", $employee_id);
$stmt->execute();
$res = $stmt->get_result();
$profile_image = '';
$employee_email = '';
$employee_name = '';
if ($res && $row = $res->fetch_assoc()) {
    $profile_image = $row['profile_image'];
    $employee_email = $row['email'];
    $employee_name = $row['name'];
}
if (!$profile_image || !file_exists($profile_image)) {
    $profile_image = 'images/default-avatar.jpg';
}

// Fetch files sent by clients (documents submitted through document generation)
$stmt = $conn->prepare("
    SELECT 
        crf.*,
        u.name as client_name,
        u.email as client_email,
        COALESCE(crf.submitted_at, NOW()) as sent_date,
        crf.status as file_status
    FROM client_request_form crf
    JOIN user_form u ON crf.client_id = u.id
    WHERE crf.document_type IS NOT NULL AND crf.document_type != ''
    ORDER BY COALESCE(crf.submitted_at, NOW()) DESC
");
$stmt->execute();
$res = $stmt->get_result();
$sent_files = [];
while ($row = $res->fetch_assoc()) {
    $sent_files[] = $row;
}

// Debug: Check total records in client_request_form
$debug_stmt = $conn->prepare("SELECT COUNT(*) as total FROM client_request_form");
$debug_stmt->execute();
$debug_res = $debug_stmt->get_result();
$total_records = $debug_res->fetch_assoc()['total'];

// Debug: Check records with document types
$debug_stmt2 = $conn->prepare("SELECT COUNT(*) as total FROM client_request_form WHERE document_type IS NOT NULL AND document_type != ''");
$debug_stmt2->execute();
$debug_res2 = $debug_stmt2->get_result();
$document_records = $debug_res2->fetch_assoc()['total'];

// Debug: Check recent records (handle missing columns gracefully)
try {
    $debug_stmt3 = $conn->prepare("SELECT id, request_id, client_id, document_type, document_data, pdf_file_path, pdf_filename, submitted_at FROM client_request_form ORDER BY id DESC LIMIT 10");
    $debug_stmt3->execute();
    $debug_res3 = $debug_stmt3->get_result();
    $recent_records = [];
    while ($row = $debug_res3->fetch_assoc()) {
        $recent_records[] = $row;
    }
} catch (Exception $e) {
    // If columns don't exist yet, just get basic info
    $debug_stmt3 = $conn->prepare("SELECT id, request_id, client_id, document_type FROM client_request_form ORDER BY id DESC LIMIT 10");
    $debug_stmt3->execute();
    $debug_res3 = $debug_stmt3->get_result();
    $recent_records = [];
    while ($row = $debug_res3->fetch_assoc()) {
        $recent_records[] = $row;
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Files - Opiña Law Office</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css?v=<?= time() ?>">
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <img src="images/logo.png" alt="Logo">
            <h2>Opiña Law Office</h2>
        </div>
        <ul class="sidebar-menu">
            <li><a href="employee_dashboard.php"><i class="fas fa-home"></i><span>Dashboard</span></a></li>
            <li><a href="employee_documents.php"><i class="fas fa-file-alt"></i><span>Document Storage</span></a></li>
            <li class="has-submenu">
                <a href="#" class="submenu-toggle"><i class="fas fa-file-alt"></i><span>Document Generations</span><i class="fas fa-chevron-down submenu-arrow"></i></a>
                <ul class="submenu">
                    <li><a href="employee_document_generation.php"><i class="fas fa-file-plus"></i><span>Generate Documents</span></a></li>
                    <li><a href="employee_send_files.php" class="active"><i class="fas fa-paper-plane"></i><span>Send Files</span></a></li>
                </ul>
            </li>
            <li><a href="employee_schedule.php"><i class="fas fa-calendar-alt"></i><span>Schedule</span></a></li>
            <li><a href="employee_clients.php"><i class="fas fa-users"></i><span>Client Management</span></a></li>
            <li><a href="employee_request_management.php"><i class="fas fa-clipboard-check"></i><span>Request Review</span></a></li>
            <li><a href="employee_messages.php"><i class="fas fa-envelope"></i><span>Messages</span></a></li>
            <li><a href="employee_audit.php"><i class="fas fa-history"></i><span>Audit Trail</span></a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <?php 
        $page_title = 'Document Generation';
        $page_subtitle = 'View and download PDF documents sent by clients';
        include 'components/profile_header.php'; 
        ?>

        <div class="content-container">
            <!-- Action Bar -->
            <div class="action-bar">
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchInput" placeholder="Search files..." onkeyup="filterFiles()">
                </div>
                <div class="filter-options">
                    <select id="typeFilter" onchange="filterFiles()">
                        <option value="">All Document Types</option>
                        <option value="affidavitLoss">Affidavit of Loss</option>
                        <option value="soloParent">Solo Parent</option>
                        <option value="pwdLoss">PWD ID Loss</option>
                        <option value="boticabLoss">Boticab Loss</option>
                    </select>
                    <select id="statusFilter" onchange="filterFiles()">
                        <option value="">All Status</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                        <option value="rejected">Rejected</option>
                    </select>
                </div>
            </div>

            <!-- Files Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= count($sent_files) ?></h3>
                        <p>Total Documents</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= count(array_filter($sent_files, function($file) { return $file['document_type'] === 'affidavitLoss'; })) ?></h3>
                        <p>Affidavit of Loss</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-user"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= count(array_filter($sent_files, function($file) { return $file['document_type'] === 'soloParent'; })) ?></h3>
                        <p>Solo Parent Documents</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-wheelchair"></i>
                    </div>
                    <div class="stat-content">
                        <h3><?= count(array_filter($sent_files, function($file) { return $file['document_type'] === 'pwdLoss' || $file['document_type'] === 'boticabLoss'; })) ?></h3>
                        <p>ID Loss Documents</p>
                    </div>
                </div>
            </div>

            <!-- Files List -->
            <div class="section">
                <div class="section-header">
                    <h2><i class="fas fa-file-pdf"></i> Documents Sent by Clients</h2>
                </div>
                
                <?php if (empty($sent_files)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No Files Received</h3>
                        <p>Files sent by clients will appear here.</p>
                        <div style="margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 8px; font-size: 0.9rem;">
                            <strong>Debug Info:</strong><br>
                            Total records in client_request_form: <?= $total_records ?><br>
                            Records with document_type: <?= $document_records ?><br>
                            Records displayed: <?= count($sent_files) ?><br><br>
                            <strong>Recent Records:</strong><br>
                            <?php foreach ($recent_records as $record): ?>
                                ID: <?= $record['id'] ?>, Request: <?= $record['request_id'] ?>, Type: <?= isset($record['document_type']) ? $record['document_type'] : 'N/A' ?>, Data: <?= isset($record['document_data']) ? 'Yes' : 'No' ?>, Submitted: <?= isset($record['submitted_at']) ? $record['submitted_at'] : 'N/A' ?><br>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="files-grid" id="filesGrid">
                        <?php foreach ($sent_files as $file): ?>
                            <div class="file-card" data-status="<?= strtolower($file['file_status']) ?>">
                                <div class="file-header">
                                    <div class="file-icon">
                                        <i class="fas fa-file-alt"></i>
                                    </div>
                                    <div class="file-status status-<?= strtolower($file['file_status']) ?>">
                                        <i class="fas fa-<?= $file['file_status'] === 'Pending' ? 'clock' : ($file['file_status'] === 'Approved' ? 'check' : 'times') ?>"></i>
                                        <?= $file['file_status'] ?>
                                    </div>
                                </div>
                                
                                <div class="file-content">
                                    <h3><?= htmlspecialchars($file['client_name']) ?></h3>
                                    <div class="file-info">
                                        <div class="info-section">
                                    <p class="client-email">
                                        <i class="fas fa-envelope"></i>
                                        <?= htmlspecialchars($file['client_email']) ?>
                                    </p>
                                    <p class="request-id">
                                        <i class="fas fa-hashtag"></i>
                                        Request ID: <?= htmlspecialchars($file['request_id']) ?>
                                    </p>
                                    
                                    <?php if (isset($file['document_type']) && !empty($file['document_type'])): ?>
                                        <p class="document-type">
                                            <i class="fas fa-file-alt"></i>
                                            Document Type: <?= htmlspecialchars(ucwords(str_replace(['affidavitLoss', 'soloParent', 'pwdLoss', 'boticabLoss'], ['Affidavit of Loss', 'Solo Parent', 'PWD ID Loss', 'Boticab Loss'], $file['document_type']))) ?>
                                        </p>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($file['document_data']) && !empty($file['document_data'])): ?>
                                        <p class="document-data">
                                            <i class="fas fa-database"></i>
                                            Document Data: Available
                                        </p>
                                    <?php endif; ?>
                                        </div>
                                    
                                    <div class="file-details">
                                        <div class="detail-item">
                                            <span class="label">Sent:</span>
                                            <span class="value"><?= date('M d, Y H:i', strtotime($file['sent_date'])) ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="label">Address:</span>
                                            <span class="value"><?= htmlspecialchars($file['address']) ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="file-actions">
                                    <div class="action-buttons">
                                        <?php if ($file['file_status'] !== 'Rejected'): ?>
                                    <?php if (isset($file['document_data']) && !empty($file['document_data'])): ?>
                                        <button onclick="viewDocumentData(<?= $file['id'] ?>, '<?= htmlspecialchars($file['document_type']) ?>')" class="btn btn-info" title="View document data">
                                            <i class="fas fa-eye"></i>
                                            View Data
                                        </button>
                                        <button onclick="generatePDF(<?= $file['id'] ?>, '<?= htmlspecialchars($file['document_type']) ?>')" class="btn btn-primary" title="Generate PDF from data">
                                            <i class="fas fa-file-pdf"></i>
                                            Generate PDF
                                        </button>
                                    <?php endif; ?>
                                    
                                    <?php if (isset($file['pdf_file_path']) && !empty($file['pdf_file_path']) && file_exists($file['pdf_file_path'])): ?>
                                        <a href="<?= htmlspecialchars($file['pdf_file_path']) ?>" target="_blank" class="btn btn-info" title="View existing PDF">
                                            <i class="fas fa-eye"></i>
                                            View PDF
                                        </a>
                                        <button onclick="downloadPDF(<?= $file['id'] ?>)" class="btn btn-success" title="Download PDF file">
                                            <i class="fas fa-download"></i>
                                            Download PDF
                                        </button>
                                    <?php endif; ?>
                                        <?php else: ?>
                                            <div class="rejected-message">
                                                <i class="fas fa-ban"></i>
                                                <span>Document Rejected - Actions Disabled</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <?php if ($file['file_status'] === 'Pending'): ?>
                                        <div class="approval-actions">
                                            <button onclick="updateDocumentStatus(<?= $file['id'] ?>, 'approved')" class="btn btn-success btn-approve" title="Approve document">
                                        <i class="fas fa-check"></i>
                                        Approve
                                    </button>
                                            <button onclick="updateDocumentStatus(<?= $file['id'] ?>, 'rejected')" class="btn btn-danger btn-reject" title="Reject document">
                                        <i class="fas fa-times"></i>
                                        Reject
                                    </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>


    <style>
        .content-container {
            padding: 30px;
        }

        .action-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        .search-box {
            position: relative;
            display: flex;
            align-items: center;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            color: #666;
            z-index: 1;
        }

        .search-box input {
            padding: 12px 15px 12px 45px;
            border: 2px solid rgba(93, 14, 38, 0.1);
            border-radius: 10px;
            font-size: 1rem;
            width: 300px;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(93, 14, 38, 0.1);
        }

        .filter-options {
            display: flex;
            gap: 15px;
        }

        .filter-options select {
            padding: 8px 12px;
            border: 2px solid rgba(93, 14, 38, 0.1);
            border-radius: 8px;
            font-size: 0.9rem;
            background: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(93, 14, 38, 0.1);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(93, 14, 38, 0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        .stat-content h3 {
            margin: 0;
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .stat-content p {
            margin: 5px 0 0 0;
            color: #666;
            font-size: 0.9rem;
        }

        .section {
            margin-bottom: 40px;
        }

        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid rgba(93, 14, 38, 0.1);
        }

        .section-header h2 {
            color: var(--primary-color);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .files-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }

        .file-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            border: 1px solid rgba(93, 14, 38, 0.1);
            transition: all 0.3s ease;
            height: 450px;
            display: flex;
            flex-direction: column;
            min-height: 450px;
            max-height: 450px;
        }

        .file-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(93, 14, 38, 0.15);
        }

        .file-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .file-icon {
            width: 50px;
            height: 50px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
        }

        .file-status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .file-status.status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .file-status.status-approved {
            background: #d4edda;
            color: #155724;
        }

        .file-status.status-rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .file-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            justify-content: space-between;
            min-height: 0;
        }

        .file-content h3 {
            color: var(--primary-color);
            margin: 0 0 8px 0;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        .file-info {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 0;
            overflow: hidden;
        }

        .client-email, .request-id, .document-type, .pdf-file {
            color: #666;
            margin: 0 0 8px 0;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.85rem;
            flex-shrink: 0;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .document-type {
            color: var(--primary-color) !important;
            font-weight: 600;
        }

        .pdf-file {
            color: #dc3545 !important;
            font-weight: 600;
        }

        .document-data {
            color: #17a2b8 !important;
            font-weight: 600;
        }

        .info-section {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            min-height: 0;
            overflow: hidden;
        }

        .file-details {
            margin-bottom: 0;
            margin-top: auto;
            flex-shrink: 0;
            padding-top: 10px;
            border-top: 1px solid rgba(93, 14, 38, 0.1);
        }

        .detail-item {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
            font-size: 0.85rem;
        }

        .detail-item .label {
            color: #666;
            font-weight: 500;
            margin-right: 5px;
        }

        .detail-item .value {
            color: #333;
            font-weight: 600;
        }

        .privacy-consent {
            color: #28a745 !important;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .file-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
            margin-top: auto;
            padding-top: 10px;
            flex-shrink: 0;
            flex-direction: column;
            align-items: stretch;
        }

        .action-buttons {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-bottom: 8px;
            justify-content: flex-start;
        }

        .approval-actions {
            display: flex;
            gap: 8px;
            justify-content: flex-start;
            padding-left: 0;
            border-left: none;
        }

        .rejected-message {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 12px 16px;
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            text-align: center;
        }

        .status-display {
            margin-left: auto;
            padding-left: 15px;
            border-left: 2px solid rgba(93, 14, 38, 0.1);
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .status-badge.status-approved {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .status-badge.status-rejected {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .btn-approve {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s ease;
            font-size: 0.8rem;
        }

        .btn-approve:hover {
            background: linear-gradient(135deg, #218838 0%, #1ea085 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .btn-reject {
            background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%);
            color: white;
            font-weight: 600;
            padding: 8px 16px;
            border-radius: 6px;
            transition: all 0.3s ease;
            font-size: 0.8rem;
        }

        .btn-reject:hover {
            background: linear-gradient(135deg, #c82333 0%, #d63031 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3);
        }

        .btn {
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 4px;
            text-decoration: none;
            font-size: 0.8rem;
        }

        .btn-info {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%);
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, #ffc107 0%, #ffb300 100%);
            color: #212529;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            border-radius: 20px;
            border: 2px dashed rgba(93, 14, 38, 0.2);
        }

        .empty-state i {
            font-size: 4rem;
            color: #ccc;
            margin-bottom: 20px;
        }

        .empty-state h3 {
            color: #666;
            margin: 0 0 10px 0;
        }

        .empty-state p {
            color: #999;
            margin: 0;
        }

        @media (max-width: 768px) {
            .action-bar {
                flex-direction: column;
                gap: 15px;
            }

            .search-box input {
                width: 100%;
            }

            .files-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 1200px) {
            .files-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 900px) {
            .files-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .files-grid {
                grid-template-columns: 1fr;
            }

            .file-actions {
                justify-content: center;
            }

            .approval-actions {
                margin-left: 0;
                padding-left: 0;
                border-left: none;
                border-top: 2px solid rgba(93, 14, 38, 0.1);
                padding-top: 10px;
                margin-top: 10px;
            }

            .status-display {
                margin-left: 0;
                padding-left: 0;
                border-left: none;
                border-top: 2px solid rgba(93, 14, 38, 0.1);
                padding-top: 10px;
                margin-top: 10px;
            }
        }

        /* Notification animations */
        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }

        @keyframes slideOutRight {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }

        .notification-content {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Expandable Submenu Styles */
        .has-submenu {
            position: relative;
        }

        .submenu-toggle {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            text-decoration: none;
            color: inherit;
            padding: 12px 20px;
            cursor: pointer;
        }

        .submenu-arrow {
            font-size: 0.8rem;
        }

        .has-submenu.active .submenu-arrow {
            transform: rotate(180deg);
        }

        .submenu {
            max-height: 0;
            overflow: hidden;
            background: rgba(0, 0, 0, 0.2);
        }

        .has-submenu.active .submenu {
            max-height: 200px;
        }

        .submenu li {
            list-style: none;
        }

        .submenu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 20px 10px 40px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 0.9rem;
        }

        .submenu i {
            font-size: 0.9rem;
            width: 16px;
            text-align: center;
        }

        /* Modal Styles for Document Data */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
        }

        .modal-content {
            background-color: #fefefe;
            margin: 2% auto;
            padding: 0;
            border: none;
            border-radius: 15px;
            width: 80%;
            height: 80vh;
            max-width: 1400px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            animation: modalSlideIn 0.3s ease-out;
            position: relative;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 20px 30px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 1.3rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .modal-header .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .modal-header .close:hover {
            opacity: 0.7;
            transform: scale(1.1);
        }

        .modal-body {
            padding: 30px;
            height: calc(80vh - 80px);
            overflow-y: auto;
        }
    </style>

    <!-- Include JavaScript file -->
    <script src="assets/js/employee-send-files.js?v=<?= time() ?>"></script>
</body>
</html>
