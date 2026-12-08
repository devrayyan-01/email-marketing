<?php

declare(strict_types=1);

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class EditorAssetController extends Controller
{
    public function index(Request $request)
    {
        $workspaceId = $request->user()->currentWorkspaceId();
        $assets = DB::table('campaign_editor_assets')->where('workspace_id', $workspaceId)
            ->orderByDesc('created_at')->limit(100)->get()->map(static fn ($asset) => [
                'id' => $asset->id,
                'src' => route('editor.assets.show', $asset->id),
            ]);
        return response()->json($assets);
    }

    public function upload(Request $request)
    {
        $request->validate(['files.*' => ['required', 'image', 'mimes:jpeg,png,gif,webp', 'max:5120']]);
        $files = $request->file('files', []);
        abort_if(count($files) === 0 || count($files) > 10, 422);
        $workspaceId = $request->user()->currentWorkspaceId();
        $created = [];
        foreach ($files as $file) {
            $id = (string) Str::uuid();
            $name = $id.'.'.$file->extension();
            $path = $file->storeAs('editor-assets/'.$workspaceId, $name, 'local');
            DB::table('campaign_editor_assets')->insert([
                'id' => $id,
                'workspace_id' => $workspaceId,
                'path' => $path,
                'mime' => $file->getMimeType(),
                'bytes' => $file->getSize(),
                'uploaded_by' => $request->user()->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $created[] = ['src' => route('editor.assets.show', $id)];
        }
        return response()->json(['data' => $created]);
    }

    public function show(string $id)
    {
        $asset = DB::table('campaign_editor_assets')->where('id', $id)->first();
        abort_unless($asset && Storage::disk('local')->exists($asset->path), 404);
        return response()->file(Storage::disk('local')->path($asset->path), [
            'Content-Type' => $asset->mime,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
