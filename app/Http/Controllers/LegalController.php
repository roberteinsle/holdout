<?php

namespace App\Http\Controllers;

use App\Support\Operator;
use Illuminate\View\View;

/** Legal notice, terms of use and privacy policy: German for German readers, English for everyone else. */
class LegalController extends Controller
{
    public function notice(): View
    {
        return $this->page('notice');
    }

    public function terms(): View
    {
        return $this->page('terms');
    }

    public function privacy(): View
    {
        return $this->page('privacy');
    }

    private function page(string $page): View
    {
        abort_unless(Operator::isComplete(), 404);

        return view("legal.{$page}-".(app()->getLocale() === 'de' ? 'de' : 'en'));
    }
}
