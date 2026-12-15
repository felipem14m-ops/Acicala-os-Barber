<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Guarda imágenes subidas en el disco "public" con nombre aleatorio
 * (nunca se usa el nombre original del archivo, así no se filtra información
 * ni se pueden adivinar o sobrescribir rutas).
 */
class AlmacenImagenes
{
    /** Reglas comunes para fotos: solo jpg/png/webp (nada de SVG), máx. 4 MB. */
    public static function rules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:4096',
            'dimensions:min_width=200,min_height=200,max_width=8000,max_height=8000',
        ];
    }

    public function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, 'public');
    }

    /** Reemplaza una imagen y borra la anterior. */
    public function replace(?string $oldPath, UploadedFile $file, string $directory): string
    {
        $path = $this->store($file, $directory);
        $this->delete($oldPath);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        return $path ? url(Storage::disk('public')->url($path)) : null;
    }
}
