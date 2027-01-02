<?php

namespace App\Filament\Support;

use Closure;
use Illuminate\Validation\ValidationException;

/** Module actions name the field that is wrong ("name"); a form shows it only under its own path ("data.name"). */
final class FormErrors
{
    /**
     * @template T
     *
     * @param  Closure(): T  $save
     * @return T
     */
    public static function under(string $path, Closure $save): mixed
    {
        try {
            return $save();
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(collect($exception->errors())
                ->mapWithKeys(fn (array $messages, string $field) => ["$path.$field" => $messages])->all());
        }
    }
}
