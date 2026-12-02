<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'category' => $this->category,
            'genre' => $this->genre,
            'synopsis' => $this->synopsis,
            'release_year' => $this->release_year,
            'cover_path' => $this->cover_path,
            'cover_url' => $this->cover_path
                ? rtrim($request->getSchemeAndHttpHost(), '/').'/storage/'.ltrim($this->cover_path, '/')
                : $this->cover_url,
            'users' => UserResource::collection($this->whenLoaded('users')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
