<?php

namespace App\Http\Controllers;

use App\PublisherFile;
use App\Role;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class ImportPublishersController extends Controller
{
    public function show()
    {
        return view('auth.import', ['roles' => Role::orderBy('id')->pluck('name')->unique()]);
    }

    /** An empty file with the right titles, separated as Excel expects in each language. */
    public function template()
    {
        $titles = array_map(fn ($column) => __('ui.form.'.$column), array_keys(PublisherFile::COLUMNS));
        $separator = app()->getLocale() === 'es' ? ';' : ',';

        return response("\u{FEFF}".implode($separator, $titles)."\r\n", 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.__('ui.import.filename').'"',
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'max:1024']], [
            'file.required' => __('ui.import.choose'),
            'file.max' => __('ui.import.too_big'),
            'file.*' => __('ui.import.not_csv'),
        ]);

        ['people' => $people, 'skipped' => $skipped] = PublisherFile::read($request->file('file')->get());

        DB::transaction(function () use ($people, $request) {
            foreach ($people as $person) {
                User::forceCreate(Arr::except($person, 'roles') + ['congregation_id' => $request->user()->congregation_id])
                    ->roles()->attach($person['roles']);
            }
        });

        $status = trans_choice('ui.import.added', count($people));
        if ($skipped) {
            $status .= ' '.trans_choice('ui.import.skipped', $skipped);
        }

        return redirect('/profile')->with('status', $status);
    }
}
