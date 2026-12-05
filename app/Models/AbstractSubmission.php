<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AbstractSubmission extends Model
{
    protected $fillable = [
        'abstract_name',
        'author_name',
        'author_email',
        'author_phone',
        'author_country',
        'institution',
        'city',
        'category',
        'abstract_summary',
        'document_path',
        'status',
        'reference_number',
    ];
}
