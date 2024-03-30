<?php

namespace App\Http\Controllers;

use App\Models\Comic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use ImageKit\ImageKit;
use DOMDocument;
use DOMXPath;

class ComicController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function getAllComics()
    {
        $comics = DB::table('comics')->orderByDesc('created_at')->get();
        foreach($comics as $comic) {
            $comic->genres = DB::table('comic_genres')->join('genres', 'comic_genres.genre_id', '=', 'genres.id')
            ->where('comic_genres.comic_id', $comic->id)->select('genres.name', 'genres.slug')->get();
        }
        // foreach ($movies as $movie) {
        //     $rating = DB::table('reviews')->where('idMovie', $movie->id)->avg('rating');
        //     if ($rating === null) {
        //         $averageRating = 0;
        //     } else {
        //         $averageRating = $rating;
        //     }
        //     $movie->rating = $averageRating;
        // }
        return response()->json($comics, 200);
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
    public function show(Comic $comic)
    {
        //
    }

    public function updateComic(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:comics,title,'.$request->id.',id'
        ],[
            'name.required' => 'Tên truyện không được để trống',
            'name.unique' => 'Truyện đã tồn tại',
        ]);
        $slug = Str::slug($request->name, '-');
        $comic = DB::table('comics')->where('id', $request->id)->first();
        if($request->image != null && $request->image != $comic->thumbnail) {
            $imageLink = $this->uploadImage($slug.".jpg", $slug, $request->image);
        } else {
            $imageLink = $comic->thumbnail;
        }
        DB::table('comics')->where('id', $request->id)->update([
            'title' => $request->name,
            'slug' => $slug,
            'origin_name' => $request->othername,
            'chapter' => $request->chapter,
            'description' => $request->description,
            'authors' => $request->author,
            'status' => $request->status,
            'thumbnail' => $imageLink,
            'updated_at' => now(),
        ]);
        DB::table('comic_genres')->where('comic_id', $request->id)->delete();
        foreach($request->selectedCategories as $genre) {
            $checkGenre = DB::table('genres')->where('name', $genre)->first();
            if(!$checkGenre) {
                $idGenre = DB::table('genres')->insertGetId([
                    'name' => $genre['name'],
                    'slug' => Str::slug($genre['name'], '-'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $idGenre = $checkGenre->id;
            }
            DB::table('comic_genres')->insert([
                'comic_id' => $request->id,
                'genre_id' => $idGenre,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        return response()->json([
            'status' => 'success',
            'message' => 'Cập nhật truyện '. $request->name .' thành công',
        ], 200);
    }

    public function deleteComic(Request $request)
    {
        DB::table('comics')->where('id', $request->id)->delete();
        return response()->json('Xóa thành công bộ truyện '. $request->title, 200);
    }

    public function crawlComic(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:comics,title'
        ],[
            'name.required' => 'Tên truyện không được để trống',
            'name.unique' => 'Truyện đã tồn tại',
        ]);
        set_time_limit(10000);
        $slug = Str::slug($request->name, '-');
        $imageLink = '';
        if($request->image != null && $request->image != "") {
            $imageLink = $this->uploadImage($slug.".jpg", $slug, $request->image);
        }
        $idComic = DB::table('comics')->insertGetId([
            'title' => $request->name,
            'origin_name' => $request->othername,
            'slug' => $slug,
            'chapter' => $request->chapter,
            'description' => $request->description,
            'authors' => $request->author,
            'status' => $request->status,
            'thumbnail' => $imageLink,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach($request->selectedCategories as $genre) {
            $checkGenre = DB::table('genres')->where('name', $genre)->first();
            if(!$checkGenre) {
                $idGenre = DB::table('genres')->insertGetId([
                    'name' => $genre['name'],
                    'slug' => Str::slug($genre['name'], '-'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $idGenre = $checkGenre->id;
            }
            DB::table('comic_genres')->insert([
                'comic_id' => $idComic,
                'genre_id' => $idGenre,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        return response()->json([
            'status' => 'success',
            'message' => 'Thêm truyện '. $request->name .' thành công',
            'comicId' => $idComic,
        ], 200);
    }

    public function addChapters(Request $request){
        $idComic = $request->idComic;
        $chapter = $request->chapter;
        $chapterName = "";
        if($request->nameServer == "NCOMICS"){
            preg_match('/\d+(\.\d+)?/', $request->chapterName, $matches);
            $idChapter = DB::table('chapters')->insertGetId([
                'comic_id' => $idComic,
                'chapter' => $request->chapterName,
                'slug' => 'chuong-'.$matches[0],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $idServer = DB::table('server')->insertGetId([
                'chapter_id' => $idChapter,
                'name' => $request->nameServer,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach($chapter as $image) {
                DB::table('images')->insert([
                    'name' => $image['page'],
                    'link' => $image['src'],
                    'server_id' => $idServer,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $chapterName = $request->chapterName;
        }else if($request->nameServer == "OTRUYEN"){
            $idChapter = DB::table('chapters')->insertGetId([
                'comic_id' => $idComic,
                'chapter' => 'Chương '.$chapter['item']['chapter_name'],
                'slug' => 'chuong-'.$chapter['item']['chapter_name'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $idServer = DB::table('server')->insertGetId([
                'chapter_id' => $idChapter,
                'name' => $request->nameServer,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $domain = $chapter['domain_cdn'];
            $path = $chapter['item']['chapter_path'];
            foreach($chapter['item']['chapter_image'] as $image) {
                DB::table('images')->insert([
                    'name' => $image['image_page'],
                    'link' => $domain.'/'.$path.'/'.$image['image_file'],
                    'server_id' => $idServer,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            $chapterName = 'Chương '.$chapter['item']['chapter_name'];
        }
        return response()->json([
            'status' => 'success',
            'message' => 'Thêm '. $chapterName .' thành công',
        ], 200);
    }

    public function uploadImage($name, $folder, $imageUrl, $folderChapter = null)
    {
        $imageKit = new ImageKit(
            config('services.imagekit.public_key'),
            config('services.imagekit.private_key'),
            config('services.imagekit.url_endpoint')
        );
        $mainFolder = $folder;
        if($folderChapter){
            $mainFolder = $folder . '/' . $folderChapter;
        }
        $response = $imageKit->upload([
            'file' => $imageUrl,
            'fileName' => $name,
            'folder' => $mainFolder,
        ]);
        return $response->result->url;
    }

    public function test(){


    }

    public function crawlTruyenVN($slug, Request $request)
    {
        $start = $request->startChap;
        $end = $request->endChap;
        set_time_limit(10000);
        $checkComic = DB::table('comics')->where('slug', $slug)->first();
        if($checkComic){
            return response()->json([
                'status' => 'error',
                'message' => 'Truyện đã tồn tại',
            ], 200);
        }
        $client = new \GuzzleHttp\Client();
        $dom = new DOMDocument();
        $userAgent = 'Mozilla/5.0 (Linux; Android 6.0; Nexus 5 Build/MRA58N) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/119.0.0.0 Mobile Safari/537.36 Edg/119.0.0.0';
        $response = $client->get('https://truyenvn.club/truyen-tranh/'.$slug, [
            'headers' => [
                'User-Agent' => $userAgent,
            ]
        ]);
        $html = $response->getBody()->getContents();
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);
        $chapters = $xpath->query("//li[contains(@class, 'wp-manga-chapter')]/a");
        $scripts = $xpath->query("//script[@type='application/ld+json']");
        $title = 'CHECK';
        $image = '';
        foreach ($scripts as $script) {
            $json = json_decode(trim($script->nodeValue), true);
            if (isset($json['image']['url'])) {
                $image = $json['image']['url'];
                $title = $json['headline'];
            }
        }
        $imageLink = "";
        if($image != ""){
            $imageLink = $this->uploadImage($slug.".jpg", $slug, $image);
        }
        $idComic = DB::table('comics')->insertGetId([
            'title' => $title,
            'slug' => $slug,
            'chapter' => 'Chapter zero',
            'description' => 'Truyện tranh siêu hay, cực cuốn',
            'authors' => 'Đang cập nhật',
            'status' => 'onGoing',
            'thumbnail' => $imageLink,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('comic_genres')->insert([
            'comic_id' => $idComic,
            'genre_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $chaptersArray = [];
        for($i = $start; $i <= $end; $i++){
            $idChapter = DB::table('chapters')->insertGetId([
                'comic_id' => $idComic,
                'chapter' => 'Chương '.$i,
                'slug' => Str::slug('Chương '.$i, '-'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $idServer = DB::table('server')->insertGetId([
                'chapter_id' => $idChapter,
                'name' => 'TRUYENVN',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $response = $client->get('https://truyenvn.club/truyen-tranh/'.$slug.'/chapter-'.$i, [
                'headers' => [
                    'User-Agent' => $userAgent,
                ]
            ]);
            $html = $response->getBody()->getContents();
            @$dom->loadHTML($html);
            $xpath = new DOMXPath($dom);
            $imgs = $xpath->query("//div[contains(@class, 'page-break')]/img");
            if($imgs->length == 0){
                $response1 = $client->get('https://truyenvn.club/truyen-tranh/'.$slug.'/'.$slug.'-chapter-'.$i, [
                    'headers' => [
                        'User-Agent' => $userAgent,
                    ]
                ]);
                $html = $response->getBody()->getContents();
                @$dom->loadHTML($html);
                $xpath = new DOMXPath($dom);
                $imgs = $xpath->query("//div[contains(@class, 'page-break')]/img");
            }
            foreach ($imgs as $img) {
                $src = trim($img->getAttribute('data-src'));
                $nameImg = $img->getAttribute('id');
                $linkImage = $this->uploadImage($nameImg.'.jpg', $slug, $src, Str::slug('Chương '.$i, '-'));
                DB::table('images')->insert([
                    'name' => $nameImg,
                    'link' => $linkImage,
                    'server_id' => $idServer,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
        return response()->json([
            'status' => 'success',
            'message' => 'Crawl truyện '. $title .' thành công',
        ], 200);
    }
}
