<?php

namespace App\Http\Controllers;

use App\Models\ClauseLog;
use App\Models\DulyStamp;
use App\Models\Faircopy;
use App\Models\FinalDraft;
use App\Models\InfoRequest;
use App\Models\LegalRequest;
use App\Models\RequestAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class LegalFileController extends Controller
{
    public function show(Request $request, string $encoded)
    {
        $user = $request->user();
        abort_if(!$user, Response::HTTP_FORBIDDEN);

        $normalized = strtr($encoded, '-_', '+/');
        $normalized .= str_repeat('=', (4 - strlen($normalized) % 4) % 4);
        $path = base64_decode($normalized, true);
        abort_if(!$path || str_contains($path, '..'), Response::HTTP_FORBIDDEN);
        abort_if(!Storage::disk('public')->exists($path), Response::HTTP_NOT_FOUND);

        $matter = $this->matterForPath($path);
        abort_if(!$matter, Response::HTTP_FORBIDDEN);

        if ($user->role !== 'admin') {
            abort_if($matter->client_id !== $user->id, Response::HTTP_FORBIDDEN);
        }

        return response()->file(Storage::disk('public')->path($path));
    }

    private function matterForPath(string $path): ?LegalRequest
    {
        $attachment = RequestAttachment::where('path', $path)->first();
        if ($attachment) return $attachment->legalRequest;

        $draft = FinalDraft::where('path', $path)->first();
        if ($draft) return $draft->legalRequest;

        $faircopy = Faircopy::where('path', $path)->first();
        if ($faircopy) return $faircopy->legalRequest;

        $duly = DulyStamp::where('path', $path)->first();
        if ($duly) return $duly->legalRequest;

        $clause = ClauseLog::where('attachment_path', $path)->first();
        if ($clause) return $clause->legalRequest;

        $info = InfoRequest::where('attachment_path', $path)->orWhere('client_attachment_path', $path)->first();
        if ($info) return $info->legalRequest;

        return LegalRequest::where('relevant_attachment_path', $path)->first();
    }
}
