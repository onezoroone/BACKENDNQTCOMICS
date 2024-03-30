<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Comic;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function getComics()
    {
        $checkTraffic = DB::table('traffics')->where('page', 'home')->whereDate('created_at', now())->first();
        // Traffics
        $this->checkTraffic('home');

        $comicsMostView = Comic::orderBy('views', 'desc')->limit(10)->get();
        $comicsMostView = $this->getCategoriesByComic($comicsMostView);

        $genres = DB::table('genres')->limit(10)->orderbyDesc('created_at')->get();

        $comicsMostVote = Comic::orderBy('votes', 'desc')->limit(10)->get();

        $comics = Comic::orderBy('updated_at', 'desc')->limit(28)->get();
        $comics = $this->getCategoriesByComic($comics);

        $dailyComics = DB::table('daily_ranking')->join('comics', 'daily_ranking.comic_id', '=', 'comics.id')->orderBy('total_views', 'desc')->limit(10)->get();
        if($dailyComics->count() < 10){
            $dailyComics = $comicsMostView;
        }
        $dailyComics = $this->getCategoriesByComic($dailyComics);

        $weeklyComics = DB::table('weekly_ranking')->join('comics', 'weekly_ranking.comic_id', '=', 'comics.id')->orderBy('total_views', 'desc')->limit(10)->get();
        if($weeklyComics->count() < 10){
            $weeklyComics = $comicsMostView;
        }
        $weeklyComics = $this->getCategoriesByComic($weeklyComics);

        $monthlyComics = DB::table('monthly_ranking')->join('comics', 'monthly_ranking.comic_id', '=', 'comics.id')->orderBy('total_views', 'desc')->limit(10)->get();
        if($monthlyComics->count() < 10){
            $monthlyComics = $comicsMostView;
        }
        $monthlyComics = $this->getCategoriesByComic($monthlyComics);

        $comicsMostRating = Comic::orderBy('rating', 'desc')->limit(10)->get();
        $comicsMostRating = $this->getCategoriesByComic($comicsMostRating);

        $comicsOnGoing = Comic::where('status', 'ongoing')->orderBy('views', 'desc')->limit(10)->get();
        $comicsOnGoing = $this->getCategoriesByComic($comicsOnGoing);

        return response()->json([
            'comicsMostView' => $comicsMostView,
            'comicsMostVote' => $comicsMostVote,
            'comicsMostRating' => $comicsMostRating,
            'dailyComics' => $dailyComics,
            'weeklyComics' => $weeklyComics,
            'monthlyComics' => $monthlyComics,
            'comics' => $comics,
            'comicsOnGoing' => $comicsOnGoing,
            'genres' => $genres,
        ], 200);
    }

    public function getComic($slug){
        $comic = DB::table('comics')->where('slug',$slug)->first();
        if(!$comic) {
            return response()->json([
                'status' => 'error',
                'message' => 'Truyện không tồn tại',
            ], 200);
        }
        // Traffics
        $this->checkTraffic('detail');
        $follow = false;
        $history = [];
        if(Auth::check()){
            $checkFollow = DB::table('follows')->where('comic_id', $comic->id)->where('user_id', Auth::user()->id)->first();
            if($checkFollow){
                $follow = true;
            }
            $checkHistory = DB::table('histories')->where('comic_id', $comic->id)->where('user_id', Auth::user()->id)->first();
            if($checkHistory){
                $history = DB::table('chapters')->where('id', $checkHistory->chapter_id)->select('slug')->first();
            }
        }
        $countFollow = DB::table('follows')->where('comic_id', $comic->id)->count();
        $comic->follows = $countFollow;
        $genres = DB::table('comic_genres')->join('genres', 'comic_genres.genre_id', '=', 'genres.id')->where('comic_genres.comic_id', $comic->id)->select('genres.name', 'genres.slug')->get();
        $chapters = DB::table('chapters')
        ->where('comic_id', $comic->id)
        ->select('chapter', 'slug', 'id')
        ->get()
        ->map(function ($chapter) {
            $chapter->number = floatval(preg_replace('/[^0-9.]/', '', $chapter->chapter));
            return $chapter;
        })->sortByDesc('number')->values();
        $related = Comic::where('id', '!=', $comic->id)->inRandomOrder()->limit(5)->get();
        foreach($related as $item) {
            $item->genres = DB::table('comic_genres')->join('genres', 'comic_genres.genre_id', '=', 'genres.id')
            ->where('comic_genres.comic_id', $comic->id)->select('genres.name', 'genres.slug')->get();
        }
        return response()->json(['comic' => $comic, 'chapters' => $chapters, 'genres' => $genres, 'related' => $related, 'follow' => $follow, 'history' => $history], 200);
    }

    public function getImages($slug, $chapter){
        $comic = Comic::where('slug', $slug)->first();
        if(!$comic) {
            return response()->json([
                'status' => 'error',
                'message' => 'Truyện không tồn tại',
            ], 200);
        }
        $chapter = DB::table('chapters')->where('comic_id', $comic->id)->where('slug', $chapter)->first();
        if(!$chapter) {
            return response()->json([
                'status' => 'error',
                'message' => 'Chương không tồn tại',
            ], 200);
        }
        // Traffics
        $this->checkTraffic('read');
        // Up view
        $this->UpView($comic);
        if(Auth::check()){
            $checkHistory = DB::table('histories')->where('comic_id', $comic->id)->where('user_id', Auth::user()->id)->first();
            if($checkHistory){
                DB::table('histories')->where('comic_id', $comic->id)->where('user_id', Auth::user()->id)->update([
                    'chapter_id' => $chapter->id,
                    'updated_at' => now()
                ]);
            }else{
                DB::table('histories')->insert([
                    'comic_id' => $comic->id,
                    'user_id' => Auth::user()->id,
                    'chapter_id' => $chapter->id,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        }
        $chapters = DB::table('chapters')
        ->where('comic_id', $comic->id)
        ->select('chapter', 'slug', 'id')
        ->get()
        ->map(function ($chapter) {
            $chapter->number = floatval(preg_replace('/[^0-9.]/', '', $chapter->chapter));
            return $chapter;
        })
        ->sortByDesc('number')->values();
        $server = DB::table('server')->where('chapter_id', $chapter->id)->first();
        $images = DB::table('images')->where('server_id', $server->id)->select('name', 'link')->get();
        return response()->json(['images' => $images, 'comic_name' => $comic->title, 'chapter_name' => $chapter->chapter, 'chapters' => $chapters, 'thumbnail' => $comic->thumbnail], 200);
    }

    public function search(Request $request){
        $keyword = $request->input('keyword');
        $comics = Comic::where('title', 'like', '%'.$keyword.'%')->get();
        return response()->json($comics, 200);
    }

    public function checkTraffic($page){
        $checkTraffic = DB::table('traffics')->where('page', $page)->whereDate('created_at', now())->first();
        if($checkTraffic){
            DB::table('traffics')->where('page', $page)->whereDate('created_at', now())->update([
                'total' => DB::raw('total + 1'),
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }else{
            DB::table('traffics')->insert([
                'page' => $page,
                'total' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }
    }

    public function UpView($comic){
        $checkDaily = DB::table('daily_ranking')->where('comic_id', $comic->id)->whereDate('created_at', now())->first();
        if($checkDaily){
            DB::table('daily_ranking')->where('comic_id', $comic->id)->whereDate('created_at', now())->update([
                'total_views' => DB::raw('total_views + 1'),
                'updated_at' => now()
            ]);
        }else{
            DB::table('daily_ranking')->insert([
                'comic_id' => $comic->id,
                'total_views' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        $firstDayOfWeek = Carbon::now()->startOfWeek();
        $endDayOfWeek = Carbon::now()->endOfWeek();
        $checkWeekly = DB::table('weekly_ranking')->where('comic_id', $comic->id)->whereDate('created_at', '>', $firstDayOfWeek)->whereDate('created_at', '<=', $endDayOfWeek)->first();
        if($checkWeekly){
            DB::table('weekly_ranking')->where('comic_id', $comic->id)->whereDate('created_at', '>', $firstDayOfWeek)->whereDate('created_at', '<=', $endDayOfWeek)->update([
                'total_views' => DB::raw('total_views + 1'),
                'updated_at' => now()
            ]);
        }else{
            DB::table('weekly_ranking')->insert([
                'comic_id' => $comic->id,
                'total_views' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        $firstDayOfMonth = Carbon::now()->startOfMonth();
        $endDayOfMonth = Carbon::now()->endOfMonth();
        $checkMonthly = DB::table('monthly_ranking')->where('comic_id', $comic->id)->whereDate('created_at', '>', $firstDayOfMonth)->whereDate('created_at', '<=', $endDayOfMonth)->first();
        if($checkMonthly){
            DB::table('monthly_ranking')->where('comic_id', $comic->id)->whereDate('created_at', '>', $firstDayOfMonth)->whereDate('created_at', '<=', $endDayOfMonth)->update([
                'total_views' => DB::raw('total_views + 1'),
                'updated_at' => now()
            ]);
        }else{
            DB::table('monthly_ranking')->insert([
                'comic_id' => $comic->id,
                'total_views' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
        }

        DB::table('comics')->where('id', $comic->id)->update(['views' => $comic->views + 1]);
    }

    public function getCategoriesByComic($comics){
        foreach($comics as $comic) {
            $comic->genres = DB::table('comic_genres')->join('genres', 'comic_genres.genre_id', '=', 'genres.id')
            ->where('comic_genres.comic_id', $comic->id)->select('genres.name', 'genres.slug')->get();
        }
        return $comics;
    }

    public function getFilter(){
        $comics = DB::table('comics')->orderByDesc('created_at')->get();
        $comics = $this->getCategoriesByComic($comics);

        $genres = DB::table('genres')->get();

        return response()->json([
            'comics' => $comics,
            'genres' => $genres
        ], 200);
    }

    public function followComic(Request $request){
        $comic_id = $request->input('comic_id');
        $checkFollow = DB::table('follows')->where('comic_id', $comic_id)->where('user_id', Auth::user()->id)->first();
        if($checkFollow){
            DB::table('follows')->where('comic_id', $comic_id)->where('user_id', Auth::user()->id)->delete();
            return response()->json([
                'status' => 'success',
                'message' => 'Bỏ theo dõi thành công'
            ], 200);
        }else{
            DB::table('follows')->insert([
                'comic_id' => $comic_id,
                'user_id' => Auth::user()->id,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            return response()->json([
                'status' => 'success',
                'message' => 'Theo dõi thành công'
            ], 200);
        }
    }
}
