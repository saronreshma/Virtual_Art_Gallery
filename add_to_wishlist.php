<?php
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json'); // Respond with JSON

$response = ['success' => false, 'message' => ''];

if (!is_logged_in()) {
    $response['message'] = 'Please login to add to wishlist.';
    echo json_encode($response);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['artwork_id'], $_POST['action'])) {
    $user_id = get_current_user_id();
    $artwork_id = (int)$_POST['artwork_id'];
    $action = $_POST['action']; // 'add' or 'remove'

    if ($action === 'add') {
        // Check if already in wishlist
        $sql_check = "SELECT id FROM wishlist WHERE user_id = ? AND artwork_id = ?";
        if ($stmt_check = $conn->prepare($sql_check)) {
            $stmt_check->bind_param("ii", $user_id, $artwork_id);
            $stmt_check->execute();
            $stmt_check->store_result();
            if ($stmt_check->num_rows > 0) {
                $response['message'] = 'Artwork already in your wishlist.';
            } else {
                $sql_insert = "INSERT INTO wishlist (user_id, artwork_id) VALUES (?, ?)";
                if ($stmt_insert = $conn->prepare($sql_insert)) {
                    $stmt_insert->bind_param("ii", $user_id, $artwork_id);
                    if ($stmt_insert->execute()) {
                        $response['success'] = true;
                        $response['message'] = 'Artwork added to wishlist!';
                    } else {
                        $response['message'] = 'Error adding to wishlist: ' . $stmt_insert->error;
                    }
                    $stmt_insert->close();
                } else {
                    $response['message'] = 'Database error (insert).';
                }
            }
            $stmt_check->close();
        } else {
            $response['message'] = 'Database error (check).';
        }
    } elseif ($action === 'remove') {
        $sql_delete = "DELETE FROM wishlist WHERE user_id = ? AND artwork_id = ?";
        if ($stmt_delete = $conn->prepare($sql_delete)) {
            $stmt_delete->bind_param("ii", $user_id, $artwork_id);
            if ($stmt_delete->execute()) {
                $response['success'] = true;
                $response['message'] = 'Artwork removed from wishlist.';
            } else {
                $response['message'] = 'Error removing from wishlist: ' . $stmt_delete->error;
            }
            $stmt_delete->close();
        } else {
            $response['message'] = 'Database error (delete).';
        }
    } else {
        $response['message'] = 'Invalid action.';
    }
} else {
    $response['message'] = 'Invalid request.';
}

echo json_encode($response);
$conn->close();
?>