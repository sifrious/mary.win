<?php

declare(strict_types=1);

namespace App\Http\Controllers\Games;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use LicensePlates\Art\Backgrounds;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Downloadable, original plate backgrounds for the License Plate Game.
 */
class LicensePlateBackgroundController extends Controller
{
    public function index(): View
    {
        return view('games.license-plate-backgrounds', [
            'plates' => Backgrounds::catalog(),
        ]);
    }

    public function show(string $code): BinaryFileResponse
    {
        $resolved = Backgrounds::resolve($code);
        abort_if($resolved === null, 404);

        return response()->file($resolved['path'], [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=86400',
            'Content-Disposition' => 'inline; filename="'.$resolved['filename'].'"',
        ]);
    }

    public function zip(): BinaryFileResponse
    {
        $tmp = tempnam(sys_get_temp_dir(), 'state-plates-');
        if ($tmp === false) {
            abort(500, 'could not create a temporary file.');
        }

        $zipPath = $tmp.'.zip';
        @unlink($tmp);

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            abort(500, 'could not create the zip archive.');
        }

        foreach (Backgrounds::catalog() as $code => $entry) {
            $resolved = Backgrounds::resolve($code);
            if ($resolved === null) {
                continue;
            }
            $zip->addFile($resolved['path'], $resolved['filename']);
        }

        $generic = Backgrounds::resolve('generic');
        if ($generic !== null) {
            $zip->addFile($generic['path'], $generic['filename']);
        }

        $zip->close();

        return response()->download($zipPath, 'state-plates.zip', [
            'Content-Type' => 'application/zip',
        ])->deleteFileAfterSend(true);
    }
}
