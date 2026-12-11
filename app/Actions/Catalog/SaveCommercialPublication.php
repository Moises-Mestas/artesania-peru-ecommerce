<?php

namespace App\Actions\Catalog;

use App\Enums\PublicationStatus;
use App\Enums\PublicationType;
use App\Models\CommercialPublication;
use Carbon\CarbonImmutable;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use RuntimeException;
use Throwable;

class SaveCommercialPublication
{
    public const EDITOR_TIMEZONE = 'America/Lima';

    /** @param array<string, mixed> $data */
    public function handle(?CommercialPublication $publication, array $data): CommercialPublication
    {
        $upload = null;

        try {
            if (isset($data['image'])) {
                $upload = $data['image']->store('images', 'publications');

                if ($upload === false) {
                    throw new RuntimeException('No se pudo guardar la imagen de la publicación.');
                }
            }

            return DB::transaction(function () use ($publication, $data, $upload): CommercialPublication {
                $current = $publication === null
                    ? new CommercialPublication
                    : CommercialPublication::query()->lockForUpdate()->findOrFail($publication->id);
                $previousImage = $current->image_path;
                $current->image_path = $upload ?? (empty($data['remove_image']) ? $previousImage : null);

                if ($data['type'] === PublicationType::Banner->value && $data['status'] === PublicationStatus::Published->value
                    && $current->image_path === null) {
                    throw ValidationException::withMessages(['image' => 'Agrega una imagen para publicar este banner.']);
                }

                $current->fill(Arr::only($data, ['type', 'status', 'title', 'description', 'link_url', 'image_alt', 'position']));

                foreach (['starts_at', 'ends_at'] as $field) {
                    $current->{$field} = filled($data[$field] ?? null)
                        ? CarbonImmutable::parse($data[$field], self::EDITOR_TIMEZONE)->utc()
                        : null;
                }

                $current->save();

                if ($previousImage !== $current->image_path) {
                    DB::afterCommit(fn () => $this->deleteFile($previousImage));
                }

                return $current;
            });
        } catch (Throwable $exception) {
            $this->deleteFile($upload ?: null);

            throw $exception;
        }
    }

    public function remove(CommercialPublication $publication): void
    {
        DB::transaction(function () use ($publication): void {
            $current = CommercialPublication::query()->lockForUpdate()->findOrFail($publication->id);
            $current->delete();
            DB::afterCommit(fn () => $this->deleteFile($current->image_path));
        });
    }

    private function deleteFile(?string $path): void
    {
        if ($path === null) {
            return;
        }

        try {
            Storage::disk('publications')->delete($path);
        } catch (FilesystemException $exception) {
            report($exception);
        }
    }
}
