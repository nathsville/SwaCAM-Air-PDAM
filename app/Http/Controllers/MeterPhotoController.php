<?php

namespace App\Http\Controllers;

use App\Ai\Agents\MeterReader;
use App\Models\Connection;
use App\Models\MeterPhoto;
use App\Models\Reading;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Laravel\Ai\Files\Image;
use Throwable;

class MeterPhotoController extends Controller
{
    public function store(Request $request)
    {
        abort_unless($request->user()->active && ! $request->user()->isOperator(), 403);
        abort_unless(Connection::where('user_id', $request->user()->id)->exists(), 403);
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=4096,max_height=4096'],
            'consent' => ['required', 'accepted'],
        ]);
        $bytes = file_get_contents($request->file('photo')->getRealPath());
        $image = @imagecreatefromstring($bytes);
        abort_unless($image !== false, 422, 'Foto tidak dapat dibaca.');
        // Re-encoding strips EXIF/location and avoids serving the original upload.
        ob_start();
        imagejpeg($image, null, 88);
        $clean = ob_get_clean();
        $path = 'meters/'.$request->user()->id.'/'.str()->uuid().'.jpg';
        abort_unless(Storage::disk('local')->put($path, $clean), 503, 'Foto belum tersimpan. Coba lagi.');
        try {
            $photo = MeterPhoto::create(['user_id' => $request->user()->id, 'path' => $path]);
        } catch (Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        return response()->json(['id' => $photo->id, 'url' => route('photos.show', $photo)], 201);
    }

    public function extract(Request $request, MeterPhoto $photo)
    {
        abort_unless($request->user()->active && $photo->user_id === $request->user()->id, 403);
        abort_if(Reading::where('meter_photo_id', $photo->id)->exists(), 409, 'Foto sudah menjadi bukti laporan.');
        if ($photo->extraction_status !== 'pending') {
            return response()->json($photo->only(['id', 'extraction_status', 'ai_stand', 'simulated']));
        }
        $result = ['status' => 'unreadable', 'digits' => ''];
        $simulated = config('swacam.demo') && config('swacam.ai_mode') === 'fixture';
        try {
            if ($simulated) {
                $result = ['status' => 'readable', 'digits' => '001275'];
            } elseif (config('ai.providers.gemini.key')) {
                $response = (new MeterReader)->prompt(
                    'Read the integer m3 register in this meter photograph.',
                    attachments: [Image::fromPath(Storage::disk('local')->path($photo->path))],
                    provider: 'gemini', model: config('swacam.ai_model'), timeout: 25,
                );
                $result = ['status' => $response['status'], 'digits' => $response['digits']];
            }
            $digits = Connection::where('user_id', $request->user()->id)->value('digits');
            $valid = Validator::make($result, ['status' => 'required|in:readable,unreadable', 'digits' => ['present', 'string', 'max:9']])->passes();
            $readable = $valid && $result['status'] === 'readable' && preg_match('/^[0-9]{1,'.$digits.'}$/D', $result['digits']);
        } catch (Throwable $e) {
            // Provider errors can contain sensitive payloads; log the class only.
            Log::warning('Meter extraction unavailable', ['exception' => $e::class]);
            $readable = false;
        }
        $photo = DB::transaction(function () use ($photo, $readable, $result, $simulated) {
            $locked = MeterPhoto::lockForUpdate()->findOrFail($photo->id);
            // A concurrent extraction must not overwrite already-confirmed evidence.
            if ($locked->extraction_status === 'pending') {
                $locked->update([
                    'extraction_status' => $readable ? 'readable' : 'unreadable',
                    'ai_stand' => $readable ? (int) $result['digits'] : null,
                    'simulated' => $simulated,
                ]);
            }

            return $locked;
        });

        return response()->json($photo->only(['id', 'extraction_status', 'ai_stand', 'simulated']));
    }

    public function show(Request $request, MeterPhoto $photo)
    {
        abort_unless($request->user()->active && ($request->user()->isOperator() || $photo->user_id === $request->user()->id), 403);
        abort_unless(Storage::disk('local')->exists($photo->path), 404, 'Foto sudah tidak tersedia sesuai kebijakan retensi.');

        return response()->file(Storage::disk('local')->path($photo->path), [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ])->setPrivate();
    }
}
