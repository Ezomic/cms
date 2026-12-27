<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One click on a contact button: which button, on which page, when. Nothing
 * about the visitor (CMS-176).
 */
class CtaClick extends Model
{
    const UPDATED_AT = null;

    /**
     * The five buttons that are counted, with the name the admin sees. The
     * key is what a `data-cta` attribute in the public views carries.
     *
     * @var array<string, string>
     */
    public const BUTTONS = [
        'book_call' => 'Book a call',
        'start_project' => 'Start a project',
        'get_in_touch' => 'Get in touch',
        'email' => 'Email link',
        'cv' => 'CV download',
    ];

    protected $fillable = ['button', 'path'];

    protected $casts = [
        'created_at' => 'datetime',
    ];
}
