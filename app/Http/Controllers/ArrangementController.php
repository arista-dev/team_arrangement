<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\StandardValue;
use App\Services\ArrangementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ArrangementController extends Controller
{
    public function __construct(private ArrangementService $service)
    {
    }

    public function index()
    {
        return view('arrangement');
    }

    public function state(Request $request): JsonResponse
    {
        $response = response()->json($this->service->snapshot($request->user()));

        // Polling tanpa perubahan cukup dijawab 304 (tanpa isi, tanpa render ulang di browser).
        $response->setEtag(md5($response->getContent()));
        if ($request->isMethod('GET')) {
            $response->isNotModified($request);
        }

        return $response;
    }

    public function acquire(Request $request): JsonResponse
    {
        $this->service->acquire($request->user());

        return $this->state($request);
    }

    public function discard(Request $request): JsonResponse
    {
        $this->service->discard($request->user());

        return $this->state($request);
    }

    public function forceRelease(Request $request): JsonResponse
    {
        $previousOwner = $this->service->forceRelease($request->user());

        return response()->json($this->service->snapshot($request->user()) + [
            'released_owner' => $previousOwner,
        ]);
    }

    public function saveDraft(Request $request, Karyawan $karyawan): JsonResponse
    {
        $data = $request->validate([
            'location' => ['required', 'string', Rule::exists('site', 'nama')->where('deleted', false)],
            'status'   => ['required', Rule::in(array_keys(StandardValue::options(StandardValue::STATUS_KEHADIRAN)))],
            'reason'   => ['required', Rule::in(array_keys(StandardValue::options(StandardValue::ALASAN_MUTASI)))],
        ]);

        $requiredStatus = config('arrangement.reason_requires_status')[$data['reason']] ?? null;
        if ($requiredStatus !== null && $requiredStatus !== $data['status']) {
            throw ValidationException::withMessages([
                'reason' => 'Alasan tidak sesuai dengan status kehadiran yang dipilih.',
            ]);
        }

        $this->service->saveDraft($request->user(), $karyawan, $data);

        return $this->state($request);
    }

    public function removeDraft(Request $request, Karyawan $karyawan): JsonResponse
    {
        $this->service->removeDraft($request->user(), $karyawan);

        return $this->state($request);
    }

    public function apply(Request $request): JsonResponse
    {
        $result = $this->service->apply($request->user());

        return response()->json($this->service->snapshot($request->user()) + ['applied' => $result]);
    }
}
