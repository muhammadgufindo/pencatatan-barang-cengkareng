<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

class PhotoController extends Controller
{
    public function __invoke(string $path)
    {
        abort_unless(str_starts_with($path, 'photos/') && ! str_contains($path, '..'), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=604800, immutable',
        ]);
    }
}
