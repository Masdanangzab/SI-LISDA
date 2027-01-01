<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Materi edukasi: dikelola kabupaten, dibaca siapa saja setelah diterbitkan. */
class EducationController extends Controller
{
    public static function published()
    {
        return DB::table('silisda_articles')->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function index()
    {
        return view('publik.education', ['items' => self::published()->orderByDesc('published_at')->paginate(12)]);
    }

    public function read(string $slug)
    {
        return view('publik.article', ['a' => self::published()->where('slug', $slug)->first() ?? abort(404), 'more' => self::published()->where('slug', '<>', $slug)->orderByDesc('published_at')->limit(3)->get()]);
    }

    public function manage()
    {
        return view('trantib.articles', ['items' => DB::table('silisda_articles')->orderByDesc('id')->paginate(30)]);
    }

    public function form(?int $id = null)
    {
        return view('trantib.article-form', ['a' => $id ? DB::table('silisda_articles')->find($id) ?? abort(404) : null]);
    }

    public function save(Request $r, ?int $id = null)
    {
        $v = $r->validate(['title' => 'required|string|min:5|max:150', 'category' => ['required', Rule::in(array_keys(config('trantib.topics')))], 'summary' => 'required|string|min:10|max:250', 'body' => 'required|string|min:30|max:20000', 'publish' => 'required|boolean']);
        $old = $id ? DB::table('silisda_articles')->find($id) ?? abort(404) : null;
        $row = ['title' => $v['title'], 'category' => $v['category'], 'summary' => $v['summary'], 'body' => $v['body'], 'published_at' => $v['publish'] ? ($old->published_at ?? now()) : null, 'updated_by' => auth()->id(), 'updated_at' => now()];
        if ($old) {
            DB::table('silisda_articles')->where('id', $id)->update($row);
        } else {
            $slug = Str::limit(Str::slug($v['title']), 100, '') ?: 'materi';
            $slug .= DB::table('silisda_articles')->where('slug', $slug)->exists() ? '-'.Str::lower(Str::random(6)) : '';
            $id = DB::table('silisda_articles')->insertGetId($row + ['slug' => $slug, 'created_at' => now()]);
        }
        Audit::log($v['publish'] ? 'published' : 'saved', 'article', $id);

        return redirect()->route('articles')->with('ok', $v['publish'] ? 'Materi diterbitkan.' : 'Draf tersimpan dan belum terlihat masyarakat.');
    }
}
