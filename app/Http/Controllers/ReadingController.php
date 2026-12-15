<?php

namespace App\Http\Controllers;

use App\Http\Requests\DecisionRequest;
use App\Http\Requests\StoreReadingRequest;
use App\Models\Connection;
use App\Models\Period;
use App\Models\Reading;
use App\Services\ReadingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ReadingController extends Controller
{
    public function __construct(private ReadingService $service) {}

    public function dashboard(Request $request)
    {
        if ($request->user()->isOperator()) {
            return redirect('/operator');
        }
        $connection = Connection::where('user_id', $request->user()->id)->first();
        $period = Period::where('opens_at', '<=', now())->where('closes_at', '>=', now())->orderByDesc('month')->first();
        $latestPeriod = $period ?? Period::orderByDesc('month')->first();

        return Inertia::render('meter/dashboard', [
            'connection' => $connection ? [
                'number' => '••••'.substr($connection->customer_number, -4), 'address' => $connection->address,
                'area' => $connection->area, 'digits' => $connection->digits,
            ] : null,
            'period' => $latestPeriod,
            'isOpen' => $period !== null,
            'baseline' => $connection && $latestPeriod ? $this->service->baseline($connection, $latestPeriod) : null,
            'activeReading' => $connection && $latestPeriod ? $connection->readings()->where('period_id', $latestPeriod->id)->whereIn('status', ['submitted', 'approved'])->first() : null,
            'recent' => $connection ? $connection->readings()->with('period')->orderByDesc('id')->limit(6)->get()->map(fn ($r) => $this->summary($r)) : [],
            'demo' => config('swacam.demo'),
        ]);
    }

    public function create(Request $request)
    {
        $connection = Connection::where('user_id', $request->user()->id)->firstOrFail();
        $period = Period::where('opens_at', '<=', now())->where('closes_at', '>=', now())->orderByDesc('month')->first();
        abort_unless($period, 422, 'Tidak ada periode pencatatan terbuka.');
        abort_if($connection->readings()->where('period_id', $period->id)->whereIn('status', ['submitted', 'approved'])->exists(), 409, 'Laporan sudah dikirim.');

        return Inertia::render('meter/create', [
            'period' => $period, 'baseline' => $this->service->baseline($connection, $period),
            'digits' => $connection->digits, 'demo' => config('swacam.demo'),
        ]);
    }

    public function preview(Request $request)
    {
        $data = $request->validate(['period_id' => 'required|integer|exists:periods,id', 'stand' => ['required', 'regex:/^[0-9]{1,9}$/D']]);
        $connection = Connection::where('user_id', $request->user()->id)->firstOrFail();

        return response()->json($this->service->preview($connection, Period::findOrFail($data['period_id']), (int) $data['stand']));
    }

    public function store(StoreReadingRequest $request)
    {
        $data = $request->validated();
        $data['stand'] = (int) $data['stand'];
        $data['baseline_id'] = isset($data['baseline_id']) ? (int) $data['baseline_id'] : null;
        $reading = $this->service->submit($request->user(), $data);

        return to_route('readings.show', $reading);
    }

    public function index(Request $request)
    {
        return Inertia::render('meter/history', [
            'readings' => Reading::visibleTo($request->user())->with('period')->latest('id')->paginate(12)->through(fn ($r) => $this->summary($r)),
            'demo' => config('swacam.demo'),
        ]);
    }

    public function show(Request $request, Reading $reading)
    {
        Gate::authorize('view', $reading);
        $reading->load(['period', 'photo']);

        return Inertia::render('meter/show', [
            'reading' => [...$reading->toArray(), 'photo_url' => $reading->meter_photo_id ? route('photos.show', $reading->meter_photo_id) : null],
            'demo' => config('swacam.demo'),
        ]);
    }

    public function decision(DecisionRequest $request, Reading $reading)
    {
        $data = $request->validated();
        $data['version'] = (int) $data['version'];
        if (isset($data['stand'])) {
            $data['stand'] = (int) $data['stand'];
        }

        return response()->json($this->service->decide($request->user(), $reading, $data));
    }

    private function summary(Reading $reading): array
    {
        return $reading->only(['id', 'status', 'consumption', 'estimate', 'created_at', 'flags']) + ['month' => $reading->period->month];
    }
}
