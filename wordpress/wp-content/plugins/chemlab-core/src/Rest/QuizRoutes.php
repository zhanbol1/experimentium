<?php

declare(strict_types=1);

namespace ChemLab\Rest;

use ChemLab\Quiz\QuizService;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

final class QuizRoutes
{
    public static function register(): void
    {
        register_rest_route('chemlab/v1', '/quizzes/(?P<id>\d+)/questions', [
            'methods'             => 'GET',
            'callback'            => [self::class, 'questions'],
            'permission_callback' => '__return_true',
            'args'                => [
                'id' => [
                    'type'              => 'integer',
                    'required'          => true,
                    'sanitize_callback' => 'absint',
                ],
            ],
        ]);

        register_rest_route('chemlab/v1', '/quizzes/(?P<id>\d+)/check', [
            'methods'             => 'POST',
            'callback'            => [self::class, 'check'],
            'permission_callback' => '__return_true',
            'args'                => [
                'id' => [
                    'type'              => 'integer',
                    'required'          => true,
                    'sanitize_callback' => 'absint',
                ],
            ],
        ]);
    }

    public static function questions(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $quizId = (int) $request['id'];
        if (get_post_type($quizId) !== 'quiz') {
            return new WP_Error('chemlab_quiz_missing', __('Quiz not found.', 'chemlab'), ['status' => 404]);
        }

        return new WP_REST_Response([
            'quiz_id'   => $quizId,
            'questions' => QuizService::publicQuestions($quizId),
        ]);
    }

    public static function check(WP_REST_Request $request): WP_REST_Response|WP_Error
    {
        $quizId = (int) $request['id'];
        if (get_post_type($quizId) !== 'quiz') {
            return new WP_Error('chemlab_quiz_missing', __('Quiz not found.', 'chemlab'), ['status' => 404]);
        }

        $raw = $request->get_json_params();
        if (! is_array($raw)) {
            $raw = [];
        }
        $answersIn = $raw['answers'] ?? [];
        if (! is_array($answersIn)) {
            return new WP_Error('chemlab_bad_answers', __('Answers must be an array.', 'chemlab'), ['status' => 400]);
        }

        $answers = [];
        foreach ($answersIn as $value) {
            if ($value === null || $value === '') {
                $answers[] = null;
                continue;
            }
            $answers[] = absint($value);
        }

        $result = QuizService::grade($quizId, $answers);
        $result['quiz_id'] = $quizId;
        $result['saved']   = false;
        // Attempt persistence comes later (chemlab_quiz_attempts table). Guests never save.

        return new WP_REST_Response($result);
    }
}
