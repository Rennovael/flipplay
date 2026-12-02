<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Requests\UploadMediaCoverRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        $query = Media::query()->with('users')->orderBy('title');

        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->string('search')->toString().'%');
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category')->toString());
        }

        return MediaResource::collection($query->get());
    }

    public function store(StoreMediaRequest $request)
    {
        $attributes = $request->validated();
        $coverImage = $attributes['cover_image'] ?? null;
        unset($attributes['cover_image']);

        $coverPath = $coverImage?->storePublicly('media/covers', 'public');

        if ($coverImage && ! is_string($coverPath)) {
            return response()->json(['message' => 'Cover gagal disimpan.'], 500);
        }

        $media = Media::create([
            ...$attributes,
            'cover_url' => $coverPath ? null : ($attributes['cover_url'] ?? null),
            'cover_path' => $coverPath,
        ]);

        return (new MediaResource($media->load('users')))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Media $media)
    {
        return new MediaResource($media->load('users'));
    }

    public function update(UpdateMediaRequest $request, Media $media)
    {
        $attributes = $request->validated();
        $coverImage = $attributes['cover_image'] ?? null;
        unset($attributes['cover_image']);

        $oldCoverPath = null;

        if ($coverImage) {
            $newCoverPath = $coverImage->storePublicly('media/covers', 'public');

            if (! is_string($newCoverPath)) {
                return response()->json(['message' => 'Cover gagal disimpan.'], 500);
            }

            $oldCoverPath = $media->cover_path;
            $attributes['cover_path'] = $newCoverPath;
            $attributes['cover_url'] = null;
        } elseif (array_key_exists('cover_url', $attributes) && $media->cover_path) {
            $oldCoverPath = $media->cover_path;
            $attributes['cover_path'] = null;
        }

        $media->update($attributes);

        if ($oldCoverPath) {
            Storage::disk('public')->delete($oldCoverPath);
        }

        return new MediaResource($media->load('users'));
    }

    public function uploadCover(UploadMediaCoverRequest $request, Media $media)
    {
        $newCoverPath = $request->file('cover_image')->storePublicly('media/covers', 'public');

        if (! is_string($newCoverPath)) {
            return response()->json(['message' => 'Cover gagal disimpan.'], 500);
        }

        $oldCoverPath = $media->cover_path;
        $media->forceFill([
            'cover_path' => $newCoverPath,
            'cover_url' => null,
        ])->save();

        if ($oldCoverPath) {
            Storage::disk('public')->delete($oldCoverPath);
        }

        return (new MediaResource($media->load('users')))
            ->additional(['message' => 'Cover berhasil diunggah.']);
    }

    public function destroy(Media $media): Response
    {
        $coverPath = $media->cover_path;
        $media->delete();

        if ($coverPath) {
            Storage::disk('public')->delete($coverPath);
        }

        return response()->noContent();
    }
}
