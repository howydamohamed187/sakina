<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\DailyQuestionResource;
use App\Models\Customer;
use App\Models\DailyQuestion;
use App\Models\DailyQuestionAnswer;
use App\Services\DailyQuestionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DailyQuestionController extends ApiController
{
    public function __construct(private readonly DailyQuestionService $questions) {}

    public function show(Request $request): JsonResponse
    {
        $customer = $this->customer($request);

        if (! $customer instanceof Customer) {
            return $this->guestQuestion();
        }

        return $this->success(
            $this->payload($customer),
            __('api.daily_question_ready')
        );
    }

    public function answer(Request $request): JsonResponse
    {
        $customer = $this->customer($request);

        if (! $customer instanceof Customer) {
            return $this->guestAnswer($request);
        }

        $data = $request->validate([
            'option_id' => ['required', 'integer'],
        ]);

        $answer = $this->questions->answer($customer, (int) $data['option_id']);

        return $this->success(
            $this->payload($customer),
            $answer->is_correct
                ? __('api.daily_question_correct')
                : __('api.daily_question_wrong')
        );
    }

    private function payload(Customer $customer): array
    {
        $payload = $this->questions->todayFor($customer);

        return (new DailyQuestionResource(
            $payload['question'],
            $payload['assignment'],
            $payload['answer'],
            $this->questions->statsFor($customer),
        ))->resolve();
    }

    private function guestQuestion(?DailyQuestionAnswer $answer = null): JsonResponse
    {
        $question = DailyQuestion::query()->active()->with('options')->orderBy('id')->first();

        if (! $question) {
            return $this->error(__('api.daily_question_unavailable'), [], 422);
        }

        return $this->success(
            (new DailyQuestionResource($question, null, $answer, []))->resolve(),
            $answer
                ? __($answer->is_correct ? 'api.daily_question_correct' : 'api.daily_question_wrong')
                : __('api.daily_question_ready')
        );
    }

    private function guestAnswer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'option_id' => ['required', 'integer'],
        ]);

        $question = DailyQuestion::query()->active()->with('options')->orderBy('id')->first();
        $option = $question?->options->firstWhere('id', (int) $data['option_id']);

        if (! $question || ! $option) {
            return $this->error(__('api.daily_question_invalid_option'), ['option_id' => __('api.daily_question_invalid_option')], 422);
        }

        $answer = new DailyQuestionAnswer([
            'daily_question_option_id' => $option->id,
            'is_correct' => $option->is_correct,
        ]);

        return $this->success(
            (new DailyQuestionResource($question, null, $answer, []))->resolve(),
            __($answer->is_correct ? 'api.daily_question_correct' : 'api.daily_question_wrong')
        );
    }

    private function customer(Request $request): Customer|JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof Customer) {
            return $this->error(__('api.not_found'), [], 403);
        }

        return $user;
    }
}
