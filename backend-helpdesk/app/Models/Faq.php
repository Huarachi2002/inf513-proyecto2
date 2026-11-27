<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Faq extends Model
{
    protected $table = 'faqs';

    public const CREATED_AT = 'fecha_creacion';
    public const UPDATED_AT = 'fecha_actualizacion';

    protected $fillable = ['pregunta', 'respuesta', 'activo'];

    protected $casts = ['activo' => 'boolean'];

    public function scopeActive($query)
    {
        return $query->where('activo', true);
    }
}
