<?php
require_once '../../config/database.php';
require_once '../../utils/response.php';
require_once '../../middleware/auth.php';

// 設定回應標頭
header('Content-Type: application/json; charset=UTF-8');

// 取得當前請求方法
$method = $_SERVER['REQUEST_METHOD'];

// 連接資料庫
$database = new Database();
$db = $database->getConnection();

// 驗證登入
$user = requireAuth();

switch ($method) {
    case 'GET':
        handleGet($db, $user);
        break;
    case 'POST':
        // 只有老師和管理員可以建立測驗
        requireRole(['ADMIN', 'TEACHER']);
        handlePost($db, $user);
        break;
    case 'PUT':
        requireRole(['ADMIN', 'TEACHER']);
        handlePut($db, $user);
        break;
    case 'DELETE':
        requireRole(['ADMIN', 'TEACHER']);
        handleDelete($db, $user);
        break;
    default:
        Response::error('不支援的請求方法', 405);
}

function handleDelete($db, $user)
{
    $data = Response::getJsonInput();

    if (!isset($data['id'])) {
        Response::error('缺少測驗 ID');
    }

    try {
        $db->beginTransaction();

        // 1. 檢查測驗是否存在且有權限刪除
        $checkQuery = "SELECT CreatedBy FROM exams WHERE ExamID = ?";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->execute([$data['id']]);
        $exam = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if (!$exam) {
            Response::error('測驗不存在', 404);
        }

        // 非管理員只能刪除自己的測驗
        if ($user['role'] !== 'ADMIN' && $exam['CreatedBy'] != $user['user_id']) {
            Response::error('無權限刪除此測驗', 403);
        }

        // 2. 刪除關聯的題目
        $delQuestionsStmt = $db->prepare("DELETE FROM exam_questions WHERE ExamID = ?");
        $delQuestionsStmt->execute([$data['id']]);

        // 3. 刪除測驗記錄 (可選：如果要保留學生成績記錄，可以不刪或軟刪除)
        // 這裡我們先保留 exam_records，只刪除 exam 本身
        // 如果需要刪除記錄：
        // $delRecordsStmt = $db->prepare("DELETE FROM exam_records WHERE ExamID = ?");
        // $delRecordsStmt->execute([$data['id']]);

        // 4. 刪除測驗
        $delExamStmt = $db->prepare("DELETE FROM exams WHERE ExamID = ?");
        $delExamStmt->execute([$data['id']]);

        $db->commit();
        Response::success(null, '測驗刪除成功');
    } catch (PDOException $e) {
        $db->rollBack();
        Response::error('刪除失敗: ' . $e->getMessage());
    }
}

// ... handleGet and handlePost ...

function handlePut($db, $user)
{
    $data = Response::getJsonInput();

    if (!isset($data['id'])) Response::error('缺少測驗 ID');
    if (!isset($data['title'])) Response::error('測驗標題為必填');

    try {
        $db->beginTransaction();

        // 1. Update Exam Metadata
        $query = "UPDATE exams SET Title = :title, Duration = :duration, AttemptLimit = :attempt_limit, 
                  StartTime = :start_time, EndTime = :end_time, IsPublished = :is_published, IsRandomOrder = :is_random_order 
                  WHERE ExamID = :id";

        $stmt = $db->prepare($query);

        $duration = $data['duration'] ?? 60;
        $attemptLimit = $data['attempt_limit'] ?? 1;
        $startTime = !empty($data['start_time']) ? $data['start_time'] : null;
        $endTime = !empty($data['end_time']) ? $data['end_time'] : null;
        $isPublished = $data['is_published'] ?? false;
        $isRandomOrder = $data['is_random_order'] ?? false;

        $stmt->bindParam(':title', $data['title']);
        $stmt->bindParam(':duration', $duration);
        $stmt->bindParam(':attempt_limit', $attemptLimit);
        $stmt->bindParam(':start_time', $startTime);
        $stmt->bindParam(':end_time', $endTime);
        $stmt->bindParam(':is_published', $isPublished, PDO::PARAM_BOOL);
        $stmt->bindParam(':is_random_order', $isRandomOrder, PDO::PARAM_BOOL);
        $stmt->bindParam(':id', $data['id']);

        $stmt->execute();

        // 2. Update Questions (Reset and Re-insert)
        if (isset($data['questions']) && is_array($data['questions'])) {
            // Delete old
            $delStmt = $db->prepare("DELETE FROM exam_questions WHERE ExamID = ?");
            $delStmt->execute([$data['id']]);

            // Insert new
            if (!empty($data['questions'])) {
                $qQuery = "INSERT INTO exam_questions (ExamID, QuestionID, OrderNum) VALUES (?, ?, ?)";
                $qStmt = $db->prepare($qQuery);
                foreach ($data['questions'] as $index => $qid) {
                    $qStmt->execute([$data['id'], $qid, $index + 1]);
                }
            }
        }

        $db->commit();
        Response::success(null, '測驗更新成功');
    } catch (PDOException $e) {
        $db->rollBack();
        Response::error('更新失敗: ' . $e->getMessage());
    }
}

function handleGet($db, $user)
{
    // 如果有指定 id，則獲取單一測驗詳情
    if (isset($_GET['id'])) {
        $exam_id = $_GET['id'];

        $query = "SELECT * FROM exams WHERE ExamID = :id";

        // 學生只能看到已發布的測驗
        if ($user['role'] === 'STUDENT') {
            $query .= " AND IsPublished = TRUE";
        }

        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $exam_id);
        $stmt->execute();

        $exam = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($exam) {
            // 獲取測驗包含的題目數量
            $countQuery = "SELECT COUNT(*) as QuestionCount, SUM(q.Points) as TotalPoints 
                          FROM exam_questions eq
                          JOIN questions q ON eq.QuestionID = q.QuestionID
                          WHERE eq.ExamID = :id";
            $countStmt = $db->prepare($countQuery);
            $countStmt->bindParam(':id', $exam_id);
            $countStmt->execute();
            $stats = $countStmt->fetch(PDO::FETCH_ASSOC);

            $exam['QuestionCount'] = $stats['QuestionCount'];
            $exam['TotalPoints'] = $stats['TotalPoints'] ?? 0;

            // Fetch selected questions for editing
            $qStmt = $db->prepare("SELECT QuestionID FROM exam_questions WHERE ExamID = :id");
            $qStmt->execute([':id' => $exam_id]);
            $exam['Questions'] = $qStmt->fetchAll(PDO::FETCH_COLUMN);

            Response::success($exam);
        } else {
            Response::error('找不到測驗', 404);
        }
    } else {
        // 獲取測驗列表
        $query = "SELECT e.*, u.Username as CreatorName,
                 (SELECT COUNT(*) FROM exam_questions eq WHERE eq.ExamID = e.ExamID) as QuestionCount
                 FROM exams e
                 LEFT JOIN users u ON e.CreatedBy = u.UserID
                 WHERE 1=1";

        // 學生只能看到已發布的測驗
        if ($user['role'] === 'STUDENT') {
            $query .= " AND e.IsPublished = TRUE";

            // 檢查是否在開放時間內
            // $query .= " AND (e.StartTime IS NULL OR e.StartTime <= NOW())"; 
            // $query .= " AND (e.EndTime IS NULL OR e.EndTime >= NOW())";
            // 暫時不強制過濾，讓前端顯示狀態
        }

        // 篩選特定老師
        if (isset($_GET['creator_id']) && !empty($_GET['creator_id'])) {
            $query .= " AND e.CreatedBy = :creator_id";
        }

        // 排序
        $query .= " ORDER BY e.CreatedAt DESC";

        $stmt = $db->prepare($query);

        if (isset($_GET['creator_id']) && !empty($_GET['creator_id'])) {
            $stmt->bindParam(':creator_id', $_GET['creator_id']);
        }

        $stmt->execute();
        $exams = $stmt->fetchAll(PDO::FETCH_ASSOC);

        Response::success($exams);
    }
}

function handlePost($db, $user)
{
    $data = Response::getJsonInput();

    // 驗證必填欄位
    if (!isset($data['title'])) {
        Response::error('測驗標題為必填', 400);
    }

    try {
        $db->beginTransaction();

        $query = "INSERT INTO exams (Title, Duration, AttemptLimit, StartTime, EndTime, IsPublished, IsRandomOrder, CreatedBy) 
                  VALUES (:title, :duration, :attempt_limit, :start_time, :end_time, :is_published, :is_random_order, :created_by)";

        $stmt = $db->prepare($query);

        // 預設值與參數綁定
        $duration = $data['duration'] ?? 60;
        $attemptLimit = $data['attempt_limit'] ?? 1;
        $startTime = !empty($data['start_time']) ? $data['start_time'] : null;
        $endTime = !empty($data['end_time']) ? $data['end_time'] : null;
        $isPublished = $data['is_published'] ?? false;
        $isRandomOrder = $data['is_random_order'] ?? false;
        $stmt->bindParam(':title', $data['title']);
        $stmt->bindParam(':duration', $duration);
        $stmt->bindParam(':attempt_limit', $attemptLimit);
        $stmt->bindParam(':start_time', $startTime);
        $stmt->bindParam(':end_time', $endTime);
        $stmt->bindParam(':is_published', $isPublished, PDO::PARAM_BOOL);
        $stmt->bindParam(':is_random_order', $isRandomOrder, PDO::PARAM_BOOL);
        $stmt->bindParam(':created_by', $user['user_id']);

        if ($stmt->execute()) {
            $examId = $db->lastInsertId();

            // 如果有選擇題目，寫入 exam_questions
            if (isset($data['questions']) && is_array($data['questions']) && !empty($data['questions'])) {
                $qQuery = "INSERT INTO exam_questions (ExamID, QuestionID, OrderNum) VALUES (?, ?, ?)";
                $qStmt = $db->prepare($qQuery);

                foreach ($data['questions'] as $index => $qid) {
                    $qStmt->execute([$examId, $qid, $index + 1]);
                }
            }

            $db->commit();
            Response::success(['exam_id' => $examId], '測驗建立成功', 201);
        } else {
            $db->rollBack();
            Response::error('測驗建立失敗');
        }
    } catch (PDOException $e) {
        $db->rollBack();
        error_log("Create Exam Error: " . $e->getMessage());
        Response::error('資料庫錯誤：' . $e->getMessage());
    }
}
