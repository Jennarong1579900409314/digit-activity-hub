<?php
header('Content-Type: application/json; charset=utf-8');

require_once '../../config/security.php';
require_admin_post_csrf();

require_once '../../config/database.php';

$action = $_POST['action'] ?? '';

if ($action === 'toggle_cert_status') {
    $activity_id = (int)($_POST['activity_id'] ?? 0);
    $status = $_POST['status'] ?? 'closed';
    
    if (in_array($status, ['open', 'closed'])) {
        $stmt = $pdo->prepare("UPDATE activities SET cert_status = ? WHERE id = ?");
        if ($stmt->execute([$status, $activity_id])) {
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
    }
}
elseif ($action === 'save_cert_settings') {
    $activity_id = (int)($_POST['activity_id'] ?? 0);
    $cert_title = $_POST['cert_title'] ?? '';
    $cert_subtitle = $_POST['cert_subtitle'] ?? '';
    $cert_desc1 = $_POST['cert_desc1'] ?? '';
    $cert_desc2 = $_POST['cert_desc2'] ?? '';
    $cert_footer = $_POST['cert_footer'] ?? '';
    $cert_date_text = $_POST['cert_date_text'] ?? '';
    $cert_signer_name = $_POST['cert_signer_name'] ?? '';
    $cert_signer_pos = $_POST['cert_signer_pos'] ?? '';
    
    $templatePath = null;
    $signaturePath = null;
    $uploadDir = '../../uploads/certificates/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
    $allowed_mime_types = ['image/jpeg', 'image/png', 'image/webp'];

    // Get current files to delete later if needed
    $stmt = $pdo->prepare("SELECT cert_template, cert_signature FROM activities WHERE id = ?");
    $stmt->execute([$activity_id]);
    $current_files = $stmt->fetch(PDO::FETCH_ASSOC);

    // Handle Template Upload
    if (isset($_FILES['cert_template']) && $_FILES['cert_template']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['cert_template']['name'], PATHINFO_EXTENSION));
        $mime = mime_content_type($_FILES['cert_template']['tmp_name']);
        
        if (in_array($ext, $allowed_extensions) && in_array($mime, $allowed_mime_types)) {
            $templatePath = 'uploads/certificates/template_' . $activity_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['cert_template']['tmp_name'], '../../' . $templatePath)) {
                if (!empty($current_files['cert_template']) && file_exists('../../' . $current_files['cert_template'])) {
                    unlink('../../' . $current_files['cert_template']);
                }
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'รูปแบบไฟล์ Template ไม่ถูกต้อง (รองรับ JPG, PNG, WEBP)']);
            exit;
        }
    }
    
    // Handle Signature Upload
    if (isset($_FILES['cert_signature']) && $_FILES['cert_signature']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['cert_signature']['name'], PATHINFO_EXTENSION));
        $mime = mime_content_type($_FILES['cert_signature']['tmp_name']);
        
        if (in_array($ext, $allowed_extensions) && in_array($mime, $allowed_mime_types)) {
            $signaturePath = 'uploads/certificates/signature_' . $activity_id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($_FILES['cert_signature']['tmp_name'], '../../' . $signaturePath)) {
                if (!empty($current_files['cert_signature']) && file_exists('../../' . $current_files['cert_signature'])) {
                    unlink('../../' . $current_files['cert_signature']);
                }
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'รูปแบบไฟล์ลายเซ็นไม่ถูกต้อง (รองรับ JPG, PNG, WEBP)']);
            exit;
        }
    }
    
    // Update DB
    try {
        $query = "UPDATE activities SET cert_title = ?, cert_subtitle = ?, cert_desc1 = ?, cert_desc2 = ?, cert_footer = ?, cert_date_text = ?, cert_signer_name = ?, cert_signer_pos = ?";
        $params = [$cert_title, $cert_subtitle, $cert_desc1, $cert_desc2, $cert_footer, $cert_date_text, $cert_signer_name, $cert_signer_pos];
        
        if ($templatePath) {
            $query .= ", cert_template = ?";
            $params[] = $templatePath;
        }
        if ($signaturePath) {
            $query .= ", cert_signature = ?";
            $params[] = $signaturePath;
        }
        
        $query .= " WHERE id = ?";
        $params[] = $activity_id;
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        
        echo json_encode(['success' => true]);
    } catch(PDOException $e) {
        // Prevent DB Error Disclosure in production
        error_log($e->getMessage());
        echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง']);
    }
}
else {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
