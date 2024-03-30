<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ChapterController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function getChapters($slug)
    {
        $comic = DB::table('comics')->where('slug', $slug)->first();
        $chapters = DB::table('comics')->join('chapters', 'comics.id', '=', 'chapters.comic_id')
            ->where('comics.slug', $slug)
            ->select('chapters.id', 'chapters.chapter', 'chapters.slug', 'chapters.created_at')
            ->get()->map(function ($chapter) {
                $chapter->number = floatval(preg_replace('/[^0-9.]/', '', $chapter->chapter));
                return $chapter;
            })
            ->sortByDesc('number')->values();
        foreach($chapters as $chapter){
            $chapter->images = DB::table('server')
            ->join('images', 'server.id', '=', 'images.server_id')
            ->where('chapter_id', $chapter->id)
            ->select('images.id', 'images.name', 'link')->get();
        }
        return response()->json([
            'comic' => $comic,
            'chapters' => $chapters
        ], 200);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Chapter $chapter)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Chapter $chapter)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Chapter $chapter)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Chapter $chapter)
    {
        //
    }
}
