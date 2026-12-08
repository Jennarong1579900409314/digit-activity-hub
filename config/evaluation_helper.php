<?php
/**
 * Shared helpers for activity evaluation questions, statistics calculation, and cleanup.
 */

if (!function_exists('getDefaultEvaluationQuestions')) {
    /**
     * Return standard 13 default evaluation questions: [category, question_text].
     */
    function getDefaultEvaluationQuestions(): array {
        return [
            ['กระบวนการ ขั้นตอนการให้บริการ', '1.1 การประชาสัมพันธ์โครงการ'],
            ['กระบวนการ ขั้นตอนการให้บริการ', '1.2 ความเหมาะสมของสถานที่'],
            ['กระบวนการ ขั้นตอนการให้บริการ', '1.3 ความเหมาะสมของระยะเวลา'],
            ['กระบวนการ ขั้นตอนการให้บริการ', '1.4 การจัดลำดับขั้นตอนของกิจกรรม'],
            ['การอำนวยความสะดวก', '2.1 เอกสารประกอบกิจกรรม'],
            ['การอำนวยความสะดวก', '2.2 โสตทัศนูปกรณ์'],
            ['การอำนวยความสะดวก', '2.3 เจ้าหน้าที่สนับสนุน'],
            ['การอำนวยความสะดวก', '2.4 อาหาร เครื่องดื่ม และสถานที่'],
            ['คุณภาพการให้บริการ', '3.1 ได้รับความรู้หรือประสบการณ์ใหม่'],
            ['คุณภาพการให้บริการ', '3.2 นำสิ่งที่ได้รับไปประยุกต์ใช้ได้'],
            ['คุณภาพการให้บริการ', '3.3 สิ่งที่ได้รับตรงตามความคาดหวัง'],
            ['คุณภาพการให้บริการ', '3.4 กิจกรรมเอื้อต่อการเรียนรู้'],
            ['คุณภาพการให้บริการ', '3.5 ประโยชน์ที่ได้รับจากกิจกรรม'],
        ];
    }
}

if (!function_exists('ensureDefaultEvaluationQuestionsForReport')) {
    /**
     * Populate standard evaluation questions if an activity has none yet.
     */
    function ensureDefaultEvaluationQuestionsForReport(PDO $pdo, int $activity_id): void {
        if ($activity_id <= 0) {
            return;
        }
        $stmt_check_q = $pdo->prepare("SELECT COUNT(*) FROM evaluation_questions WHERE activity_id = ?");
        $stmt_check_q->execute([$activity_id]);
        if ((int)$stmt_check_q->fetchColumn() === 0) {
            $insQ = $pdo->prepare("INSERT INTO evaluation_questions (activity_id, category, question_text, order_num) VALUES (?, ?, ?, ?)");
            foreach (getDefaultEvaluationQuestions() as $order => $question) {
                $insQ->execute([$activity_id, $question[0], $question[1], $order + 1]);
            }
        }
    }
}

if (!function_exists('fetchActivityEvaluationStats')) {
    /**
     * Compute per-question Mean and population SD, recovering orphaned/reordered question_id answers.
     */
    function fetchActivityEvaluationStats(PDO $pdo, int $activity_id, bool $orderByQuestionNumber = true): array {
        $stmtQ = $pdo->prepare("
            SELECT id AS question_id, category, question_text, order_num
            FROM evaluation_questions
            WHERE activity_id = ?
            ORDER BY order_num ASC, id ASC
        ");
        $stmtQ->execute([$activity_id]);
        $questions = $stmtQ->fetchAll(PDO::FETCH_ASSOC);
        if (empty($questions)) {
            return [];
        }

        $byId = [];
        $byText = [];
        $byOrder = [];
        $scoresByIdx = [];

        foreach ($questions as $idx => $q) {
            $qid = (int)$q['question_id'];
            $ord = (int)$q['order_num'];
            $txt = trim((string)$q['question_text']);

            $byId[$qid] = $idx;
            if ($txt !== '' && !isset($byText[$txt])) {
                $byText[$txt] = $idx;
            }
            if (!isset($byOrder[$ord])) {
                $byOrder[$ord] = $idx;
            }
            $scoresByIdx[$idx] = [];
        }

        // Preserve original question creation order (id ASC) for orphaned positional fallback
        $posToIdxByCreation = array_keys($questions);
        usort($posToIdxByCreation, static function (int $idxA, int $idxB) use ($questions): int {
            return (int)$questions[$idxA]['question_id'] <=> (int)$questions[$idxB]['question_id'];
        });

        $stmtA = $pdo->prepare("
            SELECT
                ea.evaluation_id,
                ea.question_id,
                ea.score,
                eq.question_text AS src_question_text,
                eq.order_num AS src_order_num
            FROM evaluation_answers ea
            INNER JOIN evaluations e ON ea.evaluation_id = e.id
            LEFT JOIN evaluation_questions eq ON ea.question_id = eq.id
            WHERE e.activity_id = ?
            ORDER BY ea.evaluation_id ASC, ea.id ASC
        ");
        $stmtA->execute([$activity_id]);

        $questionCount = count($questions);
        $currentEvalId = null;
        $evalPos = 0;

        while ($ans = $stmtA->fetch(PDO::FETCH_ASSOC)) {
            $evalId = (int)$ans['evaluation_id'];
            if ($evalId !== $currentEvalId) {
                $currentEvalId = $evalId;
                $evalPos = 0;
            } else {
                $evalPos++;
            }

            $qid = (int)$ans['question_id'];
            $targetIdx = null;

            if (isset($byId[$qid])) {
                $targetIdx = $byId[$qid];
            } elseif ($ans['src_question_text'] !== null) {
                $srcTxt = trim((string)$ans['src_question_text']);
                $srcOrd = (int)$ans['src_order_num'];
                if ($srcTxt !== '' && isset($byText[$srcTxt])) {
                    $targetIdx = $byText[$srcTxt];
                } elseif (isset($byOrder[$srcOrd])) {
                    $targetIdx = $byOrder[$srcOrd];
                }
            } elseif ($qid >= 1 && $qid <= $questionCount && isset($byOrder[$qid])) {
                $targetIdx = $byOrder[$qid];
            } elseif (isset($posToIdxByCreation[$evalPos])) {
                $targetIdx = $posToIdxByCreation[$evalPos];
            }

            if ($targetIdx !== null) {
                $scoresByIdx[$targetIdx][] = (float)$ans['score'];
            }
        }

        $stats = [];
        foreach ($questions as $idx => $q) {
            $scores = $scoresByIdx[$idx];
            $m = null;
            $sd = null;
            $n = count($scores);
            if ($n > 0) {
                $m = array_sum($scores) / $n;
                $sumSq = 0.0;
                foreach ($scores as $s) {
                    $diff = $s - $m;
                    $sumSq += $diff * $diff;
                }
                $sd = sqrt($sumSq / $n);
            }

            $stats[] = [
                'question_id' => $q['question_id'],
                'category' => $q['category'],
                'question_text' => $q['question_text'],
                'order_num' => $q['order_num'],
                'm' => $m,
                'sd' => $sd,
            ];
        }

        if ($orderByQuestionNumber) {
            usort($stats, static function (array $a, array $b): int {
                $numA = preg_match('/^\s*(\d+(?:\.\d+)?)/', (string)$a['question_text'], $mA) ? (float)$mA[1] : 0.0;
                $numB = preg_match('/^\s*(\d+(?:\.\d+)?)/', (string)$b['question_text'], $mB) ? (float)$mB[1] : 0.0;

                $rankA = $numA > 0 ? 0 : 1;
                $rankB = $numB > 0 ? 0 : 1;
                if ($rankA !== $rankB) {
                    return $rankA <=> $rankB;
                }
                if ($numA !== $numB) {
                    return $numA <=> $numB;
                }
                $ordCmp = (int)$a['order_num'] <=> (int)$b['order_num'];
                return $ordCmp !== 0 ? $ordCmp : ((int)$a['question_id'] <=> (int)$b['question_id']);
            });
        }

        return $stats;
    }
}

if (!function_exists('deleteActivityEvaluations')) {
    /**
     * Delete all evaluation answers (including orphaned question IDs), evaluations, and questions for an activity.
     */
    function deleteActivityEvaluations(PDO $pdo, int $activity_id): void {
        $startedTx = false;
        if (!$pdo->inTransaction()) {
            $pdo->beginTransaction();
            $startedTx = true;
        }
        try {
            $stmtAnsByEval = $pdo->prepare("
                DELETE a FROM evaluation_answers a
                INNER JOIN evaluations e ON a.evaluation_id = e.id
                WHERE e.activity_id = ?
            ");
            $stmtAnsByEval->execute([$activity_id]);

            $stmtAnsByQ = $pdo->prepare("
                DELETE a FROM evaluation_answers a
                INNER JOIN evaluation_questions q ON a.question_id = q.id
                WHERE q.activity_id = ?
            ");
            $stmtAnsByQ->execute([$activity_id]);

            $stmtEvals = $pdo->prepare("DELETE FROM evaluations WHERE activity_id = ?");
            $stmtEvals->execute([$activity_id]);

            $stmtQs = $pdo->prepare("DELETE FROM evaluation_questions WHERE activity_id = ?");
            $stmtQs->execute([$activity_id]);

            if ($startedTx) {
                $pdo->commit();
            }
        } catch (Throwable $e) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
