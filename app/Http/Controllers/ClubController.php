<?php

namespace App\Http\Controllers;

use App\Enums\MembershipType;
use App\Http\Resources\TrainingResource;
use App\Models\Client;
use App\Models\Training;
use App\Services\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClubController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json([
                'application' => config('app.name'),
                'admin_panel' => url('/admin'),
                'api' => url('/api'),
            ]);
        }

        $monday = today()->startOfWeek(Carbon::MONDAY);
        $trainings = Training::query()
            ->withCount('enrollments')
            ->where('starts_at', '>=', $monday)
            ->where('starts_at', '<', $monday->copy()->addWeeks(2))
            ->orderBy('starts_at')
            ->get();

        $directions = Training::query()
            ->select('title')
            ->groupBy('title')
            ->orderByRaw('MIN(id)')
            ->pluck('title');

        return view('club.index', [
            'weeks' => [$monday, $monday->copy()->addWeek()],
            'days' => $trainings->groupBy(fn (Training $training) => $training->starts_at->toDateString()),
            'directions' => $directions,
            'memberships' => MembershipType::cases(),
        ]);
    }

    public function enroll(Request $request, Training $training, EnrollmentService $service): TrainingResource
    {
        $fields = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\s-]+$/'],
        ], [
            'email.*' => 'Укажите электронную почту из карточки клиента.',
            'phone.*' => 'Проверьте номер телефона.',
        ]);

        $client = Client::where('email', $fields['email'])->first();
        $phone = preg_replace('/\D/', '', $fields['phone']);
        if (! $client || $phone === '' || $phone !== preg_replace('/\D/', '', $client->phone)) {
            throw ValidationException::withMessages([
                'phone' => 'Проверьте почту и телефон. Они должны совпадать с данными в клубе.',
            ]);
        }

        $service->enroll($client, $training);

        return new TrainingResource($training->refresh()->loadCount('enrollments'));
    }
}
