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
        return $this->hasMany(User::class);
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

    /** Rules for the role of a publisher, chosen or new. */
    public static function rules(): array
    {
        return [
            'role' => ['required', Rule::in([...self::pluck('id'), self::NEW])],
            'new_role' => ['exclude_unless:role,'.self::NEW, 'required', 'string', 'max:255'],
        ];
    }

    /** The id of the role that a validated publisher form asks for. */
    public static function idFrom(array $data): int
    {
        if ($data['role'] !== self::NEW) {
            return (int) $data['role'];
        }

        return (self::named($data['new_role']) ?? self::create(['name' => $data['new_role']]))->id;
    }
}
