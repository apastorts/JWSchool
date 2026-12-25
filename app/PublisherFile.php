<?php

namespace App;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Reads the publishers of a CSV file, as Excel, Numbers or Google Sheets save it.
 */
class PublisherFile
{
    const LIMIT = 500;

    const COLUMNS = [
        'name' => ['name', 'full name', 'nombre', 'nombre completo'],
        'email' => ['email', 'e-mail', 'mail', 'correo', 'correo electronico'],
        'role' => ['role', 'roles', 'privilegio', 'privilegios', 'rol'],
        'sex' => ['sex', 'gender', 'sexo', 'genero'],
    ];

    // "M" is left out on purpose: it is "male" in English and "mujer" in Spanish.
    const SEXES = [
        'male' => ['male', 'man', 'hombre', 'varon', 'masculino', 'h'],
        'female' => ['female', 'woman', 'mujer', 'femenino', 'f'],
    ];

    /**
     * The new publishers, and how many of the file were already in the app.
     * Nothing is returned when a row is wrong: the exception names every one of them.
     *
     * @return array{people: array, skipped: int}
     */
    public static function read(string $contents): array
    {
        $rows = self::rows(self::text($contents));
        $columns = self::columns($rows->shift() ?? []);
        $rows = $rows->reject(fn ($row) => trim(implode('', $row)) === '');

        if ($rows->isEmpty()) {
            self::fail(__('ui.import.empty'));
        }
        if ($rows->count() > self::LIMIT) {
            self::fail(__('ui.import.too_many', ['count' => self::LIMIT]));
        }

        $roles = Role::all()->mapWithKeys(fn ($role) => [Role::plain($role->name) => $role->id]);
        $known = User::pluck('email')->mapWithKeys(fn ($email) => [Str::lower($email) => true]);
        $people = $seen = $errors = [];
        $skipped = 0;

        foreach ($rows as $index => $row) {
            $person = array_map(fn ($column) => trim($row[$column] ?? ''), $columns);
            $email = Str::lower($person['email']);

            if ($known->has($email)) {
                $skipped++;
                continue;
            }

            $wrong = Validator::make($person, [
                'name' => ['required', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'role' => ['required'],
                'sex' => ['required'],
            ])->errors()->all();

            if ($email !== '' && isset($seen[$email])) {
                $wrong[] = __('ui.import.repeated', ['email' => $person['email']]);
            }
            $seen[$email] = true;

            // One role, or several separated by commas. A name may have a comma of its own.
            $names = $roles->has(Role::plain($person['role'])) ? [$person['role']] : preg_split('~[,;/]~', $person['role']);
            $ids = [];
            foreach (array_filter(array_map('trim', $names), 'strlen') as $name) {
                if ($role = $roles->get(Role::plain($name))) {
                    $ids[$role] = $role;
                } else {
                    $wrong[] = __('ui.import.role', ['role' => $name]);
                }
            }

            $sex = self::match(self::SEXES, $person['sex']);
            if (! $sex && $person['sex'] !== '') {
                $wrong[] = __('ui.import.sex', ['sex' => $person['sex']]);
            }

            if ($wrong) {
                // Numbered as in the spreadsheet, where the titles are row 1.
                $errors[] = __('ui.import.row', ['row' => $index + 2]).' '.implode(' ', $wrong);
            }
            $people[] = ['name' => $person['name'], 'email' => $person['email'], 'roles' => array_values($ids), 'sex' => $sex];
        }

        if ($errors) {
            throw ValidationException::withMessages(['rows' => $errors]);
        }

        return ['people' => $people, 'skipped' => $skipped];
    }

    /** Excel does not always save as UTF-8, which would break names with accents. */
    private static function text(string $contents): string
    {
        if (str_starts_with($contents, "\xFF\xFE")) {
            $contents = mb_convert_encoding(substr($contents, 2), 'UTF-8', 'UTF-16LE');
        }
        if (str_contains($contents, "\0")) {
            self::fail(__('ui.import.not_csv'));
        }
        if (! mb_check_encoding($contents, 'UTF-8')) {
            $contents = mb_convert_encoding($contents, 'UTF-8', 'Windows-1252');
        }

        return str_replace(["\r\n", "\r"], "\n", preg_replace('/^\x{FEFF}/u', '', $contents));
    }

    /** Excel in Spanish separates with semicolons, in English with commas. */
    private static function rows(string $text): Collection
    {
        $titles = strtok($text, "\n") ?: '';
        $separator = collect([',', ';', "\t"])->sortByDesc(fn ($mark) => substr_count($titles, $mark))->first();

        $file = fopen('php://temp', 'r+');
        fwrite($file, $text);
        rewind($file);
        $rows = collect();
        while (($row = fgetcsv($file, null, $separator, '"', '')) !== false) {
            $rows->push(array_map('strval', $row));
        }
        fclose($file);

        return $rows;
    }

    private static function columns(array $titles): array
    {
        $found = [];
        foreach ($titles as $position => $title) {
            if ($column = self::match(self::COLUMNS, $title)) {
                $found[$column] ??= $position;
            }
        }

        if ($missing = array_diff(array_keys(self::COLUMNS), array_keys($found))) {
            $names = implode(', ', array_map(fn ($column) => __('ui.form.'.$column), $missing));
            self::fail(__('ui.import.columns', ['columns' => $names]));
        }

        return $found;
    }

    private static function match(array $options, string $value): ?string
    {
        foreach ($options as $key => $words) {
            if (in_array(Role::plain($value), $words, true)) {
                return $key;
            }
        }

        return null;
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
