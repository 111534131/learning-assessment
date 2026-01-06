<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

$user = requireRole(['ADMIN', 'TEACHER']);
$data = Response::getJsonInput();

if (!isset($data['questions']) || !is_array($data['questions'])) {
    Response::error('無效的資料格式');
}

$questions = $data['questions'];
$database = new Database();
$db = $database->getConnection();

$count = 0;

try {
    $db->beginTransaction();

    $sql = "INSERT INTO questions (QuestionType, Content, Options, Answer, Points, Category, ContentHash, CreatedBy) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $db->prepare($sql);

    foreach ($questions as $q) {
        // 再次驗證資料
        if (empty($q['content'])) continue;

        $optionsJson = !empty($q['options']) ? json_encode($q['options'], JSON_UNESCAPED_UNICODE) : null;
        $answerJson = json_encode($q['answer'], JSON_UNESCAPED_UNICODE);
        $contentHash = md5($q['content'] . ($optionsJson ?? ''));

        try {
            $stmt->execute([
                $q['type'],
                $q['content'],
                $optionsJson,
                $answerJson,
                $q['points'] ?? 10,
                $data['category'] ?? 'Imported', // Use provided category or default
                $contentHash,
                $user['user_id']
            ]);
            $count++;
        } catch (PDOException $e) {
            // 忽略重複匯入 (Duplicate entry)
            if ($e->getCode() != 23000) {
                throw $e;
            }
        }
    }

    $db->commit();
    Response::success(['imported_count' => $count], '匯入完成');
} catch (Exception $e) {
    $db->rollBack();
    Response::error('匯入失敗: ' . $e->getMessage());
}
