<?php

namespace App\Http\Controllers;

use App\Models\MyClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;

class MyClientController extends Controller
{
    // CREATE
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:250',
            'slug' => 'required|string|max:100|unique:my_client,slug',
            'is_project' => 'in:0,1',
            'self_capture' => 'in:0,1',
            'client_prefix' => 'required|string|max:4',
            'client_logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'address' => 'nullable|string',
            'phone_number' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:50',
        ]);

        // Upload ke S3 (jika ada file)
        if ($request->hasFile('client_logo')) {
            $path = $request->file('client_logo')->store('client_logos', 's3');
            $data['client_logo'] = Storage::disk('s3')->url($path);
        }

        $client = MyClient::create($data);

        // Simpan ke Redis
        Redis::set($client->slug, json_encode($client));

        return response()->json($client);
    }

    // READ (All)
    public function index()
    {
        $clients = MyClient::whereNull('deleted_at')->get();
        return response()->json($clients);
    }

    // READ (Single)
    public function show($slug)
    {
        // Cek dulu di Redis
        $cached = Redis::get($slug);
        if ($cached) {
            return response()->json(json_decode($cached));
        }

        $client = MyClient::where('slug', $slug)->firstOrFail();
        Redis::set($slug, json_encode($client));

        return response()->json($client);
    }

    // UPDATE
    public function update(Request $request, $slug)
    {
        $client = MyClient::where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'name' => 'sometimes|string|max:250',
            'is_project' => 'in:0,1',
            'self_capture' => 'in:0,1',
            'client_prefix' => 'sometimes|string|max:4',
            'client_logo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'address' => 'nullable|string',
            'phone_number' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:50',
        ]);

        // Upload baru jika ada file baru
        if ($request->hasFile('client_logo')) {
            $path = $request->file('client_logo')->store('client_logos', 's3');
            $data['client_logo'] = Storage::disk('s3')->url($path);
        }

        $client->update($data);

        // Hapus & Generate ulang di Redis
        Redis::del($slug);
        Redis::set($client->slug, json_encode($client));

        return response()->json($client);
    }

    // DELETE (Soft Delete)
    public function destroy($slug)
    {
        $client = MyClient::where('slug', $slug)->firstOrFail();
        $client->update(['deleted_at' => now()]);

        // Hapus dari Redis
        Redis::del($slug);

        return response()->json(['message' => 'Client soft-deleted']);
    }
}
