<?php

namespace App\Http\Controllers\Moodle;

use App\Exceptions\MoodleRequesterConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMoodleTicketRequest;
use App\Services\Moodle\MoodleRequesterResolver;
use App\Services\TicketCreationService;

class MoodleTicketController extends Controller
{
    public function store(
        StoreMoodleTicketRequest $request,
        MoodleRequesterResolver $requesters,
        TicketCreationService $tickets
    ) {
        $data = $request->validated();

        try {
            $requester = $requesters->resolve($data);
        } catch (MoodleRequesterConflictException $conflict) {
            return response()->json([
                'message' => $conflict->getMessage(),
                'errors'  => ['ci' => [$conflict->getMessage()]],
            ], 422);
        }

        $ticket = $tickets->create(
            $requester->ci,
            $data['subject'],
            $data['description'],
            $data['priorityId'],
            (int) $data['categoryIds'][0]
        );

        return response()->json(['ok' => true, 'code' => $ticket->codigo], 201);
    }
}
