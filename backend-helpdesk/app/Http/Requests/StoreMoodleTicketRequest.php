<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMoodleTicketRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'sessionId'     => 'required|string|max:64',
            'subject'       => 'required|string|max:150',
            'ci'            => ['required', 'regex:/^[0-9A-Za-z-]{4,30}$/'],
            'firstName'     => 'required|string|max:100',
            'lastName'      => 'required|string|max:100',
            'email'         => 'required|email|max:150',
            'userType'      => ['required', Rule::in(['teacher', 'student', 'visitor'])],
            'priorityId'    => ['required', 'string', Rule::exists('ticket_prioridad', 'codigo')->where('activo', true)],
            'categoryIds'   => 'required|array|size:1',
            'categoryIds.*' => ['integer', Rule::exists('categorias', 'id')->where('activo', true)],
            'description'   => 'required|string|max:2000',
        ];
    }
}
