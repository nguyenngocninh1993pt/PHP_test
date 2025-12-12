<?php
$servername = "localhost"; 
$username = "root"; 
$password = "root";
$dbname = "v_store"; 
$tableName = "item_sale"; 

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");

function validateItemData($data) {
    $errors = [];

    if (empty($data['item_code'])) {
        $errors['item_code'] = "Item Code là bắt buộc.";
    } elseif (!preg_match('/^[a-zA-Z0-9\s]+$/', $data['item_code'])) {
        $errors['item_code'] = "Item Code không được chứa ký tự đặc biệt.";
    }

    if (empty($data['item_name'])) {
        $errors['item_name'] = "Item Name là bắt buộc.";
    } elseif (!preg_match('/^[a-zA-Z0-9\s]+$/', $data['item_name'])) {
        $errors['item_name'] = "Item Name không được chứa ký tự đặc biệt.";
    }

    if (empty($data['quantity']) || !is_numeric($data['quantity'])) {
        $errors['quantity'] = "Quantity phải là số và bắt buộc.";
    }
    if (empty($data['expried_date'])) {
        $errors['expried_date'] = "Expired Date là bắt buộc.";
    }

    return $errors;
}

function addItem($conn, $tableName, $data) {
    $errors = validateItemData($data);

    if (count($errors) > 0) {
        return ['success' => false, 'errors' => $errors];
    }

    $item_code = $conn->real_escape_string($data['item_code']);
    $item_name = $conn->real_escape_string($data['item_name']);
    $quantity = $conn->real_escape_string($data['quantity']);
    $expried_date = $conn->real_escape_string($data['expried_date']);
    $note = isset($data['note']) ? $conn->real_escape_string($data['note']) : null;

    $sql = "INSERT INTO $tableName (item_code, item_name, quantity, expried_date, note)
            VALUES ('$item_code', '$item_name', '$quantity', '$expried_date', '$note')";

    if ($conn->query($sql) === TRUE) {
        return ['success' => true, 'message' => "Thêm mặt hàng thành công!"];
    } else {
        return ['success' => false, 'message' => "Lỗi: " . $conn->error];
    }
}

function updateItem($conn, $tableName, $id, $data) {
    $errors = validateItemData($data);

    if (count($errors) > 0) {
        return ['success' => false, 'errors' => $errors];
    }

    $id = (int)$id;
    $item_code = $conn->real_escape_string($data['item_code']);
    $item_name = $conn->real_escape_string($data['item_name']);
    $quantity = $conn->real_escape_string($data['quantity']);
    $expried_date = $conn->real_escape_string($data['expried_date']);
    $note = isset($data['note']) ? $conn->real_escape_string($data['note']) : null;

    $sql = "UPDATE $tableName SET 
            item_code = '$item_code', 
            item_name = '$item_name', 
            quantity = '$quantity', 
            expried_date = '$expried_date', 
            note = '$note'
            WHERE id = $id";

    if ($conn->query($sql) === TRUE) {
        return ['success' => true, 'message' => "Cập nhật mặt hàng thành công!"];
    } else {
        return ['success' => false, 'message' => "Lỗi: " . $conn->error];
    }
}

function getItems($conn, $tableName) {
    $sql = "SELECT id, item_code, item_name, quantity, expried_date, note 
            FROM $tableName ORDER BY id DESC";
    $result = $conn->query($sql);

    $items = [];
    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
    }
    return $items;
}

$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$message = null;
$errors = [];
$itemToEdit = null;
$data_input = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'add';
    $data_input = $_POST;

    if ($action === 'add') {
        $result = addItem($conn, $tableName, $data_input);
    } elseif ($action === 'edit' && isset($data_input['id'])) {
        $result = updateItem($conn, $tableName, $data_input['id'], $data_input);
    }

    if (isset($result)) {
        if ($result['success']) {
            $message = $result['message'];
            header("Location: index.php?message=" . urlencode($message));
            exit();
        } else {
            $errors = $result['errors'] ?? ['general' => $result['message']];
            $action = $action === 'add' ? 'create' : 'edit';
            if ($action === 'edit') {
                $id = $data_input['id'];
                $itemToEdit = $data_input;
            }
        }
    }
}

if ($action === 'edit' && $id && !$itemToEdit) {
    $sql = "SELECT * FROM $tableName WHERE id = " . (int)$id;
    $res = $conn->query($sql);
    if ($res->num_rows === 1) {
        $itemToEdit = $res->fetch_assoc();
    } else {
        $message = "Không tìm thấy mặt hàng.";
        $action = "list";
    }
}

if ($action === "delete" && $id) {
    $conn->query("DELETE FROM $tableName WHERE id = " . (int)$id);
    header("Location: index.php?message=" . urlencode("Xóa mặt hàng thành công!"));
    exit();
}

if ($action === "list") {
    $items = getItems($conn, $tableName);
    if (isset($_GET['message'])) $message = $_GET['message'];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>V_Store - PHP Thuần</title>
<link rel="stylesheet" href="style.css">
</head>

<body>

<div class="container">

    <h1 class="title">V_Store - Items</h1>

    <?php if ($message): ?>
        <div class="alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if ($action === 'list'): ?>
        <div class="top-bar">
            <h2>Sale Items</h2>
            <a class="btn btn-add" href="index.php?action=create">+ Add New</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Item Code</th>
                    <th>Item Name</th>
                    <th>Quantity</th>
                    <th>Expired</th>
                    <th>Note</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php if (empty($items)): ?>
                <tr><td colspan="7" class="text-center">Không có dữ liệu.</td></tr>
            <?php else: foreach ($items as $item): ?>
                <tr>
                    <td><?= $item['id'] ?></td>
                    <td><?= $item['item_code'] ?></td>
                    <td><?= $item['item_name'] ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td><?= $item['expried_date'] ?></td>
                    <td><?= $item['note'] ?></td>
                    <td>
                        <a class="btn btn-edit" href="index.php?action=edit&id=<?= $item['id'] ?>">Edit</a>
                        <a class="btn btn-delete" onclick="return confirm('Xóa?')" href="index.php?action=delete&id=<?= $item['id'] ?>">Delete</a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>

    <?php else: ?>
        <h2><?= $action === 'create' ? 'Thêm mới' : 'Chỉnh sửa' ?></h2>

        <form method="post">
            <input type="hidden" name="action" value="<?= $action === 'create' ? 'add' : 'edit' ?>">
            <?php if ($action === 'edit'): ?>
                <input type="hidden" name="id" value="<?= $itemToEdit['id'] ?>">
            <?php endif; ?>

            <label>Item Code</label>
            <input type="text" name="item_code" value="<?= $itemToEdit['item_code'] ?? '' ?>">
            <?php if (isset($errors['item_code'])): ?><div class="error"><?= $errors['item_code'] ?></div><?php endif; ?>

            <label>Item Name</label>
            <input type="text" name="item_name" value="<?= $itemToEdit['item_name'] ?? '' ?>">
            <?php if (isset($errors['item_name'])): ?><div class="error"><?= $errors['item_name'] ?></div><?php endif; ?>

            <label>Quantity</label>
            <input type="number" name="quantity" value="<?= $itemToEdit['quantity'] ?? '' ?>">

            <label>Expired Date</label>
            <input type="date" name="expried_date" value="<?= $itemToEdit['expried_date'] ?? '' ?>">

            <label>Note</label>
            <input type="text" name="note" value="<?= $itemToEdit['note'] ?? '' ?>">

            <button class="btn btn-add" type="submit"><?= $action === 'create' ? 'Thêm' : 'Lưu' ?></button>
            <a href="index.php" class="btn btn-secondary">Hủy</a>
        </form>
    <?php endif; ?>

</div>

</body>
</html>
