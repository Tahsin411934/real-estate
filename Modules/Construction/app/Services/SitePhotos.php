<?php

namespace Modules\Construction\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SitePhotos
{
    public function find(int $id): object
    {
        $image = DB::table('construction_images as i')->join('construction_updates as u', 'u.id', '=', 'i.update_id')
            ->where('i.id', $id)->first(['i.*', 'u.project_id', 'u.published_at']);
        abort_unless($image, 404);
        return $image;
    }

    public function response(object $photo, Request $request)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($photo->path), 404);
        $response = $disk->response($photo->path, null, ['Cache-Control' => 'private, no-cache', 'X-Content-Type-Options' => 'nosniff']);
        $response->setEtag(sha1($photo->path.'|'.$disk->lastModified($photo->path).'|'.$disk->size($photo->path)));
        $response->isNotModified($request);
        return $response;
    }
}
