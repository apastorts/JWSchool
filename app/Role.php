<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class Role extends Model
{
    use HasFactory;

    /** What the publisher form sends to add a role instead of choosing one. */
    const NEW = 'new';

    protected $table = 'roles';

    protected $fillable = ['name'];

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    /** "Precursór  Regular" and "precursor regular" are the same role. */
    public static function plain(string $name): string
    {
        return Str::lower(Str::squish(Str::ascii($name)));
    }

    public static function named(string $name): ?self
    {
        return self::orderBy('id')->get()->first(fn ($role) => self::plain($role->name) === self::plain($name));
    }

    /** Rules for the roles of a publisher, chosen or new. */
    public static function rules(): array
    {
        return [
            'roles' => ['required', 'array'],
            'roles.*' => [Rule::in([...self::pluck('id'), self::NEW])],
            'new_role' => [Rule::excludeIf(! in_array(self::NEW, (array) request('roles'), true)), 'required', 'string', 'max:255'],
        ];
    }

    /** The ids of the roles that a validated publisher form asks for. */
    public static function idsFrom(array $data): array
    {
        $ids = array_map('intval', array_diff($data['roles'], [self::NEW]));

        if (in_array(self::NEW, $data['roles'], true)) {
            $ids[] = (self::named($data['new_role']) ?? self::create(['name' => $data['new_role']]))->id;
        }

        return array_values(array_unique($ids));
    }
}
