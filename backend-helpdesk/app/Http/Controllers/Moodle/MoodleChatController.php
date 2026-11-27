<?php

namespace App\Http\Controllers\Moodle;

use App\Http\Controllers\Controller;
use App\Services\Moodle\BotService;
use Illuminate\Http\Request;

class MoodleChatController extends Controller
{
    public function store(Request $request, BotService $bot)
    {
        $data = $request->validate([
            'message'   => 'required|string|max:1000',
            'sessionId' => ['required', 'regex:/^[A-Za-z0-9_-]{1,64}$/'],
        ]);

        return response()->json($bot->reply($data['sessionId'], $data['message']));
    }
}
