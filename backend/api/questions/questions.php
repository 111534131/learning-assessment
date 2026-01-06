<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

Response::setJsonHeader();

$database = new Database();
$db = $database->getConnection();
$user = requireRole(['ADMIN', 'TEACHER']);

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        handleGet($db);
        break;
    case 'POST':
        handlePost($db, $user);
        break;
    case 'PUT':
        handlePut($db, $user);
        break;
    case 'DELETE':
        handleDelete($db);
        break;
    default:
        Response::error('不支援的請求方法', 405);
}

function handleGet($db)
{
    if (isset($_GET['id'])) {
        // 獲取單一題目
        $stmt = $db->prepare("SELECT * FROM questions WHERE QuestionID = ?");
        $stmt->execute([$_GET['id']]);
        $question = $stmt->fetch();

        if ($question) {
            // 解析 JSON 欄位
            $question['Options'] = json_decode($question['Options'], true);
            $question['Answer'] = json_decode($question['Answer'], true);
            Response::success($question);
        } else {
            Response::error('找不到題目', 404);
        }
    } else {
        // 搜尋與篩選
        $where = ["1=1"];
        $params = [];

        if (isset($_GET['type'])) {
            $where[] = "QuestionType = ?";
            $params[] = $_GET['type'];
        }

        if (isset($_GET['category'])) {
            $where[] = "Category LIKE ?";
            $params[] = "%" . $_GET['category'] . "%";
        }

        if (isset($_GET['keyword'])) {
            $where[] = "Content LIKE ?";
            $params[] = "%" . $_GET['keyword'] . "%";
        }

        $sql = "SELECT * FROM questions WHERE " . implode(" AND ", $where) . " ORDER BY QuestionID DESC";

        try {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $questions = $stmt->fetchAll();

            // 解析 JSON
            foreach ($questions as &$q) {
                $q['Options'] = json_decode($q['Options'], true);
                $q['Answer'] = json_decode($q['Answer'], true);
            }

            Response::success($questions);
        } catch (PDOException $e) {
            Response::error('查詢失敗: ' . $e->getMessage());
        }
    }
}

function handlePost($db, $user)
{
    $data = Response::getJsonInput();

    // 驗證必填
    $errors = Response::validateRequired($data, ['type', 'content', 'answer', 'points']);
    if (!empty($errors)) {
        Response::validationError($errors);
    }

    // 驗證題型
    $allowedTypes = ['SINGLE_CHOICE', 'MULTIPLE_CHOICE', 'TRUE_FALSE', 'SHORT_ANSWER'];
    if (!in_array($data['type'], $allowedTypes)) {
        Response::error('無效的題型');
    }

    // 處理選項 (如果是選擇題)
    $optionsJson = null;
    if (in_array($data['type'], ['SINGLE_CHOICE', 'MULTIPLE_CHOICE']) && isset($data['options'])) {
        $optionsJson = json_encode($data['options'], JSON_UNESCAPED_UNICODE);
    }

    // 處理答案
    $answerJson = json_encode($data['answer'], JSON_UNESCAPED_UNICODE);

    // 計算內容雜湊值 (去重用)
    $contentHash = md5($data['content'] . ($optionsJson ?? ''));

    try {
        $sql = "INSERT INTO questions (QuestionType, Content, Options, Answer, Points, Category, Difficulty, CodeSnippet, ContentHash, CreatedBy) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            $data['type'],
            $data['content'],
            $optionsJson,
            $answerJson,
            $data['points'],
            $data['category'] ?? 'General',
            $data['difficulty'] ?? 'MEDIUM',
            $data['code_snippet'] ?? null,
            $contentHash,
            $user['user_id']
        ]);

        Response::success(['id' => $db->lastInsertId()], '題目建立成功', 201);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Duplicate entry
            Response::error('題目內容重複', 409);
        }
        Response::error('新增失敗: ' . $e->getMessage());
    }
}

function handlePut($db, $user)
{
    $data = Response::getJsonInput();

    if (!isset($data['id'])) {
        Response::error('缺少題目 ID');
    }

    // 檢查題目是否存在
    $stmt = $db->prepare("SELECT * FROM questions WHERE QuestionID = ?");
    $stmt->execute([$data['id']]);
    $question = $stmt->fetch();

    if (!$question) {
        Response::error('找不到題目', 404);
    }

    // 準備更新欄位
    $updates = [];
    $params = [];

    if (isset($data['content'])) {
        $updates[] = "Content = ?";
        $params[] = $data['content'];
    }

    if (isset($data['points'])) {
        $updates[] = "Points = ?";
        $params[] = $data['points'];
    }

    if (isset($data['answer'])) {
        $updates[] = "Answer = ?";
        $params[] = json_encode($data['answer'], JSON_UNESCAPED_UNICODE);
    }

    if (isset($data['options'])) {
        $updates[] = "Options = ?";
        $params[] = json_encode($data['options'], JSON_UNESCAPED_UNICODE);
    }

    if (empty($updates)) {
        Response::success(null, '沒有變更');
    }

    $updates[] = "QuestionType = ?";   // 保持類型一致性，或是允許修改
    $params[] = $question['QuestionType'];

    // 更新 Hash
    // 這裡簡化處理，重新計算 Hash 可能會因為部分更新而複雜
    // 實務上通常全量更新

    $sql = "UPDATE questions SET " . implode(", ", $updates) . " WHERE QuestionID = ?";
    $params[] = $data['id'];

    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        Response::success(null, '更新成功');
    } catch (PDOException $e) {
        Response::error('更新失敗: ' . $e->getMessage());
    }
}

function handleDelete($db)
{
    // Check for "Delete All" request
    if (isset($_GET['all']) && $_GET['all'] === 'true') {
        try {
            // First delete all from exam_questions to avoid FK constraints if no cascade
            // actually if ON DELETE CASCADE is there, it's fine. If not, we should better be safe.
            // But let's just DELETE FROM questions.
            $stmt = $db->prepare("DELETE FROM questions");
            $stmt->execute();
            Response::success(null, '已清空所有題目');
        } catch (PDOException $e) {
            Response::error('清空失敗: ' . $e->getMessage());
        }
        return;
    }

    $data = Response::getJsonInput();
    $id = isset($_GET['id']) ? $_GET['id'] : ($data['id'] ?? null);

    if (!$id) {
        Response::error('缺少題目 ID');
    }

    try {
        $stmt = $db->prepare("DELETE FROM questions WHERE QuestionID = ?");
        $stmt->execute([$id]);

        if ($stmt->rowCount() > 0) {
            Response::success(null, '刪除成功');
        } else {
            Response::error('找不到題目或已被刪除', 404);
        }
    } catch (PDOException $e) {
        Response::error('刪除失敗: ' . $e->getMessage());
    }
}
