<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSatisfactionSurveyRequest;
use App\Models\Ticket;
use App\Services\Satisfaction\SatisfactionSurveyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class TicketSatisfactionController extends Controller
{
    public function __construct(
        protected SatisfactionSurveyService $surveyService
    ) {}

    public function store(StoreSatisfactionSurveyRequest $request, Ticket $ticket): RedirectResponse|JsonResponse
    {
        $survey = $this->surveyService->submitSurvey(
            $ticket,
            $request->user(),
            $request->validated()
        );

        $message = 'Terima kasih atas penilaian Anda! Jawaban dan hasil penanganan aduan kini terbuka.';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'survey' => $survey,
            ]);
        }

        if ($request->input('redirect_to') === 'dashboard') {
            return redirect()->route('dashboard')->with('success', $message);
        }

        return redirect()->route('tickets.show', $ticket)->with('success', $message);
    }
}
