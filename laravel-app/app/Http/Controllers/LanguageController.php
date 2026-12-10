<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Input;
use Redirect;
use App\Language;

class LanguageController extends Controller
{
    public function switchLanguage($locale)
    {
    	setcookie('language', $locale, time() + (86400 * 365), "/");
        if (in_array($locale, ['en', 'fr'], true) && auth()->check()) {
            $user = auth()->user();
            \App\Support\NoticeLocale::remember($user->phone, $locale);
            if (isset($user->additional_phone)) {
                \App\Support\NoticeLocale::remember($user->additional_phone, $locale);
            }
        }
    	return Redirect::back();
    }
}
