<?php
declare(strict_types=1);

function mark_submission(int $id): void
{
    $key = '';
    try {
        extend_time(180);
        $s = q('SELECT sub.photo_path, q.question_text, q.solution_text, q.steps
                FROM submissions sub JOIN questions q ON q.id = sub.question_id WHERE sub.id = ?', [$id])->fetch();
        if (!$s) return;
        q("UPDATE submissions SET status = 'marking', ai_error = NULL WHERE id = ?", [$id]);
        $cfg = ai_config();
        $key = $cfg['key'];
        q('UPDATE submissions SET ai_provider = ?, ai_model = ? WHERE id = ?', [$cfg['provider'], $cfg['model'], $id]);
        $scheme = json_decode($s['steps'], true);
        $text = ai_complete($cfg, marking_prompt($s['question_text'], $s['solution_text'], $scheme), photo_b64($s['photo_path']), MARKING_SCHEMA);
        $result = validate_marking(parse_ai_json($text), $scheme);
        if (!$result['readable']) {
            q("UPDATE submissions SET status = 'unreadable', ai_result = ? WHERE id = ?", [json_encode($result), $id]);
            return;
        }
        q("UPDATE submissions SET status = 'marked', ai_result = ?, ai_score = ? WHERE id = ?", [json_encode($result), $result['total'], $id]);
    } catch (Throwable $e) {
        try {
            $msg = $e->getMessage();
            if ($key !== '') $msg = str_replace($key, '[key hidden]', $msg);
            q("UPDATE submissions SET status = 'failed', ai_error = ? WHERE id = ?", [mb_substr($msg, 0, 1000), $id]);
        } catch (Throwable) {
        }
    }
}
